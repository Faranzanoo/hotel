<?php require __DIR__.'/../inc.php';need('reservasi.kelola');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 flash(do_checkout($pdo,(int)$_POST['id']));header('Location: hari-ini.php');exit;}
$B='SELECT r.*,t.nama tipe,k.nomor,k.lantai FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE ';
$arr=$pdo->query($B."r.status='dipesan' AND r.checkin<=CURDATE() AND r.checkout>CURDATE() ORDER BY r.checkin,r.id")->fetchAll();
$dep=$pdo->query($B."r.status='checkin' AND r.checkout<=CURDATE() ORDER BY r.id")->fetchAll();
$stay=$pdo->query($B."r.status='checkin' AND r.checkout>CURDATE() ORDER BY r.checkout")->fetchAll();
$aktif=(int)$pdo->query("SELECT COUNT(*) FROM kamar WHERE status='aktif'")->fetchColumn();
$terisi=(int)$pdo->query("SELECT COUNT(DISTINCT kamar_id) FROM reservasi WHERE status IN('dipesan','checkin') AND checkin<=CURDATE() AND checkout>CURDATE()")->fetchColumn();
$kpi=[['Kedatangan hari ini',count($arr)],['Keberangkatan hari ini',count($dep)],['Sedang menginap',count($stay)],['Kamar kosong malam ini',($aktif-$terisi).' / '.$aktif]];
function baris($r,$aksi){echo '<tr><td><a href="'.BASE.'/voucher.php?id='.$r['id'].'">'.kode($r['id']).'</a></td><td>'.e($r['nama_tamu']).'</td><td>'.e($r['tipe']).' ('.e($r['nomor']).', Lt '.(int)$r['lantai'].')</td><td>'.tgl_id($r['checkin'],false).' &rarr; '.tgl_id($r['checkout']).'</td><td><span class="badge text-bg-'.($r['bayar']==='lunas'?'success':'warning').'">'.e($r['bayar']).'</span> <span class="badge text-bg-'.($r['sumber']==='online'?'info':'dark').'">'.e($r['sumber']).'</span></td><td>'.$aksi.'</td></tr>';}
$h='<div class="table-responsive"><table class="table table-sm"><tr><th>Kode</th><th>Tamu</th><th>Kamar</th><th>Tanggal</th><th>Status</th><th></th></tr>';
function seksi($judul,$rows,$aksi,$kosong,$ikon){global $h;echo '<h6>'.e($judul).' <span class="badge text-bg-secondary count">'.count($rows).'</span></h6>';
 if(!$rows){echo '<div class="empty"><i class="bi '.$ikon.'"></i>'.e($kosong).'</div>';return;}
 echo $h;foreach($rows as $r)baris($r,$aksi($r));echo '</table></div>';}
page_top('Hari Ini · '.tgl_id(date('Y-m-d')));?>
<div class="row g-3 mb-4"><?php foreach($kpi as $i=>$k):?><div class="col-6 col-xl-3"><div class="card kpi kpi-i"><span class="kpi-ico"><i class="bi <?=['bi-box-arrow-in-right','bi-box-arrow-left','bi-person-check','bi-door-closed'][$i]?>"></i></span><div><div class="l"><?=e($k[0])?></div><div class="v"><?=e($k[1])?></div></div></div></div><?php endforeach;?></div>
<?php seksi('Kedatangan hari ini',$arr,fn($r)=>'<a class="btn btn-sm btn-success" href="checkin.php?id='.$r['id'].'">Check-in</a>','Tidak ada kedatangan yang menunggu.','bi-calendar-x');
seksi('Keberangkatan hari ini',$dep,fn($r)=>'<a class="btn btn-sm btn-outline-primary" href="folio.php?id='.$r['id'].'">Tagihan</a> '.btn($r['id'],'checkout','Check-out','warning'),'Tidak ada keberangkatan.','bi-box-arrow-right');
seksi('Sedang menginap',$stay,fn($r)=>'<a class="btn btn-sm btn-outline-primary" href="folio.php?id='.$r['id'].'">Tagihan</a>','Belum ada tamu menginap.','bi-moon-stars');?>
<?php page_bottom();
