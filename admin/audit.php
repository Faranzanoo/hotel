<?php require __DIR__.'/../inc.php';need('audit');
$q=trim($_GET['q']??'');$f1=$_GET['dari']??'';$f2=$_GET['sampai']??'';$w=['1=1'];$p=[];
if($q!==''){$w[]='(user_nama LIKE ? OR halaman LIKE ? OR aksi LIKE ? OR detail LIKE ?)';array_push($p,"%$q%","%$q%","%$q%","%$q%");}
if($f1!==''){$w[]='waktu>=?';$p[]=$f1.' 00:00:00';}if($f2!==''){$w[]='waktu<=?';$p[]=$f2.' 23:59:59';}
$c=$pdo->prepare('SELECT COUNT(*) FROM audit_log WHERE '.implode(' AND ',$w));$c->execute($p);$total=(int)$c->fetchColumn();
$per=50;$pages=max(1,(int)ceil($total/$per));$pg=min($pages,max(1,(int)($_GET['p']??1)));
$s=$pdo->prepare('SELECT * FROM audit_log WHERE '.implode(' AND ',$w).' ORDER BY id DESC LIMIT '.$per.' OFFSET '.(($pg-1)*$per));$s->execute($p);
$pgl=fn($n)=>'?'.e(http_build_query(array_merge($_GET,['p'=>$n])));
page_top('Audit Log');?>
<form class="row g-2 mb-3"><div class="col-12 col-md-4"><label class="form-label" for="f-q">Cari</label><input id="f-q" class="form-control" name="q" value="<?=e($q)?>" placeholder="Cari pengguna, halaman, aksi, detail"></div>
<div class="col-6 col-md-3"><label class="form-label" for="f-dari">Dari tanggal</label><input id="f-dari" class="form-control" type="date" name="dari" value="<?=e($f1)?>"></div><div class="col-6 col-md-3"><label class="form-label" for="f-sampai">Sampai tanggal</label><input id="f-sampai" class="form-control" type="date" name="sampai" value="<?=e($f2)?>"></div><div class="col-12 col-md-2"><button class="btn btn-primary w-100">Filter</button></div></form>
<p class="text-muted small"><?=number_format($total,0,',','.')?> aktivitas &middot; halaman <?=$pg?> dari <?=$pages?></p>
<div class="table-responsive"><table class="table table-sm"><tr><th>Waktu</th><th>Pengguna</th><th>Halaman</th><th>Aksi</th><th>Detail</th><th>Kode</th><th>IP</th></tr>
<?php foreach($s as $r):?><tr><td class="text-nowrap"><?=e($r['waktu'])?></td><td><?=e($r['user_nama'])?></td><td><?=e($r['halaman'])?></td><td><span class="badge text-bg-secondary"><?=e($r['aksi'])?></span></td><td class="small text-break"><?=e($r['detail'])?></td><td><?=(int)$r['kode']?></td><td><?=e($r['ip'])?></td></tr><?php endforeach;?></table></div>
<div class="d-flex gap-2"><?php if($pg>1)echo '<a class="btn btn-outline-secondary btn-sm" href="'.$pgl($pg-1).'">&larr; Sebelumnya</a>';if($pg<$pages)echo '<a class="btn btn-outline-secondary btn-sm" href="'.$pgl($pg+1).'">Berikutnya &rarr;</a>';?></div>
<?php page_bottom();
