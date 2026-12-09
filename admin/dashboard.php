<?php require __DIR__.'/../inc.php';need('dashboard');
$q=fn($sql)=>$pdo->query($sql)->fetchColumn();
$aktif=(int)$q("SELECT COUNT(*) FROM kamar WHERE status='aktif'");
$terisi=(int)$q("SELECT COUNT(DISTINCT kamar_id) FROM reservasi WHERE status IN('dipesan','checkin') AND checkin<=CURDATE() AND checkout>CURDATE()");
$total=(int)$q("SELECT COUNT(*) FROM reservasi");
$batal=(int)$q("SELECT COUNT(*) FROM reservasi WHERE status='batal'");
$rev=(int)$q("SELECT COALESCE(SUM(total),0) FROM reservasi WHERE bayar='lunas' AND status<>'batal'");
$D=[
 'bulan'=>array_reverse($pdo->query("SELECT DATE_FORMAT(checkin,'%Y-%m') ym,COUNT(*) n,COALESCE(SUM(CASE WHEN bayar='lunas' AND status<>'batal' THEN total END),0) rev FROM reservasi GROUP BY ym ORDER BY ym DESC LIMIT 12")->fetchAll()),
 'status'=>$pdo->query("SELECT status,COUNT(*) n FROM reservasi GROUP BY status")->fetchAll(),
 'tipe'=>$pdo->query("SELECT t.nama,COALESCE(SUM(CASE WHEN r.bayar='lunas' AND r.status<>'batal' THEN r.total END),0) rev FROM tipe_kamar t LEFT JOIN kamar k ON k.tipe_id=t.id LEFT JOIN reservasi r ON r.kamar_id=k.id GROUP BY t.id,t.nama")->fetchAll(),
];
$kpi=[['Okupansi hari ini',($aktif?round($terisi/$aktif*100):0).'%',$terisi.' dari '.$aktif.' kamar terisi'],['Total reservasi',number_format($total,0,',','.'),'seluruh periode'],['Tingkat pembatalan',number_format($total?$batal/$total*100:0,1,',','.').'%',number_format($batal,0,',','.').' reservasi batal'],['Pendapatan (lunas)',rp($rev),'tidak termasuk yang batal']];
page_top('Dashboard');?>
<div class="row g-3 mb-4"><?php foreach($kpi as $i=>$k):?><div class="<?=$i==3?'col-12':'col-6'?> col-xl-3"><div class="card kpi kpi-i"><span class="kpi-ico"><i class="bi <?=['bi-building-check','bi-journal-text','bi-x-octagon','bi-cash-stack'][$i]?>"></i></span><div class="l"><?=e($k[0])?></div><div class="v"><?=e($k[1])?></div><div class="s"><?=e($k[2])?></div></div></div><?php endforeach;?></div>
<div class="row g-4"><div class="col-lg-8"><div class="card card-body h-100"><h6>Reservasi &amp; pendapatan per bulan <span class="text-muted fw-normal">&middot; 12 bulan terakhir</span></h6><div class="chart-box"><canvas id="cBulan"></canvas></div></div></div>
<div class="col-lg-4"><div class="card card-body h-100"><h6>Status reservasi</h6><div class="chart-box"><canvas id="cStatus"></canvas></div></div></div>
<div class="col-12"><div class="card card-body"><h6>Pendapatan per tipe kamar</h6><div class="chart-box"><canvas id="cTipe"></canvas></div></div></div></div>
<script>window.D=<?=json_encode($D,JSON_HEX_TAG|JSON_HEX_AMP)?>;</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?=BASE?>/assets/js/dashboard.js"></script>
<?php page_bottom();
