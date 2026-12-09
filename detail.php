<?php require __DIR__.'/inc.php';
$id=(int)($_GET['tipe']??0);$s=$pdo->prepare('SELECT * FROM tipe_kamar WHERE id=?');$s->execute([$id]);$t=$s->fetch();
if(!$t){flash('Tipe kamar tidak ditemukan.');header('Location: '.BASE.'/index.php');exit;}
$in=$_GET['in']??date('Y-m-d');$malam=max(1,min(30,(int)($_GET['malam']??1)));
$d=DateTime::createFromFormat('Y-m-d',$in);$out=$d?(clone $d)->modify("+$malam day")->format('Y-m-d'):'';
$ok=$d&&valid_dates($in,$out);$fr=$ok?free_rooms($pdo,$id,$in,$out):[];
$fl=array_unique(array_column($fr,'lantai'));sort($fl);
$ls=$pdo->prepare("SELECT MIN(lantai),MAX(lantai),COUNT(*) FROM kamar WHERE tipe_id=? AND status='aktif'");$ls->execute([$id]);[$lmin,$lmax,$jml]=$ls->fetch(PDO::FETCH_NUM);
$c0=new DateTime(date('Y-m-d'));$c0->modify('-'.((int)$c0->format('N')-1).' day');$c1=(clone $c0)->modify('+42 day');
$rs=$pdo->prepare("SELECT r.checkin,r.checkout FROM reservasi r JOIN kamar k ON k.id=r.kamar_id WHERE k.tipe_id=? AND k.status='aktif' AND r.status IN('dipesan','checkin') AND r.checkin<? AND r.checkout>?");$rs->execute([$id,$c1->format('Y-m-d'),$c0->format('Y-m-d')]);
$occ=[];foreach($rs as $o){for($x=max($o['checkin'],$c0->format('Y-m-d'));$x<min($o['checkout'],$c1->format('Y-m-d'));$x=date('Y-m-d',strtotime("$x +1 day")))$occ[$x]=($occ[$x]??0)+1;}
$bs=$pdo->prepare("SELECT b.dari,b.sampai FROM blokir_kamar b JOIN kamar k ON k.id=b.kamar_id WHERE k.tipe_id=? AND k.status='aktif' AND b.dari<? AND b.sampai>?");$bs->execute([$id,$c1->format('Y-m-d'),$c0->format('Y-m-d')]);
foreach($bs as $o){for($x=max($o['dari'],$c0->format('Y-m-d'));$x<min($o['sampai'],$c1->format('Y-m-d'));$x=date('Y-m-d',strtotime("$x +1 day")))$occ[$x]=($occ[$x]??0)+1;}
$gal=$pdo->prepare("SELECT file,keterangan FROM foto WHERE kategori='kamar' AND tipe_id=? ORDER BY urutan,id");$gal->execute([$id]);$gal=$gal->fetchAll();
$sm=$pdo->prepare('SELECT AVG(rating),COUNT(*) FROM ulasan WHERE tipe_id=?');$sm->execute([$id]);[$ravg,$rn]=$sm->fetch(PDO::FETCH_NUM);
$rv=$pdo->prepare("SELECT u.rating,u.komentar,u.dibuat,SUBSTRING_INDEX(rv.nama_tamu,' ',1) nama FROM ulasan u JOIN reservasi rv ON rv.id=u.reservasi_id WHERE u.tipe_id=? ORDER BY u.id DESC LIMIT 6");$rv->execute([$id]);
page_top($t['nama'],['bare'=>1]);?>
<a class="back-link" href="<?=BASE?>/index.php?<?=e(http_build_query(['in'=>$in,'malam'=>$malam]))?>"><i class="bi bi-arrow-left"></i>Kembali ke pencarian</a>
<div class="page-head d-flex align-items-center flex-wrap gap-2 gap-md-3"><h1 class="page-title"><?=e($t['nama'])?></h1><?php if($rn):?><span class="rate"><i class="bi bi-star-fill"></i><?=number_format($ravg,1)?> <small>(<?=$rn?> ulasan)</small></span><?php endif;?></div>
<div class="row g-4 g-xl-5"><div class="col-lg-7">
<?php if($gal):?><div class="gallery-main"><img id="gmain" class="room-img-lg" alt="<?=e($t['nama'])?>" src="<?=BASE?>/uploads/galeri/<?=e($gal[0]['file'])?>" style="cursor:zoom-in"><span class="zoom-hint"><i class="bi bi-arrows-fullscreen"></i></span></div>
<div id="gcap" class="small text-muted mt-2"></div>
<div class="gthumbs mt-2"><?php foreach($gal as $g):?><img class="gthumb" loading="lazy" alt="" src="<?=BASE?>/uploads/galeri/<?=e($g['file'])?>" data-full="<?=BASE?>/uploads/galeri/<?=e($g['file'])?>" data-cap="<?=e($g['keterangan'])?>"><?php endforeach;?></div>
<?php else:?><div class="gallery-main"><img class="room-img-lg" alt="<?=e($t['nama'])?>" src="<?=room_img($t['nama'],$t['id'])?>"></div><?php endif;?>
<div class="spec-grid">
<div class="spec"><i class="bi bi-aspect-ratio"></i><div><small>Luas</small><b><?=(int)$t['luas']?$t['luas'].' m&sup2;':'-'?></b></div></div>
<div class="spec"><i class="bi bi-moon-stars"></i><div><small>Tempat tidur</small><b><?=e($t['tempat_tidur']?:'-')?></b></div></div>
<div class="spec"><i class="bi bi-people"></i><div><small>Kapasitas</small><b>Maks <?=$t['kapasitas']?> tamu</b></div></div>
<div class="spec"><i class="bi bi-building"></i><div><small>Lokasi</small><b><?=$jml?> kamar &middot; Lt <?=$lmin==$lmax?$lmin:"$lmin&ndash;$lmax"?></b></div></div></div>
<p class="text-body-secondary"><?=e($t['deskripsi'])?></p>
<h2 class="sub-h">Fasilitas</h2><ul class="fac-list"><?php foreach(fas_list($t) as $f):?><li><?=e($f)?></li><?php endforeach;?></ul>
<h2 class="sub-h">Kalender ketersediaan <small>Klik tanggal untuk memilih check-in</small></h2>
<div class="card card-body"><table class="table table-bordered text-center small cal"><tr><?php foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $h)echo '<th>'.$h.'</th>';?></tr>
<?php for($i=0;$i<42;$i++){$dx=(clone $c0)->modify("+$i day");$k=$dx->format('Y-m-d');if($i%7==0)echo '<tr>';$free=$jml-($occ[$k]??0);
 $mo=($i==0||$dx->format('j')==1)?'<span class="mo">'.explode(' ',tgl_id($k,false))[1].'</span>':'';
 if($k<date('Y-m-d'))echo '<td class="text-muted">'.$mo.$dx->format('j').'</td>';
 else echo '<td class="'.($free<=0?'cal-full':($free<=max(1,ceil($jml*.25))?'cal-few':'cal-ok')).'"><a class="text-reset text-decoration-none" href="?tipe='.$id.'&in='.$k.'&malam='.$malam.'" title="'.max(0,$free).' kamar tersedia">'.$mo.$dx->format('j').'</a></td>';
 if($i%7==6)echo '</tr>';}?></table>
<div class="legend"><span><span class="badge cal-ok">banyak</span> Banyak tersedia</span><span><span class="badge cal-few">terbatas</span> Hampir penuh</span><span><span class="badge cal-full">penuh</span> Tidak tersedia</span></div></div>
<h2 class="sub-h">Ulasan tamu <?php if($rn)echo '<small><i class="bi bi-star-fill star"></i> '.number_format($ravg,1).' dari '.$rn.' ulasan</small>';?></h2>
<?php foreach($rv as $u2):?><div class="rv"><span class="avatar"><?=inisial($u2['nama'])?></span><div><div class="d-flex align-items-center flex-wrap gap-2"><b><?=e($u2['nama'])?></b><span class="stars"><?=str_repeat('&#9733;',(int)$u2['rating']).str_repeat('&#9734;',5-(int)$u2['rating'])?></span><small class="text-muted"><?=tgl_id(substr($u2['dibuat'],0,10))?></small></div><p><?=e($u2['komentar'])?></p></div></div><?php endforeach;if(!$rn)echo '<div class="empty"><i class="bi bi-chat-square-text"></i>Belum ada ulasan untuk tipe kamar ini.</div>';?></div>
<div class="col-lg-5"><div class="card book-card sticky-box" id="pesan"><div class="price mb-3"><?=rp($t['harga'])?> <small>/ malam</small></div>
<form method="get" action="<?=BASE?>/book.php" data-hitung data-harga="<?=$t['harga']?>" data-rates='<?=e(rates_json($pdo,$t['harga']))?>'><input type="hidden" name="tipe" value="<?=$id?>">
<div class="row g-3 mb-2"><div class="col-7"><label class="form-label" for="d-in">Check-in</label><input id="d-in" class="form-control" type="date" name="in" value="<?=e($in)?>" min="<?=date('Y-m-d')?>" required></div>
<div class="col-5"><label class="form-label" for="d-malam">Malam</label><input id="d-malam" class="form-control" type="number" name="malam" min="1" max="30" value="<?=$malam?>" required></div></div>
<div class="sum"><span>Check-out</span><b class="out"><?=e($out)?></b></div>
<?php $tf=tarif($pdo,$t['harga'],$in,$out,$malam);?><div class="sum grand"><span>Total</span><b class="total"><?=rp($tf['total'])?></b></div>
<?php if($tf['ket'])echo '<p class="note mb-0">Termasuk: '.e(implode(', ',$tf['ket'])).'</p>';?>
<?php if($ok&&$fr):?><div class="avail"><i class="bi bi-check-circle-fill"></i>Tersedia <?=count($fr)?> kamar &middot; Lantai <?=e(implode(', ',$fl))?></div><?php elseif($ok):?><div class="avail full"><i class="bi bi-x-circle-fill"></i>Penuh pada tanggal ini. Coba tanggal lain.</div><?php endif;?>
<?php if(can('reservasi.sendiri')):?><button class="btn btn-primary btn-lg w-100 mt-2">Pesan sekarang</button>
<?php elseif(!user()):?><a class="btn btn-primary btn-lg w-100 mt-2" href="<?=BASE?>/login.php">Masuk untuk memesan</a>
<?php else:?><p class="note">Pemesanan online khusus akun Tamu.</p><?php endif;?></form></div></div></div>
<div class="mbar"><div><div class="price"><?=rp($t['harga'])?></div><small class="text-muted">per malam</small></div><a class="btn btn-primary" href="#pesan">Cek &amp; pesan</a></div>
<?php page_bottom();
