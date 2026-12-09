<?php require __DIR__.'/../inc.php';need('galeri');
$dir=__DIR__.'/../uploads/galeri';if(!is_dir($dir))@mkdir($dir,0755,true);
$KAT=['kamar'=>'Foto kamar','fasilitas'=>'Fasilitas','landscape'=>'Landscape / tampak hotel','suasana'=>'Suasana & detail'];
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';
 if($a==='unggah'){$kat=$_POST['kategori']??'';$tp=(int)($_POST['tipe']??0);$cap=trim($_POST['keterangan']??'');$cap=preg_match('/^.{0,120}/su',$cap,$m)?$m[0]:'';$ok=0;$err=[];
  $tipeId=null;
  if(!isset($KAT[$kat]))$err[]='pilih kategori';
  elseif($kat==='kamar'){$c=$pdo->prepare('SELECT COUNT(*) FROM tipe_kamar WHERE id=?');$c->execute([$tp]);if($c->fetchColumn())$tipeId=$tp;else $err[]='pilih tipe kamar untuk foto kamar';}
  $fl=$_FILES['foto']??null;
  if(!$err&&$fl&&is_array($fl['name'])){
   $mx=$pdo->prepare('SELECT COALESCE(MAX(urutan),0) FROM foto WHERE kategori=? AND tipe_id<=>?');$mx->execute([$kat,$tipeId]);$u=(int)$mx->fetchColumn();
   foreach($fl['name'] as $i=>$nm){if($fl['error'][$i]===UPLOAD_ERR_NO_FILE)continue;
    [$file,$e]=simpan_foto(['error'=>$fl['error'][$i],'size'=>$fl['size'][$i],'tmp_name'=>$fl['tmp_name'][$i]],$dir);
    if($e){$err[]=substr($nm,0,40).': '.$e;continue;}
    $pdo->prepare('INSERT INTO foto(kategori,tipe_id,file,keterangan,urutan) VALUES(?,?,?,?,?)')->execute([$kat,$tipeId,$file,$cap,++$u]);$ok++;}
  }elseif(!$err)$err[]='tidak ada file yang dipilih';
  flash(($ok?$ok.' foto diunggah. ':'').($err?'Gagal: '.implode('; ',$err):''));
 }elseif($a==='hapus'){$s=$pdo->prepare('SELECT file FROM foto WHERE id=?');$s->execute([(int)$_POST['id']]);$fn=$s->fetchColumn();
  if($fn){$pdo->prepare('DELETE FROM foto WHERE id=?')->execute([(int)$_POST['id']]);$p=realpath($dir.'/'.basename($fn));if($p&&strpos($p,realpath($dir))===0&&is_file($p))@unlink($p);flash('Foto dihapus.');}
 }elseif($a==='sampul'){$s=$pdo->prepare('SELECT kategori,tipe_id FROM foto WHERE id=?');$s->execute([(int)$_POST['id']]);$r=$s->fetch();
  if($r){$m=$pdo->prepare('SELECT COALESCE(MIN(urutan),0) FROM foto WHERE kategori=? AND tipe_id<=>?');$m->execute([$r['kategori'],$r['tipe_id']]);$pdo->prepare('UPDATE foto SET urutan=? WHERE id=?')->execute([(int)$m->fetchColumn()-1,(int)$_POST['id']]);flash('Foto dijadikan sampul / urutan pertama.');}
 }elseif($a==='ket'){$cap=trim($_POST['keterangan']??'');$cap=preg_match('/^.{0,120}/su',$cap,$m)?$m[0]:'';$pdo->prepare('UPDATE foto SET keterangan=? WHERE id=?')->execute([$cap,(int)$_POST['id']]);flash('Keterangan disimpan.');}
 header('Location: galeri.php');exit;}
$tipe=$pdo->query('SELECT id,nama FROM tipe_kamar ORDER BY harga')->fetchAll();$g=[];
foreach($pdo->query('SELECT f.*,t.nama tipe FROM foto f LEFT JOIN tipe_kamar t ON t.id=f.tipe_id ORDER BY f.kategori,f.tipe_id,f.urutan,f.id') as $r)$g[$KAT[$r['kategori']].($r['tipe']?' - '.$r['tipe']:'')][]=$r;
page_top('Galeri Foto');?>
<form method="post" enctype="multipart/form-data" class="card card-body mb-3"><?=tok()?><input type="hidden" name="a" value="unggah"><div class="row g-2">
<div class="col-12 col-md-3"><label class="form-label small mb-0">Kategori</label><select class="form-select" name="kategori" id="kat"><?php foreach($KAT as $k=>$l):?><option value="<?=$k?>"><?=e($l)?></option><?php endforeach;?></select></div>
<div class="col-12 col-md-3"><label class="form-label small mb-0">Tipe kamar (untuk foto kamar)</label><select class="form-select" name="tipe"><?php foreach($tipe as $t):?><option value="<?=$t['id']?>"><?=e($t['nama'])?></option><?php endforeach;?></select></div>
<div class="col-12 col-md-3"><label class="form-label small mb-0">Keterangan (opsional)</label><input class="form-control" name="keterangan" maxlength="120"></div>
<div class="col-12 col-md-3"><label class="form-label small mb-0">File (bisa pilih banyak)</label><input class="form-control" type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple required></div></div>
<div class="d-flex justify-content-between align-items-center mt-2"><span class="small text-muted">JPG, PNG, atau WebP, maks 5 MB per file. Gambar diperkecil otomatis (maks 1600 px). Foto pertama pada tiap kelompok menjadi sampul.</span><button class="btn btn-primary"><i class="bi bi-upload"></i> Unggah</button></div></form>
<?php foreach($g as $judul=>$list):?><h6 class="mt-3"><?=e($judul)?> <small class="text-muted">(<?=count($list)?>)</small></h6><div class="row g-2"><?php foreach($list as $i=>$f):?>
<div class="col-6 col-md-4 col-lg-3"><div class="card h-100"><img src="<?=BASE?>/uploads/galeri/<?=e($f['file'])?>" class="card-img-top" style="height:140px;object-fit:cover" alt="" loading="lazy">
<div class="card-body p-2"><form method="post" class="d-flex gap-1 mb-1"><?=tok()?><input type="hidden" name="a" value="ket"><input type="hidden" name="id" value="<?=$f['id']?>"><input class="form-control form-control-sm" name="keterangan" value="<?=e($f['keterangan'])?>" maxlength="120" placeholder="Keterangan"><button class="btn btn-sm btn-outline-secondary" title="Simpan"><i class="bi bi-check2"></i></button></form>
<div class="d-flex flex-wrap gap-1"><?=$i>0?btn($f['id'],'sampul','Jadikan sampul','outline-primary'):'<span class="badge text-bg-success">sampul</span>'?><?=btn($f['id'],'hapus','Hapus','outline-danger','Hapus foto ini?')?></div></div></div></div><?php endforeach;?></div><?php endforeach;?>
<?php if(!$g)echo '<p class="text-muted">Belum ada foto.</p>';?>
<?php page_bottom();
