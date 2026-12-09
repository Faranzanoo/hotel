<?php require __DIR__.'/../inc.php';need('reservasi.kelola');
$id=(int)($_REQUEST['id']??0);
$s=$pdo->prepare('SELECT r.*,t.nama tipe,k.nomor,k.lantai,k.kebersihan,(r.checkin>CURDATE()) dini FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.id=?');$s->execute([$id]);$r=$s->fetch();
if(!$r||$r['status']!=='dipesan'){flash('Reservasi tidak ditemukan atau tidak dalam status dipesan.');header('Location: reservasi.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$idn=trim($_POST['no_identitas']??'');$tunai=isset($_POST['tunai']);$dep=max(0,(int)($_POST['deposit']??0));
 if($r['kebersihan']!=='siap')flash('Gagal: kamar '.$r['nomor'].' belum siap ('.$r['kebersihan'].'). Selesaikan housekeeping atau pindahkan tamu lewat halaman Tagihan.');elseif(!preg_match('/^[A-Za-z0-9]{8,30}$/',$idn))flash('Nomor identitas (KTP/Paspor) wajib diisi, 8-30 karakter huruf/angka.');
 elseif($dep>0&&!isset($_POST['deposit_ok']))flash('Gagal: centang "Deposit diterima" setelah uang jaminan diterima (atau isi 0 untuk tanpa deposit).');
 elseif($r['bayar']==='belum'&&!$tunai)flash('Pembayaran belum lunas. Centang "Terima pembayaran di tempat" setelah uang diterima.');
 else{$pdo->beginTransaction();
  if($r['bayar']==='belum'){
   $pdo->prepare("UPDATE reservasi SET bayar='lunas',bayar_batas=NULL WHERE id=?")->execute([$id]);
   $pdo->prepare("INSERT INTO pembayaran(reservasi_id,metode,kode,jumlah,status,dibayar) SELECT id,'TUNAI',CONCAT('CSH',LPAD(id,8,'0'),'-',UNIX_TIMESTAMP()),total,'berhasil',NOW() FROM reservasi WHERE id=?")->execute([$id]);}
  $pdo->prepare("UPDATE reservasi SET status='checkin',no_identitas=?,checkin_at=NOW() WHERE id=? AND status='dipesan'")->execute([$idn,$id]);
  if($dep>0)$pdo->prepare("INSERT INTO deposit(reservasi_id,jumlah,diterima_at,oleh) VALUES(?,?,NOW(),?)")->execute([$id,$dep,user()['nama']]);
  $pdo->commit();flash('Check-in berhasil: '.kode($id).' - kamar '.$r['nomor'].' (lantai '.$r['lantai'].').');header('Location: hari-ini.php');exit;}}
page_top('Check-in '.kode($id));?>
<div class="card card-body" style="max-width:560px"><p class="mb-1"><b><?=e($r['nama_tamu'])?></b> &middot; <?=(int)$r['jumlah_tamu']?> tamu &middot; <span class="badge text-bg-<?=$r['sumber']==='online'?'info':'dark'?>"><?=e($r['sumber'])?></span></p>
<p class="mb-1"><?=e($r['tipe'])?> &middot; Kamar <b><?=e($r['nomor'])?></b> (Lantai <?=(int)$r['lantai']?>) &middot; <?=e($r['checkin'])?> &rarr; <?=e($r['checkout'])?> (<?=$r['malam']?> malam)</p>
<?php if($r['permintaan'])echo '<p class="mb-1 small">Permintaan: '.e($r['permintaan']).'</p>';if($r['dini'])echo '<div class="alert alert-info py-1 small">Check-in lebih awal dari jadwal.</div>';?>
<form method="post" class="mt-2"><?=tok()?><input type="hidden" name="id" value="<?=$id?>">
<?php if(!$r['dini']&&date('H:i')<setting('jam_checkin','14:00'))echo '<div class="alert alert-info py-1 small">Check-in lebih awal dari jam standar ('.e(setting('jam_checkin','14:00')).'): bergantung pada kesiapan kamar.</div>';?><label class="form-label small mb-0">Nomor identitas (KTP/Paspor)</label><input class="form-control mb-2" name="no_identitas" maxlength="30" required>
<?php if($r['bayar']==='belum'):?><div class="alert alert-warning py-2">Belum lunas: tagih <b><?=rp($r['total'])?></b> di tempat.</div>
<div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="tunai" id="tn"><label class="form-check-label" for="tn">Terima pembayaran di tempat (<?=rp($r['total'])?>)</label></div>
<?php else:?><p class="text-success small">Pembayaran sudah lunas.</p><?php endif;?>
<?php $dn=(int)setting('deposit_nominal',0);if($dn>0):?><label class="form-label small mb-0">Deposit jaminan (Rp)</label><input class="form-control mb-2" type="number" name="deposit" min="0" value="<?=$dn?>"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="deposit_ok" id="dpo"><label class="form-check-label" for="dpo">Deposit diterima tunai (dikembalikan saat check-out, dikurangi denda bila ada)</label></div><?php endif;?>
<button class="btn btn-success">Proses Check-in</button> <a class="btn btn-link" href="reservasi.php">Batal</a></form></div>
<?php page_bottom();
