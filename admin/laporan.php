<?php require __DIR__.'/../inc.php';need('laporan');
$f1=$_GET['dari']??date('Y-01-01');$f2=$_GET['sampai']??date('Y-m-d');
$d1=DateTime::createFromFormat('Y-m-d',$f1)?:new DateTime(date('Y-01-01'));$d2=DateTime::createFromFormat('Y-m-d',$f2)?:new DateTime();
$f1=$d1->format('Y-m-d');$f2=$d2->format('Y-m-d');if($f2<$f1)[$f1,$f2]=[$f2,$f1];
if(isset($_GET['export'])){
 $s=$pdo->prepare('SELECT r.id,r.nama_tamu,t.nama tipe,k.nomor,r.checkin,r.checkout,r.malam,r.jumlah_tamu,r.total,r.status,r.bayar,r.sumber FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.checkin BETWEEN ? AND ? ORDER BY r.checkin,r.id');$s->execute([$f1,$f2]);
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="laporan_reservasi_'.$f1.'_'.$f2.'.csv"');
 $o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");fputcsv($o,['kode','tamu','tipe','kamar','checkin','checkout','malam','jumlah_tamu','total','status','bayar','sumber']);
 foreach($s as $r){$r['id']=kode($r['id']);foreach($r as $k=>$v)if(preg_match('/^[=+\-@\t\r]/',(string)$v))$r[$k]="'".$v;fputcsv($o,array_values($r));}
 fclose($o);exit;}
$s=$pdo->prepare("SELECT COUNT(*) n,COALESCE(SUM(status='batal'),0) batal,COALESCE(SUM(CASE WHEN status IN('checkin','checkout') THEN malam END),0) malam,COALESCE(SUM(CASE WHEN status IN('checkin','checkout') AND bayar='lunas' THEN total END),0) rev FROM reservasi WHERE checkin BETWEEN ? AND ?");$s->execute([$f1,$f2]);$m=$s->fetch();
$hari=$d1->diff($d2)->days+1;$kamar=(int)$pdo->query("SELECT COUNT(*) FROM kamar WHERE status='aktif'")->fetchColumn();$avail=max(1,$kamar*$hari);
$grp=function($sql)use($pdo,$f1,$f2){$x=$pdo->prepare($sql);$x->execute([$f1,$f2]);return $x->fetchAll();};
$agg="COUNT(*) n,COALESCE(SUM(CASE WHEN r.status IN('checkin','checkout') THEN r.malam END),0) malam,COALESCE(SUM(CASE WHEN r.status IN('checkin','checkout') AND r.bayar='lunas' THEN r.total END),0) rev";
$tipe=$grp("SELECT t.nama g,$agg FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.checkin BETWEEN ? AND ? GROUP BY t.id,t.nama ORDER BY rev DESC");
$sumber=$grp("SELECT r.sumber g,$agg FROM reservasi r WHERE r.checkin BETWEEN ? AND ? GROUP BY r.sumber");
$bulan=$grp("SELECT DATE_FORMAT(r.checkin,'%Y-%m') g,$agg FROM reservasi r WHERE r.checkin BETWEEN ? AND ? GROUP BY g ORDER BY g");
$kpi=[['Reservasi',number_format($m['n'],0,',','.')],['Pembatalan',($m['n']?round($m['batal']/$m['n']*100,1):0).'%'],['Okupansi',round($m['malam']/$avail*100,1).'%'],['ADR',rp($m['malam']?$m['rev']/$m['malam']:0)],['RevPAR',rp($m['rev']/$avail)],['Pendapatan (lunas)',rp($m['rev'])]];
$fq=$pdo->prepare('SELECT COALESCE(SUM(qty*harga),0) FROM folio WHERE lunas=1 AND DATE(dibuat) BETWEEN ? AND ?');$fq->execute([$f1,$f2]);$kpi[]=['Layanan & denda (lunas)',rp((int)$fq->fetchColumn())];
$den=$grp("SELECT CASE jenis WHEN 'late' THEN 'late check-out' WHEN 'denda' THEN COALESCE(kategori,'denda') ELSE jenis END g,COUNT(*) n,COALESCE(SUM(qty*harga),0) rev FROM folio WHERE DATE(dibuat) BETWEEN ? AND ? GROUP BY g ORDER BY rev DESC");
$tb=function($rows,$h)use(&$tb){echo '<div class="table-responsive"><table class="table table-sm"><tr><th>'.$h.'</th><th>Reservasi</th><th>Malam terjual</th><th>Pendapatan</th></tr>';foreach($rows as $r)echo '<tr><td>'.e($r['g']).'</td><td>'.$r['n'].'</td><td>'.$r['malam'].'</td><td>'.rp($r['rev']).'</td></tr>';echo '</table></div>';};
page_top('Laporan');?>
<form class="row g-2 mb-3"><div class="col-6 col-md-3"><label class="form-label" for="f-dari">Dari tanggal</label><input id="f-dari" class="form-control" type="date" name="dari" value="<?=$f1?>"></div><div class="col-6 col-md-3"><label class="form-label" for="f-sampai">Sampai tanggal</label><input id="f-sampai" class="form-control" type="date" name="sampai" value="<?=$f2?>"></div>
<div class="col-6 col-md-2"><button class="btn btn-primary w-100">Tampilkan</button></div><div class="col-6 col-md-2"><button class="btn btn-outline-success w-100" name="export" value="csv"><i class="bi bi-download"></i> CSV</button></div></form>
<p class="small text-muted">Periode berdasarkan tanggal check-in (<?=$hari?> hari, <?=$kamar?> kamar aktif). Okupansi, ADR, dan RevPAR dihitung dari malam terjual (status check-in/check-out) dan pendapatan lunas.</p>
<div class="row g-3 mb-4"><?php foreach($kpi as $k):?><div class="col-6 col-md-4 col-xl-3"><div class="card kpi"><div class="l"><?=e($k[0])?></div><div class="v"><?=e($k[1])?></div></div></div><?php endforeach;?></div>
<div class="row g-4"><div class="col-lg-6"><h6 class="sec-h">Per tipe kamar</h6><?php $tb($tipe,'Tipe');?></div><div class="col-lg-6"><h6 class="sec-h">Per sumber</h6><?php $tb($sumber,'Sumber');?></div></div><h6 class="sec-h">Per bulan</h6><?php $tb($bulan,'Bulan');?>
<h6 class="sec-h">Layanan, late check-out &amp; denda</h6><div class="table-responsive"><table class="table table-sm"><tr><th>Jenis</th><th>Jumlah</th><th>Nilai</th></tr><?php foreach($den as $x)echo '<tr><td>'.e($x['g']).'</td><td>'.$x['n'].'</td><td>'.rp($x['rev']).'</td></tr>';?></table></div>
<?php page_bottom();
