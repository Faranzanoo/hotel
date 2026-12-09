<?php require __DIR__.'/inc.php';
$in=$_GET['in']??date('Y-m-d');$malam=max(1,min(30,(int)($_GET['malam']??1)));
$q=trim($_GET['q']??'');$tp=(int)($_GET['tipe']??0);$tamu=(int)($_GET['tamu']??0);
$hmin=(int)($_GET['hmin']??0);$hmax=(int)($_GET['hmax']??0);$sort=$_GET['sort']??'murah';$only=isset($_GET['tersedia']);
$d=DateTime::createFromFormat('Y-m-d',$in);$out=$d?(clone $d)->modify("+$malam day")->format('Y-m-d'):'';
$ok=$d&&valid_dates($in,$out);
$w=['1=1'];$p=[];
if($q!==''){$w[]='(nama LIKE ? OR deskripsi LIKE ? OR fasilitas LIKE ?)';array_push($p,"%$q%","%$q%","%$q%");}
if($tp>0){$w[]='id=?';$p[]=$tp;}
if($tamu>0){$w[]='kapasitas>=?';$p[]=$tamu;}
if($hmin>0){$w[]='harga>=?';$p[]=$hmin;}
if($hmax>0){$w[]='harga<=?';$p[]=$hmax;}
$ord=['murah'=>'harga ASC','mahal'=>'harga DESC','kapasitas'=>'kapasitas DESC,harga ASC'][$sort]??'harga ASC';
$s=$pdo->prepare('SELECT * FROM tipe_kamar WHERE '.implode(' AND ',$w).' ORDER BY '.$ord);$s->execute($p);
$all=$pdo->query('SELECT id,nama FROM tipe_kamar ORDER BY harga')->fetchAll();
$list=[];foreach($s->fetchAll() as $t){$t['fr']=$ok?free_rooms($pdo,$t['id'],$in,$out):[];if($only&&$ok&&!$t['fr'])continue;$list[]=$t;}
$qs=http_build_query(['in'=>$in,'malam'=>$malam]);
$rt=$pdo->query('SELECT tipe_id,AVG(rating) a,COUNT(*) n FROM ulasan GROUP BY tipe_id')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
$hero=$pdo->query("SELECT file FROM foto WHERE kategori='landscape' ORDER BY urutan,id LIMIT 1")->fetchColumn();
$fs=$pdo->query("SELECT * FROM foto WHERE kategori IN('fasilitas','suasana') ORDER BY FIELD(kategori,'fasilitas','suasana'),urutan,id LIMIT 12")->fetchAll();
$ul=$pdo->query("SELECT u.rating,u.komentar,SUBSTRING_INDEX(rv.nama_tamu,' ',1) nama,t.nama tipe FROM ulasan u JOIN reservasi rv ON rv.id=u.reservasi_id JOIN tipe_kamar t ON t.id=u.tipe_id WHERE u.komentar<>'' ORDER BY u.id DESC LIMIT 3")->fetchAll();
page_top('Cari Kamar',['bare'=>1]);
$adv=($tp||$tamu||$hmin||$hmax||$sort!=='murah'||$only);?>
<section class="hero">
<div class="hero-bg"<?php if($hero)echo ' style="background-image:url(\''.BASE.'/uploads/galeri/'.e($hero).'\')"';?>></div>
<div class="hero-in">
<?php if(setting('alamat')):?><span class="eyebrow"><i class="bi bi-geo-alt-fill"></i><?=e(setting('alamat'))?></span><?php endif;?>
<h1>Selamat datang di <em><?=e(setting('nama_hotel'))?></em></h1>
<p>Pilih tanggal, atur lama menginap, lalu saring sesuai kebutuhan.</p>
</div></section>

<form class="search-panel" id="cari"><div class="row g-3 align-items-end">
<div class="col-12 col-lg-5 order-1"><label class="form-label" for="f-q">Kata kunci</label><div class="input-icon"><i class="bi bi-search"></i><input id="f-q" class="form-control" name="q" value="<?=e($q)?>" placeholder="Balkon, bathtub, sarapan..."></div></div>
<div class="col-7 col-lg-3 order-2"><label class="form-label" for="f-in">Check-in</label><input id="f-in" class="form-control" type="date" name="in" value="<?=e($in)?>" min="<?=date('Y-m-d')?>"></div>
<div class="col-5 col-lg-2 order-3"><label class="form-label" for="f-malam">Lama (malam)</label><input id="f-malam" class="form-control" type="number" name="malam" min="1" max="30" value="<?=$malam?>"></div>
<div class="col-12 col-lg-2 order-5 order-lg-4"><button class="btn btn-primary btn-cari"><i class="bi bi-search"></i>Cari kamar</button></div>
<div class="col-12 order-4 order-lg-5">
<button class="adv-toggle d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#adv" aria-expanded="<?=$adv?'true':'false'?>" aria-controls="adv"><i class="bi bi-sliders"></i>Filter lanjutan<i class="bi bi-chevron-down"></i></button>
<div id="adv" class="collapse adv<?=$adv?' show':''?>"><div class="row g-3 align-items-end">
<div class="col-12 col-sm-6 col-lg-3"><label class="form-label" for="f-tipe">Tipe kamar</label><select id="f-tipe" class="form-select" name="tipe"><option value="0">Semua</option><?php foreach($all as $a):?><option value="<?=$a['id']?>" <?=$tp==$a['id']?'selected':''?>><?=e($a['nama'])?></option><?php endforeach;?></select></div>
<div class="col-6 col-sm-3 col-lg-2"><label class="form-label" for="f-tamu">Min. tamu</label><input id="f-tamu" class="form-control" type="number" name="tamu" min="0" value="<?=$tamu?:''?>" placeholder="Semua"></div>
<div class="col-6 col-sm-3 col-lg-2"><label class="form-label" for="f-hmin">Harga min</label><input id="f-hmin" class="form-control" type="number" name="hmin" min="0" value="<?=$hmin?:''?>" placeholder="Rp"></div>
<div class="col-6 col-sm-3 col-lg-2"><label class="form-label" for="f-hmax">Harga maks</label><input id="f-hmax" class="form-control" type="number" name="hmax" min="0" value="<?=$hmax?:''?>" placeholder="Rp"></div>
<div class="col-6 col-sm-3 col-lg-3"><label class="form-label" for="f-sort">Urutkan</label><select id="f-sort" class="form-select" name="sort"><?php foreach(['murah'=>'Harga terendah','mahal'=>'Harga tertinggi','kapasitas'=>'Kapasitas terbanyak'] as $v=>$l):?><option value="<?=$v?>" <?=$sort===$v?'selected':''?>><?=$l?></option><?php endforeach;?></select></div>
<div class="col-12 adv-foot"><div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" name="tersedia" id="ts" <?=$only?'checked':''?>><label class="form-check-label" for="ts">Hanya yang tersedia</label></div><a class="link-reset" href="<?=BASE?>/index.php"><i class="bi bi-arrow-counterclockwise"></i> Atur ulang</a></div>
</div></div></div>
</div></form>

<section class="sec" id="kamar">
<div class="sec-head"><div><span class="eyebrow">Pilihan kamar</span><h2 class="sec-title">Temukan kamar yang pas</h2></div>
<?php if($ok):?><p class="sec-note"><b><?=count($list)?></b> tipe kamar &middot; <?=tgl_id($in)?> &ndash; <?=tgl_id($out)?> &middot; <?=$malam?> malam</p><?php endif;?></div>
<?php if(!$ok)echo '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Tanggal tidak valid: check-in tidak boleh lampau.</div>';
if(!$list)echo '<div class="empty"><i class="bi bi-search"></i>Tidak ada kamar yang cocok dengan filter. Coba longgarkan pencarian.</div>';?>
<div class="row g-4"><?php foreach($list as $t):$n=count($t['fr']);$fl=array_unique(array_column($t['fr'],'lantai'));sort($fl);$lnk=BASE.'/detail.php?tipe='.$t['id'].'&'.$qs;?>
<div class="col-12 col-md-6 col-xl-4"><article class="room-card">
<a class="rc-media" href="<?=$lnk?>"><img class="room-img" loading="lazy" alt="<?=e($t['nama'])?>" src="<?=room_img($t['nama'],$t['id'])?>">
<?php if($ok):?><span class="rc-pill<?=$n?'':' full'?>"><?=$n?'Tersedia '.$n.' kamar':'Penuh pada tanggal ini'?></span><?php endif;?>
<?php if(isset($rt[$t['id']])):?><span class="rc-rate"><i class="bi bi-star-fill"></i><?=number_format($rt[$t['id']]['a'],1)?> <small>(<?=$rt[$t['id']]['n']?>)</small></span><?php endif;?></a>
<div class="rc-body">
<h3 class="rc-title"><?=e($t['nama'])?><?php if($ok&&$n):?> <small>&middot; Lantai <?=e(implode(', ',$fl))?></small><?php endif;?></h3>
<ul class="rc-specs"><?php if((int)$t['luas']):?><li><i class="bi bi-aspect-ratio"></i><?=$t['luas']?> m&sup2;</li><?php endif;?><li><i class="bi bi-moon-stars"></i><?=e($t['tempat_tidur'])?></li><li><i class="bi bi-people"></i>Maks <?=$t['kapasitas']?> tamu</li></ul>
<?php $fa=fas_list($t);if($fa):?><div class="rc-chips"><?php foreach(array_slice($fa,0,4) as $f):?><span class="badge fas-badge"><?=e($f)?></span><?php endforeach;?><?php if(count($fa)>4):?><span class="badge fas-badge">+<?=count($fa)-4?></span><?php endif;?></div><?php endif;?>
<div class="rc-foot"><div><div class="price"><?=rp($t['harga'])?> <small>/ malam</small></div>
<?php if($ok):$tf=tarif($pdo,$t['harga'],$in,$out,$malam);?><div class="rc-total">Total <?=$malam?> malam: <b><?=rp($tf['total'])?></b><?=$tf['ket']?' ('.e(implode(', ',$tf['ket'])).')':''?></div><?php endif;?></div>
<div class="rc-actions"><a class="btn btn-outline-primary" href="<?=$lnk?>">Lihat detail</a>
<?php if($ok&&$n):if(can('reservasi.sendiri')):?><a class="btn btn-primary" href="<?=BASE?>/book.php?tipe=<?=$t['id']?>&<?=$qs?>">Pesan</a><?php elseif(!user()):?><a class="btn btn-primary" href="<?=BASE?>/login.php">Masuk untuk memesan</a><?php endif;endif;?></div>
</div></div></article></div><?php endforeach;?></div></section>

<?php if($fs):?><section class="sec"><div class="sec-head"><div><span class="eyebrow">Galeri</span><h2 class="sec-title">Fasilitas &amp; suasana hotel</h2></div><p class="sec-note">Ketuk foto untuk memperbesar</p></div>
<div class="bento"><?php foreach($fs as $f):$u2=BASE.'/uploads/galeri/'.e($f['file']);?>
<div class="tile" data-lightbox data-src="<?=$u2?>" data-cap="<?=e($f['keterangan'])?>"><img loading="lazy" src="<?=$u2?>" alt="<?=e($f['keterangan'])?>"><span><?=e($f['keterangan'])?></span></div><?php endforeach;?></div></section><?php endif;?>

<?php if($ul):?><section class="sec"><div class="sec-head"><div><span class="eyebrow">Ulasan</span><h2 class="sec-title">Kata tamu kami</h2></div></div>
<div class="row g-4"><?php foreach($ul as $x):?><div class="col-md-4"><figure class="quote m-0"><i class="bi bi-quote"></i><div class="stars"><?=str_repeat('&#9733;',(int)$x['rating']).str_repeat('&#9734;',5-(int)$x['rating'])?></div><p><?=e($x['komentar'])?></p>
<figcaption class="who"><span class="avatar"><?=inisial($x['nama'])?></span><div><b><?=e($x['nama'])?></b><small><?=e($x['tipe'])?></small></div></figcaption></figure></div><?php endforeach;?></div></section><?php endif;?>

<section class="sec"><div class="contact">
<div><span class="eyebrow">Lokasi &amp; kontak</span><div class="name mt-2"><?=e(setting('nama_hotel'))?></div><p class="text-muted mb-0">Kami siap membantu pemesanan dan kebutuhan menginap Anda.</p></div>
<div class="d-grid gap-3 align-content-start"><div class="ci"><i class="bi bi-geo-alt"></i><div><small>Alamat</small><span><?=e(setting('alamat'))?></span></div></div>
<div class="ci"><i class="bi bi-telephone"></i><div><small>Telepon</small><span><?=e(setting('telepon'))?></span></div></div></div>
<div class="d-grid gap-3 align-content-start"><div class="ci"><i class="bi bi-envelope"></i><div><small>Email</small><span><?=e(setting('email'))?></span></div></div>
<div class="ci"><i class="bi bi-clock"></i><div><small>Jam layanan</small><span>Check-in <?=e(setting('jam_checkin','14:00'))?> &middot; Check-out <?=e(setting('jam_checkout','12:00'))?></span></div></div></div>
</div></section>
<?php page_bottom();
