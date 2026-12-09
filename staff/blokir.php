<?php require __DIR__.'/../inc.php';need('blokir');
function tgl($x){$d=DateTime::createFromFormat('Y-m-d',(string)$x);return $d&&$d->format('Y-m-d')===$x;}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';
 if($a==='hapus'){$pdo->prepare('DELETE FROM blokir_kamar WHERE id=?')->execute([(int)$_POST['id']]);flash('Blokir dibuka. Kamar kembali tersedia.');}
 else{$kid=(int)($_POST['kamar']??0);$d1=$_POST['dari']??'';$d2=$_POST['sampai']??'';$al=trim($_POST['alasan']??'');$al=preg_match('/^.{0,150}/su',$al,$m)?$m[0]:'';
  $ck=$pdo->prepare('SELECT COUNT(*) FROM kamar WHERE id=?');$ck->execute([$kid]);
  if(!$ck->fetchColumn()||!tgl($d1)||!tgl($d2)||$d2<=$d1||$al==='')flash('Gagal: pilih kamar, tanggal yang benar (tersedia kembali harus setelah mulai), dan isi alasan.');
  else{$c=$pdo->prepare("SELECT id FROM reservasi WHERE kamar_id=? AND status IN('dipesan','checkin') AND checkin<? AND checkout>? ORDER BY id LIMIT 5");$c->execute([$kid,$d2,$d1]);$bt=$c->fetchAll(PDO::FETCH_COLUMN);
   if($bt)flash('Gagal: bentrok dengan reservasi '.implode(', ',array_map('kode',$bt)).'. Pindahkan tamu lebih dulu lewat halaman Tagihan.');
   else{$pdo->prepare('INSERT INTO blokir_kamar(kamar_id,dari,sampai,alasan,dibuat_oleh) VALUES(?,?,?,?,?)')->execute([$kid,$d1,$d2,$al,user()['nama']]);flash('Kamar diblokir.');}}}
 header('Location: blokir.php');exit;}
$rooms=$pdo->query('SELECT k.id,k.nomor,t.nama tipe FROM kamar k JOIN tipe_kamar t ON t.id=k.tipe_id ORDER BY t.id,k.nomor')->fetchAll();
$rows=$pdo->query("SELECT b.*,k.nomor,t.nama tipe,CASE WHEN CURDATE()>=b.dari AND CURDATE()<b.sampai THEN 'berlangsung' WHEN CURDATE()<b.dari THEN 'akan datang' ELSE 'selesai' END st FROM blokir_kamar b JOIN kamar k ON k.id=b.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id ORDER BY b.sampai DESC LIMIT 100")->fetchAll();
$bc=['berlangsung'=>'danger','akan datang'=>'warning','selesai'=>'secondary'];
page_top('Blokir Kamar');?>
<form method="post" class="card card-body mb-3"><?=tok()?><div class="row g-2"><div class="col-12 col-md-3"><label class="form-label small mb-0">Kamar</label><select class="form-select" name="kamar" required><option value="">Pilih kamar...</option><?php foreach($rooms as $r):?><option value="<?=$r['id']?>"><?=e($r['nomor'])?> &middot; <?=e($r['tipe'])?></option><?php endforeach;?></select></div>
<div class="col-6 col-md-2"><label class="form-label small mb-0">Mulai (malam pertama)</label><input class="form-control" type="date" name="dari" value="<?=date('Y-m-d')?>" required></div>
<div class="col-6 col-md-2"><label class="form-label small mb-0">Tersedia kembali</label><input class="form-control" type="date" name="sampai" value="<?=date('Y-m-d',strtotime('+2 day'))?>" required></div>
<div class="col-12 col-md-3"><label class="form-label small mb-0">Alasan</label><input class="form-control" name="alasan" maxlength="150" placeholder="mis. AC rusak, cat ulang" required></div>
<div class="col-12 col-md-2 d-flex align-items-end"><button class="btn btn-danger w-100"><i class="bi bi-slash-circle"></i> Blokir</button></div></div>
<p class="small text-muted mb-0 mt-2">Kamar tidak bisa dipesan pada rentang ini. Jika sudah ada reservasi yang bertabrakan, pindahkan tamunya terlebih dahulu.</p></form>
<?php if($rows):?><div class="table-responsive"><table class="table table-sm align-middle"><tr><th>Kamar</th><th>Mulai</th><th>Tersedia kembali</th><th>Alasan</th><th>Status</th><th>Oleh</th><th></th></tr>
<?php foreach($rows as $r):?><tr><td><b><?=e($r['nomor'])?></b> <small class="text-muted"><?=e($r['tipe'])?></small></td><td><?=e($r['dari'])?></td><td><?=e($r['sampai'])?></td><td><?=e($r['alasan'])?></td><td><span class="badge text-bg-<?=$bc[$r['st']]?>"><?=e($r['st'])?></span></td><td class="small"><?=e($r['dibuat_oleh'])?></td><td><?=btn($r['id'],'hapus','Buka blokir','outline-secondary','Buka blokir kamar ini?')?></td></tr><?php endforeach;?></table></div><?php else:?><div class="empty"><i class="bi bi-slash-circle"></i>Belum ada blokir kamar.</div><?php endif;?>
<?php page_bottom();
