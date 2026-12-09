<?php require __DIR__.'/inc.php';
if(!user()){header('Location: '.BASE.'/login.php');exit;}
$id=(int)($_GET['id']??0);$staff=can('reservasi.kelola');
$s=$pdo->prepare('SELECT r.*,t.nama tipe,k.nomor,k.lantai FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.id=?'.($staff?'':' AND r.user_id=?'));
$s->execute($staff?[$id]:[$id,user()['id']]);$r=$s->fetch();
if(!$r){http_response_code(404);flash('Voucher tidak ditemukan.');header('Location: '.BASE.'/index.php');exit;}
$p=$pdo->prepare("SELECT * FROM pembayaran WHERE reservasi_id=? AND status='berhasil' ORDER BY id DESC LIMIT 1");$p->execute([$id]);$pay=$p->fetch();
page_top('E-Voucher Reservasi',['bare'=>1]);$sb=$r['status']==='batal'?['danger','DIBATALKAN']:($r['bayar']==='lunas'?['success','LUNAS']:['warning','BELUM DIBAYAR']);?>
<div class="ticket"><div class="ticket-head"><div class="t-brand"><img src="<?=BASE?>/assets/img/logo-mark-gold.png" alt=""><div><?=e(setting('nama_hotel','Faran\'z Hotel'))?><small><?=e(setting('alamat',''))?> &middot; <?=e(setting('telepon',''))?></small></div></div>
<span class="badge text-bg-<?=$sb[0]?> fs-6"><?=$sb[1]?></span></div>
<div class="ticket-body"><div class="row g-4"><div class="col-sm-8"><div class="eyebrow">E-Voucher &middot; Kode booking</div><div class="code-big"><?=kode($id)?></div>
<dl class="kv"><dt>Nama tamu</dt><dd><?=e($r['nama_tamu'])?> (<?=(int)$r['jumlah_tamu']?> orang)</dd><dt>Kamar</dt><dd><?=e($r['tipe'])?> &middot; No. <?=e($r['nomor'])?> &middot; Lantai <?=(int)$r['lantai']?></dd>
<dt>Check-in</dt><dd><?=tgl_id($r['checkin'])?> &middot; mulai <?=e(setting('jam_checkin','14:00'))?></dd><dt>Check-out</dt><dd><?=tgl_id($r['checkout'])?> (<?=$r['malam']?> malam)</dd>
<?php if($r['permintaan']):?><dt>Permintaan</dt><dd><?=e($r['permintaan'])?></dd><?php endif;?>
<?php if($r['diskon']):?><dt>Diskon promo</dt><dd>-<?=rp($r['diskon'])?> (<?=e($r['kode_promo'])?>)</dd><?php endif;?><dt>Total</dt><dd><?=rp($r['total'])?></dd>
<?php if($pay):?><dt>Pembayaran</dt><dd><?=e($pay['metode'])?> &middot; <?=e($pay['kode'])?><br><small class="text-muted fw-normal"><?=e($pay['dibayar'])?></small></dd><?php endif;?></dl></div>
<div class="col-sm-4"><div class="qr-side"><div class="qr-box"><div id="qr" data-text="<?=kode($id)?>"></div></div><small class="text-muted">Tunjukkan saat check-in</small></div></div></div></div>
<div class="ticket-foot"><p class="small text-muted mb-3">Check-in mulai pukul <?=e(setting('jam_checkin','14:00'))?>, check-out maksimal pukul <?=e(setting('jam_checkout','12:00'))?>. Late check-out dikenakan <?=(int)setting('late_persen_1',50)?>% tarif malam (hingga pukul <?=e(setting('late_batas','18:00'))?>) atau <?=(int)setting('late_persen_2',100)?>% (setelahnya). Deposit jaminan dikembalikan saat check-out setelah dikurangi denda kerusakan, kekotoran, atau kehilangan bila ada. Dokumen ini dibuat untuk keperluan simulasi proyek UAS.</p>
<button class="btn btn-primary no-print" onclick="window.print()"><i class="bi bi-printer"></i>Cetak / Simpan PDF</button> <a class="btn btn-outline-secondary no-print" href="invoice.php?id=<?=$id?>">Lihat invoice</a></div></div>
<?php page_bottom('<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>');
