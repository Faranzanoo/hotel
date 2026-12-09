<?php
require __DIR__.'/config.php';
// --- pengamanan untuk server publik ---
// Pesan error PHP tidak ditampilkan ke pengunjung (bisa membocorkan path/host/user DB); cukup dicatat di log server.
// Untuk belajar/debug di localhost, tambahkan  const APP_DEBUG=true;  di config.php.
if(!defined('APP_DEBUG')||!APP_DEBUG){ini_set('display_errors','0');ini_set('log_errors','1');}
date_default_timezone_set('Asia/Jakarta');
$__https=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||(($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$__https,'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: SAMEORIGIN');header('Referrer-Policy: strict-origin-when-cross-origin');
try{
 $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $pdo->exec("SET time_zone='+07:00'"); // samakan dengan Asia/Jakarta agar NOW()/CURDATE() konsisten
}catch(PDOException $e){error_log('Koneksi database gagal: '.$e->getMessage());http_response_code(503);exit('Layanan sedang tidak tersedia. Silakan coba beberapa saat lagi.');}

function setting($k,$d=''){static $c=null;global $pdo;if($c===null){$c=[];try{foreach($pdo->query('SELECT kunci,nilai FROM pengaturan') as $r)$c[$r['kunci']]=$r['nilai'];}catch(PDOException $x){}}return $c[$k]??$d;}
// Tarif musiman: harga per malam = harga dasar x (1 + kenaikan tertinggi yang berlaku pada malam itu): weekend (hari diatur di pengaturan weekend_hari) atau musim/hari libur
function tarif($pdo,$harga,$in,$out,$malam=null){
 $a=DateTime::createFromFormat('Y-m-d',(string)$in);$b=DateTime::createFromFormat('Y-m-d',(string)$out);
 if(!$a||!$b||$b<=$a)return ['total'=>$harga*max(1,(int)$malam),'malam'=>[],'rata'=>$harga,'ket'=>[]];
 static $ms=null;if($ms===null){try{$ms=$pdo->query('SELECT nama,dari,sampai,persen FROM tarif_musim')->fetchAll();}catch(PDOException $x){$ms=[];}}
 $wk=(int)setting('weekend_persen',0);$wd=array_map('intval',array_filter(explode(',',setting('weekend_hari','5,6,7')),'strlen'));$tot=0;$rows=[];$ket=[];
 for($d=clone $a;$d<$b;$d->modify('+1 day')){$k=$d->format('Y-m-d');$pct=0;$why='';
  if(in_array((int)$d->format('N'),$wd,true)&&$wk>$pct){$pct=$wk;$why='Weekend';}
  foreach($ms as $m)if($k>=$m['dari']&&$k<=$m['sampai']&&(int)$m['persen']>$pct){$pct=(int)$m['persen'];$why=$m['nama'];}
  $h=$pct>0?(int)(round($harga*(100+$pct)/100/1000)*1000):(int)$harga;$tot+=$h;$rows[]=[$k,$pct,$h,$why];if($why!=='')$ket[$why.' +'.$pct.'%']=1;}
 return ['total'=>$tot,'malam'=>$rows,'rata'=>(int)round($tot/count($rows)),'ket'=>array_keys($ket)];
}
function rates_json($pdo,$harga,$days=200){$t=tarif($pdo,$harga,date('Y-m-d'),date('Y-m-d',strtotime("+$days day")));$o=[];foreach($t['malam'] as $r)$o[$r[0]]=$r[2];return json_encode($o);}
function folio_belum($pdo,$id){$s=$pdo->prepare('SELECT COALESCE(SUM(qty*harga),0) FROM folio WHERE reservasi_id=? AND lunas=0');$s->execute([$id]);return (int)$s->fetchColumn();}
// Biaya keterlambatan: melebihi tanggal check-out (per malam) dan late check-out berdasarkan jam
function biaya_late($pdo,$r){
 $n=$pdo->query("SELECT CURDATE() d,DATE_FORMAT(NOW(),'%H:%i') j")->fetch();$jc=setting('jam_checkout','12:00');$lb=setting('late_batas','18:00');$it=[];
 if($n['d']>$r['checkout']){$m=(new DateTime($r['checkout']))->diff(new DateTime($n['d']))->days;$it[]=['Menginap melebihi jadwal '.$m.' malam',tarif($pdo,(int)$r['harga'],$r['checkout'],$n['d'],$m)['total']];}
 if($n['d']>=$r['checkout']&&$n['j']>$jc){$p=$n['j']>$lb?(int)setting('late_persen_2',100):(int)setting('late_persen_1',50);
  if($p>0){$rt=tarif($pdo,(int)$r['harga'],$n['d'],date('Y-m-d',strtotime($n['d'].' +1 day')),1)['total'];$it[]=['Late check-out pukul '.$n['j'].' ('.$p.'% tarif malam)',(int)(round($rt*$p/100/1000)*1000)];}}
 return $it;
}
function do_checkout($pdo,$id){
 $q=$pdo->prepare("SELECT r.*,t.harga FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.id=? AND r.status='checkin'");$q->execute([$id]);$r=$q->fetch();
 if(!$r)return 'Gagal: reservasi tidak dalam status menginap.';
 $c=$pdo->prepare("SELECT COUNT(*) FROM folio WHERE reservasi_id=? AND jenis='late'");$c->execute([$id]);
 if(!$r['late_waived']&&!$c->fetchColumn())foreach(biaya_late($pdo,$r) as $x)if($x[1]>0)$pdo->prepare("INSERT INTO folio(reservasi_id,jenis,item,qty,harga,oleh) VALUES(?,'late',?,1,?,'Sistem')")->execute([$id,$x[0],$x[1]]);
 $b=folio_belum($pdo,$id);if($b>0)return 'Gagal: masih ada tagihan tambahan '.rp($b).' (termasuk denda atau late check-out) yang belum dibayar. Selesaikan di halaman Tagihan.';
 $pdo->beginTransaction();
 $u=$pdo->prepare("UPDATE reservasi SET status='checkout',checkout_at=NOW() WHERE id=? AND status='checkin'");$u->execute([$id]);
 if(!$u->rowCount()){$pdo->rollBack();return 'Gagal: reservasi tidak dalam status menginap.';}
 $pdo->prepare("UPDATE kamar SET kebersihan='kotor' WHERE id=?")->execute([$r['kamar_id']]);
 $d=$pdo->prepare("SELECT jumlah-dipotong FROM deposit WHERE reservasi_id=? AND status='ditahan'");$d->execute([$id]);$ref=$d->fetchColumn();$msg='Check-out dicatat. Kamar ditandai kotor untuk housekeeping.';
 if($ref!==false){$pdo->prepare("UPDATE deposit SET status='dikembalikan',dikembalikan=jumlah-dipotong,dikembalikan_at=NOW() WHERE reservasi_id=? AND status='ditahan'")->execute([$id]);$msg.=' Kembalikan deposit '.rp($ref).' kepada tamu.';}
 $pdo->commit();return $msg;
}
function simpan_foto($f,$dir){
 if($f['error']!==UPLOAD_ERR_OK)return [null,'upload gagal (kode '.$f['error'].'), periksa batas upload_max_filesize di PHP'];
 if($f['size']>5*1024*1024)return [null,'ukuran melebihi 5 MB'];
 $i=@getimagesize($f['tmp_name']);$ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
 if(!$i||!isset($ext[$i[2]]))return [null,'format harus JPG, PNG, atau WebP'];
 [$w,$h]=$i;if($w>8000||$h>8000||$w<200||$h<150)return [null,'dimensi tidak valid (min 200x150, maks 8000 px)'];
 if(function_exists('imagecreatefromstring')){   // dibuat ulang sebagai JPEG: membuang metadata dan muatan tersembunyi
  $im=@imagecreatefromstring(file_get_contents($f['tmp_name']));if(!$im)return [null,'gambar rusak'];
  $r=min(1,1600/max($w,$h));$n=imagecreatetruecolor((int)round($w*$r),(int)round($h*$r));imagefill($n,0,0,imagecolorallocate($n,255,255,255));
  imagecopyresampled($n,$im,0,0,0,0,imagesx($n),imagesy($n),$w,$h);$nama=bin2hex(random_bytes(8)).'.jpg';$ok=imagejpeg($n,$dir.'/'.$nama,84);
 }else{$nama=bin2hex(random_bytes(8)).'.'.$ext[$i[2]];$ok=move_uploaded_file($f['tmp_name'],$dir.'/'.$nama);}
 return $ok?[$nama,null]:[null,'gagal menyimpan, periksa izin folder uploads/galeri'];
}
function kode($id){return 'HN'.str_pad((int)$id,6,'0',STR_PAD_LEFT);}
// pesanan online yang belum dibayar melewati batas waktu otomatis dibatalkan (dicek tiap request)
function expire_unpaid($pdo){
 $pdo->exec("UPDATE reservasi SET status='batal' WHERE status='dipesan' AND bayar='belum' AND bayar_batas IS NOT NULL AND bayar_batas<NOW()");
 $pdo->exec("UPDATE pembayaran SET status='kadaluarsa' WHERE status='menunggu' AND reservasi_id IN(SELECT id FROM reservasi WHERE status='batal')");
}
expire_unpaid($pdo);
// audit log otomatis: setiap request POST dicatat (tanpa token & password)
if($_SERVER['REQUEST_METHOD']==='POST')register_shutdown_function(function(){global $pdo;
 $u=$_SESSION['u']??null;$d=[];foreach($_POST as $k=>$v)if(!in_array($k,['t','password','lama','baru','ulang','token','no_identitas'],true)&&is_string($v))$d[$k]=substr($v,0,60);
 $h=ltrim(str_replace(BASE,'',$_SERVER['SCRIPT_NAME']??''),'/');
 try{$pdo->prepare('INSERT INTO audit_log(user_id,user_nama,halaman,aksi,detail,kode,ip) VALUES(?,?,?,?,?,?,?)')->execute([$u['id']??null,$u['nama']??($d['email']??'-'),$h,$d['a']??'submit',json_encode($d,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE),http_response_code(),$_SERVER['REMOTE_ADDR']??'']);}catch(Throwable $x){}
});
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function rp($n){return 'Rp '.number_format((int)$n,0,',','.');}
function user(){return $_SESSION['u']??null;}

// ===== RBAC: peta permission per role =====
const PERMS=[
 'admin'=>['dashboard','user','pengaturan','laporan','audit','rbac','promo','housekeeping','blokir','tarif','galeri','denda','denda.master','tipe','kamar','reservasi.kelola','reservasi.hapus'],
 'resepsionis'=>['reservasi.kelola','housekeeping','blokir','denda'],
 'tamu'=>['reservasi.sendiri'],
];
function perms($role){static $c=[];global $pdo;
 if(!isset($c[$role])){try{$s=$pdo->prepare('SELECT permission FROM role_permission WHERE role=?');$s->execute([$role]);$c[$role]=$s->fetchAll(PDO::FETCH_COLUMN);}catch(PDOException $x){$c[$role]=PERMS[$role]??[];}}
 return $c[$role];}
function can($p){$u=user();return $u&&in_array($p,perms($u['role']),true);}
function need($p){
 if(!user()){header('Location: '.BASE.'/login.php');exit;}
 if(!can($p)){http_response_code(403);page_top('Akses ditolak');echo '<div class="alert alert-danger">403 - Role Anda tidak memiliki akses ke halaman ini.</div>';page_bottom();exit;}
}

// ===== CSRF & flash =====
function csrf(){return $_SESSION['t']??=bin2hex(random_bytes(16));}
function tok(){return '<input type="hidden" name="t" value="'.csrf().'">';}
function chk(){if(!hash_equals($_SESSION['t']??'',$_POST['t']??'')){http_response_code(400);exit('CSRF token tidak valid');}}
function flash($m=null){if($m!==null){$_SESSION['f']=$m;return;}$x=$_SESSION['f']??null;unset($_SESSION['f']);return $x;}
function btn($id,$a,$l,$c='secondary',$conf=''){
 return '<form method="post" class="d-inline"'.($conf?' onsubmit="return confirm(\''.$conf.'\')"':'').'>'.tok().'<input type="hidden" name="id" value="'.(int)$id.'"><input type="hidden" name="a" value="'.$a.'"><button class="btn btn-sm btn-'.$c.'">'.$l.'</button></form> ';
}

// ===== Logika reservasi (anti double booking) =====
function valid_dates($in,$out){
 $a=DateTime::createFromFormat('Y-m-d',$in);$b=DateTime::createFromFormat('Y-m-d',$out);
 return $a&&$b&&$a->format('Y-m-d')===$in&&$b->format('Y-m-d')===$out&&$in>=date('Y-m-d')&&$out>$in;
}
function free_rooms($pdo,$tipe,$in,$out,$lantai=0){
 $sql="SELECT k.id,k.nomor,k.lantai,k.kebersihan FROM kamar k WHERE k.tipe_id=? AND k.status='aktif' ".($lantai>0?'AND k.lantai=? ':'')."AND NOT EXISTS(SELECT 1 FROM reservasi r WHERE r.kamar_id=k.id AND r.status IN('dipesan','checkin') AND r.checkin<? AND r.checkout>?) AND NOT EXISTS(SELECT 1 FROM blokir_kamar b WHERE b.kamar_id=k.id AND b.dari<? AND b.sampai>?) ORDER BY (k.kebersihan='siap') DESC,k.lantai,k.nomor";
 $p=[$tipe];if($lantai>0)$p[]=$lantai;array_push($p,$out,$in,$out,$in);
 $s=$pdo->prepare($sql);$s->execute($p);return $s->fetchAll();
}
function promo_hitung($pdo,$kode,$malam,$sub){
 if($kode==='')return [null,0,null];
 $s=$pdo->prepare('SELECT * FROM promo WHERE kode=? AND aktif=1 AND CURDATE() BETWEEN berlaku_dari AND berlaku_sampai AND (kuota=0 OR terpakai<kuota)');$s->execute([$kode]);$p=$s->fetch();
 if(!$p)return [null,0,'Kode promo tidak valid atau sudah habis.'];
 if($malam<$p['min_malam'])return [null,0,'Promo ini berlaku minimal '.$p['min_malam'].' malam.'];
 $d=$p['jenis']==='persen'?(int)floor($sub*$p['nilai']/100):(int)$p['nilai'];
 return [$p,min($d,$sub),null];
}
function book($pdo,$tipe,$in,$out,$uid,$nama,$lantai=0,$tamu=1,$minta='',$online=false,$promo=''){
 $pdo->beginTransaction();
 $pdo->prepare('SELECT id FROM kamar WHERE tipe_id=? FOR UPDATE')->execute([$tipe]); // kunci baris agar tidak bentrok
 $free=free_rooms($pdo,$tipe,$in,$out,$lantai);
 if(!$free){$pdo->rollBack();return false;}
 $h=$pdo->prepare('SELECT harga FROM tipe_kamar WHERE id=?');$h->execute([$tipe]);$harga=(int)$h->fetchColumn();
 $n=(new DateTime($in))->diff(new DateTime($out))->days;$sub=tarif($pdo,$harga,$in,$out,$n)['total'];
 [$pr,$disc]=promo_hitung($pdo,$promo,$n,$sub);
 if($promo!==''){
  if(!$pr){$pdo->rollBack();return false;}
  $u=$pdo->prepare('UPDATE promo SET terpakai=terpakai+1 WHERE id=? AND (kuota=0 OR terpakai<kuota)');$u->execute([$pr['id']]);
  if(!$u->rowCount()){$pdo->rollBack();return false;}
 }
 $pdo->prepare('INSERT INTO reservasi(user_id,nama_tamu,kamar_id,checkin,checkout,malam,jumlah_tamu,permintaan,total,bayar_batas,sumber,kode_promo,diskon) VALUES(?,?,?,?,?,?,?,?,?,IF(?,DATE_ADD(NOW(),INTERVAL '.max(5,(int)setting('batas_bayar_menit',30)).' MINUTE),NULL),?,?,?)')->execute([$uid,$nama,$free[0]['id'],$in,$out,$n,$tamu,$minta,$sub-$disc,(int)$online,$online?'online':'walkin',$pr['kode']??null,$disc]);
 $id=(int)$pdo->lastInsertId();$pdo->commit();return $id;
}
function room_img($nama,$tid=null){global $pdo;static $c=null;
 if($c===null){$c=[];try{foreach($pdo->query("SELECT tipe_id,file FROM foto WHERE kategori='kamar' ORDER BY urutan,id") as $r)if(!isset($c[$r['tipe_id']]))$c[$r['tipe_id']]=$r['file'];}catch(PDOException $x){}}
 if($tid&&isset($c[$tid]))return BASE.'/uploads/galeri/'.$c[$tid];
 $f=strtolower($nama);return BASE.'/assets/img/'.(file_exists(__DIR__."/assets/img/$f.svg")?$f:'default').'.svg';}
// logo: versi warna untuk mode terang, versi emas untuk mode gelap (diatur CSS)
function logo($v='full',$h=60){$b=BASE.'/assets/img/logo-'.$v;$n=e(setting('nama_hotel','Hotel'));return '<img class="logo-l" src="'.$b.'-color.png" height="'.(int)$h.'" alt="'.$n.'"><img class="logo-d" src="'.$b.'-gold.png" height="'.(int)$h.'" alt="'.$n.'">';}
const TEMA_BTN='<button class="tema-btn" type="button" aria-label="Mode terang/gelap" title="Mode terang/gelap"><i class="bi bi-moon-stars-fill t-moon"></i><i class="bi bi-sun-fill t-sun"></i></button>';
// tanggal ala Indonesia: 4 Des 2026
function tgl_id($d,$thn=true){static $b=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];$t=strtotime((string)$d);if(!$t)return e($d);return (int)date('j',$t).' '.$b[(int)date('n',$t)].($thn?' '.date('Y',$t):'');}
// huruf pertama nama untuk avatar
function inisial($n){$n=trim((string)$n);return e(function_exists('mb_substr')?mb_strtoupper(mb_substr($n,0,1)):strtoupper(substr($n,0,1)));}
// lencana status berwarna: lencana('lunas',['lunas'=>'success','belum'=>'warning'])
function lencana($v,$map){return '<span class="badge text-bg-'.($map[$v]??'secondary').'">'.e($v).'</span>';}
function fas_list($t){return array_values(array_filter(array_map('trim',explode(',',(string)($t['fasilitas']??'')))));}

// ===== Layout =====
function nav_items(){return [
 ['Front Desk',[['reservasi.kelola','/staff/hari-ini.php','Hari Ini','bi-calendar-check'],['reservasi.kelola','/staff/reservasi.php','Reservasi','bi-journal-text'],['reservasi.kelola','/staff/rack.php','Room Rack','bi-grid-3x3-gap'],['housekeeping','/staff/housekeeping.php','Housekeeping','bi-brush'],['blokir','/staff/blokir.php','Blokir Kamar','bi-slash-circle']]],
 ['Administrasi',[['dashboard','/admin/dashboard.php','Dashboard','bi-speedometer2'],['tipe','/admin/tipe.php','Tipe Kamar','bi-tags'],['kamar','/admin/kamar.php','Kamar','bi-door-open'],['user','/admin/users.php','Pengguna','bi-people'],['pengaturan','/admin/pengaturan.php','Pengaturan','bi-gear'],['laporan','/admin/laporan.php','Laporan','bi-bar-chart-line'],['promo','/admin/promo.php','Promo','bi-ticket-perforated'],['tarif','/admin/tarif.php','Tarif Musiman','bi-calendar-event'],['galeri','/admin/galeri.php','Galeri Foto','bi-images'],['denda.master','/admin/denda.php','Jenis Denda','bi-exclamation-triangle'],['audit','/admin/audit.php','Audit Log','bi-clock-history'],['rbac','/admin/rbac.php','Role & Akses','bi-shield-lock']]],
];}
function is_staff(){foreach(['denda.master','galeri','blokir','tarif','housekeeping','dashboard','reservasi.kelola','user','tipe','kamar','pengaturan','laporan','audit','rbac'] as $p)if(can($p))return true;return false;}
function nav_cur($cur,$h){return substr($cur,-strlen($h))===$h;}
function page_top($t,$o=[]){
 global $pdo;
 $u=user();$f=flash();$hn=e(setting('nama_hotel','Faran\'z Hotel'));$cur=$_SERVER['SCRIPT_NAME']??'';$pg=basename($cur);
 $auth=!empty($o['auth']);$staff=!$auth&&is_staff();
 $GLOBALS['LAYOUT']=$auth?'auth':($staff?'staff':'guest');
 $css=BASE.'/assets/css/style.css?v='.@filemtime(__DIR__.'/assets/css/style.css');
 // ---- <head> ----
 echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">'
  .'<meta name="theme-color" content="#f4f3ee" media="(prefers-color-scheme: light)"><meta name="theme-color" content="#09120d" media="(prefers-color-scheme: dark)">'
  .'<title>'.e($t).' - '.$hn.'</title>'
  .'<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
  .'<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">'
  .'<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
  .'<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">'
  .'<link href="'.$css.'" rel="stylesheet"><link rel="icon" href="'.BASE.'/assets/img/favicon.png">'
  .'<script>(function(){try{var t=localStorage.getItem(\'tema\');if(!t)t=matchMedia(\'(prefers-color-scheme: dark)\').matches?\'dark\':\'light\';document.documentElement.setAttribute(\'data-bs-theme\',t)}catch(e){}})()</script>'
  .'</head><body class="is-'.$GLOBALS['LAYOUT'].(isset($o['body'])?' '.$o['body']:'').'">';
 // ---- notifikasi flash ----
 if($f){$bad=preg_match('/^(Gagal|Maaf|Tidak|Isi |Pilih|Email|Nomor|Pembayaran belum|Password|Nama|Tanggal|Format|Batas)/',$f);
  echo '<div class="toast-container position-fixed top-0 end-0"><div class="toast align-items-center border-0 text-bg-'.($bad?'danger':'success').'" role="alert"><div class="d-flex"><div class="toast-body"><i class="bi '.($bad?'bi-exclamation-triangle-fill':'bi-check-circle-fill').'"></i><span>'.e($f).'</span></div><button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div></div></div>';}

 if($auth){
  // ---- layout masuk/daftar: foto di kiri, form di kanan ----
  $hero=$pdo->query("SELECT file FROM foto WHERE kategori='landscape' ORDER BY urutan,id LIMIT 1")->fetchColumn();
  echo '<main class="auth"><aside class="auth-art"'.($hero?' style="background-image:url(\''.BASE.'/uploads/galeri/'.e($hero).'\')"':'').'>'
   .'<span class="auth-mark"><img src="'.BASE.'/assets/img/logo-mark-gold.png" alt="'.$hn.'"></span><div><h2>'.$hn.'</h2><p>'.e(setting('alamat','')).'</p></div></aside>'
   .'<section class="auth-pane"><div class="auth-top"><a class="back-link" href="'.BASE.'/index.php"><i class="bi bi-arrow-left"></i>Kembali ke beranda</a>'.TEMA_BTN.'</div>'
   .'<div class="auth-card"><div class="auth-logo">'.logo('full',84).'</div><h1 class="auth-title">'.e($t).'</h1>'.(isset($o['sub'])?'<p class="auth-sub">'.e($o['sub']).'</p>':'');
  return;
 }

 if($staff){
  // ---- layout staf/admin: sidebar kiri ----
  $eb='';foreach(nav_items() as [$g,$items])foreach($items as $i)if(nav_cur($cur,$i[1]))$eb=$g;
  echo '<div class="app"><div class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sb" aria-label="Menu utama"><div class="offcanvas-body d-flex flex-column w-100">'
   .'<button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sb" aria-label="Tutup menu"></button>'
   .'<a class="sb-brand" href="'.BASE.'/index.php"><img src="'.BASE.'/assets/img/logo-mark-gold.png" alt=""><span>'.$hn.'<small>'.($u['role']==='admin'?'Panel Admin':'Panel Staf').'</small></span></a>';
  foreach(nav_items() as [$g,$items]){$vis=array_filter($items,fn($i)=>can($i[0]));if(!$vis)continue;echo '<div class="sb-group">'.e($g).'</div>';
   foreach($vis as $i)echo '<a class="sb-link'.(nav_cur($cur,$i[1])?' active':'').'" href="'.BASE.$i[1].'"><i class="bi '.$i[3].'"></i>'.e($i[2]).'</a>';}
  echo '<div class="sb-foot"><a class="sb-link'.($pg==='profil.php'?' active':'').'" href="'.BASE.'/profil.php"><i class="bi bi-person-circle"></i>Profil</a>'
   .'<a class="sb-link" href="'.BASE.'/index.php"><i class="bi bi-globe2"></i>Lihat situs tamu</a>'
   .'<div class="sb-user"><span class="avatar">'.inisial($u['nama']).'</span><div><b>'.e($u['nama']).'</b><small>'.e($u['role']).'</small></div></div>'
   .'<div class="sb-actions">'.TEMA_BTN.'<a class="sb-out" href="'.BASE.'/logout.php"><i class="bi bi-box-arrow-right"></i>Keluar</a></div></div></div></div>'
   .'<div class="app-main"><header class="topbar d-lg-none"><button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sb" aria-controls="sb" aria-label="Buka menu"><i class="bi bi-list"></i></button>'
   .'<a class="brand" href="'.BASE.'/index.php">'.logo('mark',30).'<span>'.$hn.'</span></a>'.TEMA_BTN.'</header><main class="main">';
  if(empty($o['bare']))echo '<header class="page-head">'.($eb?'<span class="eyebrow">'.e($eb).'</span>':'').'<h1 class="page-title">'.e($t).'</h1>'.(isset($o['sub'])?'<p class="page-sub">'.e($o['sub']).'</p>':'').'</header>';
  return;
 }

 // ---- layout tamu: navbar atas ----
 $on=fn($n)=>in_array($pg,$n)?' active':'';
 echo '<header class="site-nav"><nav class="navbar navbar-expand-lg container"><a class="brand" href="'.BASE.'/index.php">'.logo('mark',36).'<span>'.$hn.'</span></a>'
  .'<button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#nv" aria-controls="nv" aria-expanded="false" aria-label="Buka menu"><i class="bi bi-list"></i></button>'
  .'<div class="collapse navbar-collapse" id="nv"><div class="navbar-nav ms-lg-4 me-auto">'
  .'<a class="nav-link'.$on(['index.php','detail.php','book.php']).'" href="'.BASE.'/index.php">Cari Kamar</a>'
  .(can('reservasi.sendiri')?'<a class="nav-link'.$on(['my.php','bayar.php','voucher.php','invoice.php','ulasan.php']).'" href="'.BASE.'/my.php">Pesanan Saya</a>':'')
  .($u?'<a class="nav-link'.$on(['profil.php']).'" href="'.BASE.'/profil.php">Profil</a>':'').'</div><div class="nav-actions d-flex align-items-center">'.TEMA_BTN;
 if($u)echo '<span class="user-chip"><span class="avatar">'.inisial($u['nama']).'</span>'.e($u['nama']).'</span><a class="btn btn-outline-secondary btn-sm" href="'.BASE.'/logout.php"><i class="bi bi-box-arrow-right"></i>Keluar</a>';
 else echo '<a class="btn btn-outline-secondary btn-sm" href="'.BASE.'/login.php">Masuk</a><a class="btn btn-primary btn-sm" href="'.BASE.'/register.php">Daftar</a>';
 echo '</div></div></nav></header><div class="container pb-2">';
 if(empty($o['bare']))echo '<header class="page-head"><h1 class="page-title">'.e($t).'</h1>'.(isset($o['sub'])?'<p class="page-sub">'.e($o['sub']).'</p>':'').'</header>';
}
function page_bottom($js=''){
 $l=$GLOBALS['LAYOUT']??'guest';
 if($l==='staff')echo '</main></div></div>';
 elseif($l==='auth')echo '</div></section></main>';
 else{
  $hn=e(setting('nama_hotel','Faran\'z Hotel'));
  echo '</div><footer class="site-footer"><div class="container"><div class="row g-4">'
   .'<div class="col-lg-5"><div class="f-brand"><img src="'.BASE.'/assets/img/logo-mark-gold.png" alt="">'.$hn.'</div><p class="mb-0">'.e(setting('alamat','')).'</p></div>'
   .'<div class="col-6 col-lg-3"><h6>Kontak</h6><ul><li><i class="bi bi-telephone"></i>'.e(setting('telepon','')).'</li><li><i class="bi bi-envelope"></i>'.e(setting('email','')).'</li></ul></div>'
   .'<div class="col-6 col-lg-4"><h6>Jam layanan</h6><ul><li><i class="bi bi-box-arrow-in-right"></i>Check-in mulai '.e(setting('jam_checkin','14:00')).'</li><li><i class="bi bi-box-arrow-right"></i>Check-out sebelum '.e(setting('jam_checkout','12:00')).'</li></ul></div>'
   .'</div><div class="f-bottom">&copy; '.date('Y').' '.$hn.'. Seluruh hak dilindungi.</div></div></footer>';
 }
 echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>'.$js.'<script src="'.BASE.'/assets/js/app.js"></script></body></html>';
}
