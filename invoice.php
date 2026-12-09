<?php require __DIR__.'/inc.php';if(!user()){header('Location: '.BASE.'/login.php');exit;}
$id=(int)($_GET['id']??0);$staff=can('reservasi.kelola');
$s=$pdo->prepare('SELECT r.*,t.nama tipe,t.harga,k.nomor,k.lantai FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.id=?'.($staff?'':' AND r.user_id=?'));$s->execute($staff?[$id]:[$id,user()['id']]);$r=$s->fetch();
if(!$r){flash('Invoice tidak ditemukan.');header('Location: '.BASE.'/index.php');exit;}
$f=$pdo->prepare('SELECT * FROM folio WHERE reservasi_id=? ORDER BY id');$f->execute([$id]);$items=$f->fetchAll();
$p=$pdo->prepare("SELECT * FROM pembayaran WHERE reservasi_id=? AND status='berhasil' ORDER BY id");$p->execute([$id]);$pays=$p->fetchAll();
$dq=$pdo->prepare('SELECT * FROM deposit WHERE reservasi_id=?');$dq->execute([$id]);$dp=$dq->fetch();
$ext=array_sum(array_map(fn($x)=>$x['jenis']==='perpanjangan'?(int)$x['malam']:0,$items));$awal=max(1,$r['malam']-$ext);
$sf=array_sum(array_map(fn($x)=>$x['qty']*$x['harga'],$items));$tot=$r['total']+$sf;$dib=array_sum(array_column($pays,'jumlah'));
page_top('Invoice '.kode($id),['bare'=>1]);?>
<div class="ticket"><div class="ticket-head"><div class="t-brand"><img src="<?=BASE?>/assets/img/logo-mark-gold.png" alt=""><div><?=e(setting('nama_hotel','Faran\'z Hotel'))?><small><?=e(setting('alamat',''))?> &middot; <?=e(setting('telepon',''))?></small></div></div><div class="text-end"><div class="small opacity-75">INVOICE</div><b class="fs-4"><?=kode($id)?></b></div></div>
<div class="ticket-body"><p class="mb-1">Tamu: <b><?=e($r['nama_tamu'])?></b></p><p class="small text-muted mb-3">Kamar <?=e($r['nomor'])?> (<?=e($r['tipe'])?>, Lt <?=(int)$r['lantai']?>) &middot; <?=tgl_id($r['checkin'],false)?> s/d <?=tgl_id($r['checkout'])?></p>
<div class="table-responsive"><table class="table table-sm no-stack"><tr><th>Deskripsi</th><th class="text-end">Qty</th><th class="text-end">Harga</th><th class="text-end">Jumlah</th></tr>
<tr><td>Kamar <?=e($r['tipe'])?></td><td class="text-end"><?=$awal?> mlm</td><td class="text-end"><?=rp(($r['total']+$r['diskon'])/$awal)?></td><td class="text-end"><?=rp($r['total']+$r['diskon'])?></td></tr>
<?php if($r['diskon']):?><tr><td>Diskon promo <?=e($r['kode_promo'])?></td><td></td><td></td><td class="text-end">-<?=rp($r['diskon'])?></td></tr><?php endif;?>
<?php foreach($items as $x):?><tr><td><?=e($x['item'])?><?=$x['foto']?' <a class="small no-print" href="'.BASE.'/foto.php?id='.$x['id'].'">bukti</a>':''?></td><td class="text-end"><?=$x['qty']?></td><td class="text-end"><?=rp($x['harga'])?></td><td class="text-end"><?=rp($x['qty']*$x['harga'])?></td></tr><?php endforeach;?>
<tr class="table-secondary"><th colspan="3" class="text-end">Total tagihan</th><th class="text-end"><?=rp($tot)?></th></tr></table></div>
<?php foreach($pays as $y)echo '<div class="small text-muted">Dibayar '.e($y['dibayar']).' &middot; '.e($y['metode']).' &middot; '.e($y['kode']).' &middot; '.rp($y['jumlah']).'</div>';?>
<?php if($dp):?><div class="small border rounded p-2 my-3">Deposit jaminan <?=rp($dp['jumlah'])?> &middot; dipotong <?=rp($dp['dipotong'])?> &middot; <?=$dp['status']==='dikembalikan'?'dikembalikan <b>'.rp($dp['dikembalikan']).'</b> ('.e(substr($dp['dikembalikan_at'],0,16)).')':'masih ditahan, sisa <b>'.rp($dp['jumlah']-$dp['dipotong']).'</b>'?></div><?php endif;?>
<div class="sum grand"><span>Total dibayar <b class="text-body"><?=rp($dib)?></b></span><span>Sisa <b class="<?=$tot-$dib>0?'text-danger':'text-success'?>"><?=rp(max(0,$tot-$dib))?></b></span></div>
<button class="btn btn-primary no-print mt-3" onclick="window.print()"><i class="bi bi-printer"></i>Cetak / Simpan PDF</button></div></div>
<?php page_bottom();
