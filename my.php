<?php require __DIR__.'/inc.php';need('reservasi.sendiri');$u=user();
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 $pdo->prepare("UPDATE reservasi SET status='batal' WHERE id=? AND user_id=? AND status='dipesan'")->execute([(int)$_POST['id'],$u['id']]);
 flash('Reservasi dibatalkan.');header('Location: my.php');exit;}
$s=$pdo->prepare('SELECT r.*,k.nomor,t.nama tipe,(SELECT COUNT(*) FROM ulasan u WHERE u.reservasi_id=r.id) ada_ulasan FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.user_id=? ORDER BY r.id DESC');$s->execute([$u['id']]);
page_top('Pesanan Saya',['sub'=>'Riwayat dan status reservasi Anda.']);$rows=$s->fetchAll();
$stm=['dipesan'=>'info','checkin'=>'success','checkout'=>'secondary','batal'=>'danger'];$byr=['lunas'=>'success','belum'=>'warning'];
if(!$rows):?><div class="empty"><i class="bi bi-journal-x"></i><span>Belum ada pesanan. <a href="<?=BASE?>/index.php">Cari kamar sekarang</a></span></div>
<?php else:?><div class="table-responsive"><table class="table"><tr><th>Kode</th><th>Kamar</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Bayar</th><th></th></tr>
<?php foreach($rows as $r):?><tr><td><b><?=kode($r['id'])?></b></td><td><?=e($r['tipe'])?> (<?=e($r['nomor'])?>)</td><td><?=tgl_id($r['checkin'],false)?> &rarr; <?=tgl_id($r['checkout'])?></td><td><?=rp($r['total'])?></td><td><?=lencana($r['status'],$stm)?></td><td><?=lencana($r['bayar'],$byr)?></td>
<td class="text-nowrap"><?php if($r['status']==='dipesan'&&$r['bayar']==='belum')echo '<a class="btn btn-sm btn-primary" href="'.BASE.'/bayar.php?id='.$r['id'].'">Bayar</a> ';if($r['status']!=='batal')echo '<a class="btn btn-sm btn-outline-secondary" href="'.BASE.'/voucher.php?id='.$r['id'].'">Voucher</a> ';if($r['status']==='checkout'&&!$r['ada_ulasan'])echo '<a class="btn btn-sm btn-outline-warning" href="'.BASE.'/ulasan.php?id='.$r['id'].'">Beri ulasan</a> ';if($r['status']==='dipesan')echo btn($r['id'],'batal','Batalkan','outline-danger','Batalkan reservasi?');?></td></tr><?php endforeach;?></table></div><?php endif;?>
<?php page_bottom();
