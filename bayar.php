<?php require __DIR__.'/inc.php';need('reservasi.sendiri');$u=user();
$id=(int)($_REQUEST['id']??0);
$s=$pdo->prepare('SELECT r.*,t.nama tipe,k.nomor,k.lantai,TIMESTAMPDIFF(SECOND,NOW(),r.bayar_batas) sisa FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.id=? AND r.user_id=?');$s->execute([$id,$u['id']]);$r=$s->fetch();
if(!$r){flash('Pesanan tidak ditemukan.');header('Location: '.BASE.'/my.php');exit;}
$pm=$pdo->prepare("SELECT * FROM pembayaran WHERE reservasi_id=? AND status='menunggu' LIMIT 1");$pm->execute([$id]);$pay=$pm->fetch();
if(!$pay&&$r['bayar']==='belum'&&$r['status']==='dipesan'){
 $pdo->prepare("INSERT INTO pembayaran(reservasi_id,metode,kode,jumlah) VALUES(?,'QRIS',?,?)")->execute([$id,kode($id).'-'.strtoupper(bin2hex(random_bytes(3))),$r['total']]);
 $pm->execute([$id]);$pay=$pm->fetch();}
if($_SERVER['REQUEST_METHOD']==='POST'&&$pay){chk();   // simulasi callback "pembayaran berhasil" dari payment gateway
 $pdo->beginTransaction();
 $up=$pdo->prepare("UPDATE reservasi SET bayar='lunas',bayar_batas=NULL WHERE id=? AND user_id=? AND bayar='belum' AND status='dipesan'");$up->execute([$id,$u['id']]);
 if($up->rowCount()){$pdo->prepare("UPDATE pembayaran SET status='berhasil',dibayar=NOW() WHERE id=?")->execute([$pay['id']]);$pdo->commit();flash('Pembayaran berhasil! Berikut e-voucher Anda.');header('Location: '.BASE.'/voucher.php?id='.$id);exit;}
 $pdo->rollBack();flash('Pesanan tidak dapat dibayar (sudah lunas atau kedaluwarsa).');header('Location: '.BASE.'/my.php');exit;}
page_top('Pembayaran');?>
<div class="row g-4 justify-content-center"><div class="col-lg-5"><div class="card card-body p-4"><h2 class="h5 mb-3">Ringkasan pesanan</h2>
<dl class="kv"><dt>Kode booking</dt><dd><?=kode($id)?></dd><dt>Kamar</dt><dd><?=e($r['tipe'])?> &middot; No. <?=e($r['nomor'])?> (Lt <?=(int)$r['lantai']?>)</dd><dt>Menginap</dt><dd><?=tgl_id($r['checkin'],false)?> &rarr; <?=tgl_id($r['checkout'])?></dd><dt>Durasi</dt><dd><?=$r['malam']?> malam &middot; <?=(int)$r['jumlah_tamu']?> tamu</dd></dl>
<div class="sum grand"><span>Total</span><b><?=rp($r['total'])?></b></div></div></div>
<div class="col-lg-6"><?php if($r['bayar']==='lunas'):?><div class="alert alert-success mb-0"><i class="bi bi-check-circle-fill me-2"></i>Pesanan ini sudah lunas. <a href="<?=BASE?>/voucher.php?id=<?=$id?>">Lihat e-voucher</a></div>
<?php elseif($r['status']==='batal'||!$pay):?><div class="alert alert-danger mb-0"><i class="bi bi-x-circle-fill me-2"></i>Pesanan dibatalkan atau waktu pembayaran habis. <a href="<?=BASE?>/index.php">Cari kamar lagi</a></div>
<?php else:?><div class="card card-body text-center p-4"><div class="alert alert-warning py-2 small text-start"><i class="bi bi-info-circle me-1"></i>SIMULASI &mdash; bukan pembayaran sungguhan, tidak terhubung ke payment gateway.</div>
<h2 class="h5 mt-2 mb-1">Bayar dengan QRIS</h2><p class="small text-muted mb-3"><?=e(strtoupper(setting('nama_hotel','Faran\'z Hotel')))?> &middot; <?=e($pay['kode'])?></p>
<div class="mb-3"><div id="qr" class="qr-box" data-text="SIMULASI-QRIS|<?=e($pay['kode'])?>|IDR<?=(int)$r['total']?>"></div></div>
<p class="price mb-2"><?=rp($r['total'])?></p>
<?php if($r['sisa']!==null):?><p><span class="countdown"><i class="bi bi-clock"></i>Selesaikan dalam <b id="cd" data-sisa="<?=max(0,(int)$r['sisa'])?>"></b></span></p><?php endif;?>
<p class="small text-muted">Pada pembayaran sungguhan, tamu memindai QR ini dengan aplikasi e-wallet atau mobile banking. Di sini, tekan tombol di bawah untuk mensimulasikan pembayaran berhasil.</p>
<form method="post"><?=tok()?><input type="hidden" name="id" value="<?=$id?>"><button class="btn btn-primary btn-lg w-100">Simulasikan: Pembayaran Berhasil</button><a class="btn btn-link mt-1" href="<?=BASE?>/my.php">Bayar nanti</a></form></div><?php endif;?></div></div>
<?php page_bottom('<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>');
