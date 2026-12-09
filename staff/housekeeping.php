<?php require __DIR__.'/../inc.php';need('housekeeping');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$st=$_POST['st']??'';
 if(in_array($st,['siap','kotor','dibersihkan'],true)){$pdo->prepare('UPDATE kamar SET kebersihan=? WHERE id=?')->execute([$st,(int)$_POST['id']]);flash('Status kamar diperbarui: '.$st.'.');}
 header('Location: '.$_SERVER['REQUEST_URI']);exit;}
$f=$_GET['st']??'';$w=in_array($f,['siap','kotor','dibersihkan'],true)?'WHERE k.kebersihan='.$pdo->quote($f):'';
$rows=$pdo->query("SELECT k.*,t.nama tipe,(SELECT nama_tamu FROM reservasi r WHERE r.kamar_id=k.id AND r.status='checkin' LIMIT 1) tamu FROM kamar k JOIN tipe_kamar t ON t.id=k.tipe_id $w ORDER BY FIELD(k.kebersihan,'kotor','dibersihkan','siap'),k.lantai,k.nomor")->fetchAll();
$cnt=$pdo->query('SELECT kebersihan,COUNT(*) FROM kamar GROUP BY kebersihan')->fetchAll(PDO::FETCH_KEY_PAIR);
$bc=['siap'=>'success','kotor'=>'danger','dibersihkan'=>'info'];
function hk($id,$st,$l,$c){return '<form method="post" class="d-inline">'.tok().'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="st" value="'.$st.'"><button class="btn btn-sm btn-'.$c.'">'.$l.'</button></form> ';}
page_top('Housekeeping');?>
<div class="row g-3 mb-4"><?php foreach($bc as $k=>$c):?><div class="col-4"><a class="kpi-link<?=$f===$k?' on':''?>" href="?st=<?=$k?>"><div class="card kpi"><div class="l"><?=ucfirst($k)?></div><div class="v text-<?=$c?>"><?=(int)($cnt[$k]??0)?></div></div></a></div><?php endforeach;?></div>
<?php if($f)echo '<a class="back-link mb-3" href="housekeeping.php"><i class="bi bi-arrow-left"></i>Tampilkan semua kamar</a>';?>
<div class="table-responsive"><table class="table table-sm align-middle"><tr><th>Kamar</th><th>Tipe</th><th>Lantai</th><th>Kebersihan</th><th>Tamu</th><th>Aksi</th></tr>
<?php foreach($rows as $r):?><tr><td><b><?=e($r['nomor'])?></b></td><td><?=e($r['tipe'])?></td><td><?=(int)$r['lantai']?></td><td><span class="badge text-bg-<?=$bc[$r['kebersihan']]?>"><?=e($r['kebersihan'])?></span></td><td class="small"><?=$r['tamu']?e($r['tamu']):'<span class="text-muted">kosong</span>'?></td>
<td><?php if($r['kebersihan']==='kotor')echo hk($r['id'],'dibersihkan','Mulai bersihkan','info');if($r['kebersihan']==='dibersihkan')echo hk($r['id'],'siap','Tandai siap','success');if($r['kebersihan']==='siap')echo hk($r['id'],'kotor','Tandai kotor','outline-secondary');?></td></tr><?php endforeach;?></table></div>
<?php page_bottom();
