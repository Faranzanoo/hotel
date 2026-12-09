<?php require __DIR__.'/../inc.php';need('reservasi.kelola');
$N=14;$start=$_GET['mulai']??date('Y-m-d');$d0=DateTime::createFromFormat('Y-m-d',$start)?:new DateTime();$start=$d0->format('Y-m-d');
$end=(clone $d0)->modify('+'.$N.' day')->format('Y-m-d');
$days=[];for($i=0;$i<$N;$i++)$days[]=(clone $d0)->modify("+$i day");
$rooms=$pdo->query('SELECT k.id,k.nomor,k.lantai,k.status,k.kebersihan,t.nama tipe FROM kamar k JOIN tipe_kamar t ON t.id=k.tipe_id ORDER BY t.id,k.nomor')->fetchAll();
$s=$pdo->prepare("SELECT id,kamar_id,checkin,checkout,status,nama_tamu FROM reservasi WHERE status IN('dipesan','checkin','checkout') AND checkin<? AND checkout>?");$s->execute([$end,$start]);
$g=[];foreach($s as $r){for($d=max($r['checkin'],$start);$d<min($r['checkout'],$end);$d=date('Y-m-d',strtotime("$d +1 day")))$g[$r['kamar_id']][$d]=$r;}
$bq=$pdo->prepare('SELECT kamar_id,dari,sampai,alasan FROM blokir_kamar WHERE dari<? AND sampai>?');$bq->execute([$end,$start]);$bl=[];
foreach($bq as $b){for($x=max($b['dari'],$start);$x<min($b['sampai'],$end);$x=date('Y-m-d',strtotime("$x +1 day")))$bl[$b['kamar_id']][$x]=$b['alasan'];}
$nav=fn($o)=>'?mulai='.(clone $d0)->modify($o)->format('Y-m-d');
page_top('Room Rack');?>
<div class="d-flex flex-wrap gap-2 align-items-center mb-3"><a class="btn btn-outline-secondary btn-sm" href="<?=$nav('-7 day')?>">&larr; 7 hari</a><a class="btn btn-outline-secondary btn-sm" href="rack.php">Hari ini</a><a class="btn btn-outline-secondary btn-sm" href="<?=$nav('+7 day')?>">7 hari &rarr;</a>
<span class="rack-legend ms-lg-auto"><span class="badge c-dipesan">dipesan</span><span class="badge c-checkin">menginap</span><span class="badge c-checkout">selesai</span><span class="badge c-perawatan">perawatan</span><span class="badge c-blokir">diblokir</span></span></div>
<div class="table-responsive rack"><table class="table table-sm table-bordered mb-0"><tr><th class="text-nowrap">Kamar</th><?php foreach($days as $d):?><th class="<?=$d->format('Y-m-d')===date('Y-m-d')?'table-primary':''?>"><?=$d->format('d')?><br><small><?=$d->format('D')?></small></th><?php endforeach;?></tr>
<?php foreach($rooms as $k):?><tr><td class="text-nowrap small"><b><?=e($k['nomor'])?></b> <?=$k['kebersihan']!=='siap'?'<span class="badge text-bg-'.($k['kebersihan']==='kotor'?'danger':'info').'">'.e($k['kebersihan']).'</span>':''?> <span class="text-muted"><?=e($k['tipe'])?> Lt<?=(int)$k['lantai']?></span></td>
<?php foreach($days as $d):$k2=$d->format('Y-m-d');$c=$g[$k['id']][$k2]??null;
 if($c)echo '<td class="c-'.$c['status'].'"><a class="d-block" href="reservasi.php?q='.kode($c['id']).'" title="'.e($c['nama_tamu']).' ('.kode($c['id']).')">&nbsp;</a></td>';
 elseif(isset($bl[$k['id']][$k2]))echo '<td class="c-blokir" title="Diblokir: '.e($bl[$k['id']][$k2]).'"></td>';
 else echo '<td class="'.($k['status']==='perawatan'?'c-perawatan':'').'"></td>';endforeach;?></tr><?php endforeach;?></table></div>
<p class="small text-muted mt-2">Arahkan kursor ke sel berwarna untuk melihat nama tamu; klik untuk membuka reservasinya.</p>
<?php page_bottom();
