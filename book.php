<?php require __DIR__.'/inc.php';need('reservasi.sendiri');
$tipe=(int)($_REQUEST['tipe']??0);$in=$_REQUEST['in']??'';$malam=max(1,min(30,(int)($_REQUEST['malam']??1)));$lantai=(int)($_REQUEST['lantai']??0);
$s=$pdo->prepare('SELECT * FROM tipe_kamar WHERE id=?');$s->execute([$tipe]);$t=$s->fetch();
$d=DateTime::createFromFormat('Y-m-d',$in);
if(!$t||!$d){flash('Pilih tipe kamar dan tanggal yang valid.');header('Location: '.BASE.'/index.php');exit;}
$out=(clone $d)->modify("+$malam day")->format('Y-m-d');$ok=valid_dates($in,$out);
$promo=strtoupper(trim($_REQUEST['promo']??''));$tfx=tarif($pdo,$t['harga'],$in,$out,$malam);[$pp,$disc,$perr]=promo_hitung($pdo,$promo,$malam,$tfx['total']);
$tamu=max(1,min((int)$t['kapasitas'],(int)($_REQUEST['tamu']??1)));$minta=trim($_REQUEST['permintaan']??'');$minta=preg_match('/^.{0,255}/su',$minta,$mm)?$mm[0]:'';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['konfirmasi'])){chk();
 if($promo!==''&&$perr){flash($perr);$id=false;}else $id=$ok?book($pdo,$tipe,$in,$out,user()['id'],user()['nama'],$lantai,$tamu,$minta,true,$promo):false;
 if($id){flash('Reservasi dibuat. Selesaikan pembayaran dalam '.(int)setting('batas_bayar_menit',30).' menit.');header('Location: '.BASE.'/bayar.php?id='.$id);exit;}
 if(!($promo!==''&&$perr))flash($ok?'Maaf, kamar pada pilihan tersebut sudah terisi. Coba lantai atau tanggal lain.':'Tanggal tidak valid.');}
$fr=$ok?free_rooms($pdo,$tipe,$in,$out):[];$fl=array_unique(array_column($fr,'lantai'));sort($fl);
page_top('Konfirmasi Pemesanan',['sub'=>'Periksa detail pesanan Anda, lalu lanjutkan ke pembayaran.']);?>
<form method="post" data-hitung data-harga="<?=$t['harga']?>" data-rates='<?=e(rates_json($pdo,$t['harga']))?>'><?=tok()?><input type="hidden" name="tipe" value="<?=$tipe?>">
<div class="row g-4"><div class="col-lg-7"><div class="card card-body p-4"><h2 class="h5 mb-3">Detail menginap</h2>
<div class="row g-3"><div class="col-7"><label class="form-label" for="b-in">Check-in</label><input id="b-in" class="form-control" type="date" name="in" value="<?=e($in)?>" min="<?=date('Y-m-d')?>" required></div>
<div class="col-5"><label class="form-label" for="b-malam">Lama menginap (malam)</label><input id="b-malam" class="form-control" type="number" name="malam" min="1" max="30" value="<?=$malam?>" required></div>
<div class="col-sm-6"><label class="form-label" for="b-tamu">Jumlah tamu (maks <?=$t['kapasitas']?>)</label><input id="b-tamu" class="form-control" type="number" name="tamu" min="1" max="<?=$t['kapasitas']?>" value="<?=$tamu?>" required></div>
<div class="col-sm-6"><label class="form-label" for="b-lantai">Preferensi lantai</label><select id="b-lantai" class="form-select" name="lantai"><option value="0">Bebas (otomatis)</option><?php foreach($fl as $l):?><option value="<?=$l?>" <?=$lantai==$l?'selected':''?>>Lantai <?=$l?></option><?php endforeach;?></select></div>
<div class="col-12"><label class="form-label" for="b-minta">Permintaan khusus (opsional)</label><textarea id="b-minta" class="form-control" name="permintaan" rows="3" maxlength="255" placeholder="Contoh: kamar jauh dari lift, tambahan bantal"><?=e($minta)?></textarea></div>
<div class="col-12"><label class="form-label" for="b-promo">Kode promo (opsional)</label><div class="input-icon"><i class="bi bi-ticket-perforated"></i><input id="b-promo" class="form-control" name="promo" value="<?=e($promo)?>" placeholder="mis. HEMAT10" style="text-transform:uppercase"></div></div></div>
<?php if($perr)echo '<div class="alert alert-warning mt-3 mb-0 small">'.e($perr).'</div>';?></div></div>
<div class="col-lg-5"><div class="card book-card sticky-box"><h2 class="h5 mb-3">Ringkasan</h2>
<div class="ref-sum"><img alt="" src="<?=room_img($t['nama'],$t['id'])?>"><div><b><?=e($t['nama'])?></b><small><?=rp($t['harga'])?> / malam</small></div></div>
<div class="sum"><span>Check-out</span><b class="out"><?=e($out)?></b></div>
<div class="sum"><span>Subtotal</span><b class="total"><?=rp($tfx['total'])?></b></div>
<?php if($tfx['ket'])echo '<p class="note">Termasuk: '.e(implode(', ',$tfx['ket'])).'</p>';?>
<?php if($pp):?><div class="sum"><span>Diskon <?=e($pp['kode'])?></span><b class="text-success">-<?=rp($disc)?></b></div><div class="sum grand"><span>Total bayar</span><b><?=rp($tfx['total']-$disc)?></b></div>
<?php else:?><p class="note">Tekan "Cek ketersediaan" setelah mengisi kode promo untuk melihat diskon.</p><?php endif;?>
<?php if(!$ok)echo '<div class="alert alert-warning mt-3 mb-0">Tanggal tidak valid.</div>';elseif(!$fr)echo '<div class="alert alert-danger mt-3 mb-0">Penuh pada tanggal ini.</div>';?>
<button class="btn btn-primary btn-lg w-100 mt-3" name="konfirmasi" value="1" <?=$ok&&$fr?'':'disabled'?>>Pesan &amp; Bayar</button>
<button class="btn btn-outline-secondary w-100 mt-2" formmethod="get" formaction="<?=BASE?>/book.php">Cek ketersediaan</button>
<a class="btn btn-link w-100 mt-1" href="<?=BASE?>/detail.php?tipe=<?=$tipe?>">Lihat detail kamar</a></div></div></div></form>
<?php page_bottom();
