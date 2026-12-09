<?php require __DIR__.'/../inc.php';need('reservasi.kelola');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';$id=(int)($_POST['id']??0);
 if($a==='tambah'){
  $in=$_POST['in']??'';$out=$_POST['out']??'';$nm=trim($_POST['nama_tamu']??'');
  if($nm===''||!valid_dates($in,$out))flash('Isi nama tamu dan tanggal yang valid.');
  elseif(book($pdo,(int)$_POST['tipe'],$in,$out,null,$nm))flash('Reservasi walk-in dibuat.');
  else flash('Tidak ada kamar kosong untuk tipe dan tanggal tersebut.');
 }elseif($a==='checkout'){flash(do_checkout($pdo,$id));
 }elseif($a==='batal'){$pdo->prepare("UPDATE reservasi SET status='batal' WHERE id=? AND status='dipesan'")->execute([$id]);flash('Reservasi dibatalkan.');
 }elseif($a==='lunas'){
  $u=$pdo->prepare("UPDATE reservasi SET bayar='lunas',bayar_batas=NULL WHERE id=? AND bayar='belum' AND status<>'batal'");$u->execute([$id]);
  if($u->rowCount())$pdo->prepare("INSERT INTO pembayaran(reservasi_id,metode,kode,jumlah,status,dibayar) SELECT id,'TUNAI',CONCAT('CSH',LPAD(id,8,'0'),'-',UNIX_TIMESTAMP()),total,'berhasil',NOW() FROM reservasi WHERE id=?")->execute([$id]);
  flash('Pembayaran dicatat lunas.');
 }elseif($a==='hapus'){need('reservasi.hapus');$pdo->prepare('DELETE FROM reservasi WHERE id=?')->execute([$id]);flash('Reservasi dihapus.');}
 header('Location: '.$_SERVER['REQUEST_URI']);exit;}
$q=trim($_GET['q']??'');$st=$_GET['st']??'';$sm=$_GET['sm']??'';$f1=$_GET['dari']??'';$f2=$_GET['sampai']??'';
$w=['1=1'];$p=[];
if($q!==''){if(preg_match('/^HN0*(\d+)$/i',$q,$m)){$w[]='r.id=?';$p[]=(int)$m[1];}else{$w[]='r.nama_tamu LIKE ?';$p[]="%$q%";}}
if(in_array($st,['dipesan','checkin','checkout','batal'],true)){$w[]='r.status=?';$p[]=$st;}
if(in_array($sm,['online','walkin'],true)){$w[]='r.sumber=?';$p[]=$sm;}
if($f1!==''){$w[]='r.checkin>=?';$p[]=$f1;}
if($f2!==''){$w[]='r.checkin<=?';$p[]=$f2;}
$c=$pdo->prepare('SELECT COUNT(*) FROM reservasi r WHERE '.implode(' AND ',$w));$c->execute($p);$total=(int)$c->fetchColumn();
$per=25;$pages=max(1,(int)ceil($total/$per));$pg=min($pages,max(1,(int)($_GET['p']??1)));
$s=$pdo->prepare('SELECT r.*,t.nama tipe,k.nomor FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE '.implode(' AND ',$w).' ORDER BY r.id DESC LIMIT '.$per.' OFFSET '.(($pg-1)*$per));$s->execute($p);$rows=$s->fetchAll();
$tipe=$pdo->query('SELECT id,nama FROM tipe_kamar')->fetchAll();
$bc=['dipesan'=>'warning','checkin'=>'success','checkout'=>'secondary','batal'=>'danger'];
$pgl=fn($n)=>'?'.e(http_build_query(array_merge($_GET,['p'=>$n])));
page_top('Kelola Reservasi');?>
<details class="mb-3"><summary class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg"></i>Reservasi walk-in</summary>
<form method="post" class="row g-2"><?=tok()?><input type="hidden" name="a" value="tambah">
<div class="col-md-3"><label class="form-label" for="w-nama">Nama tamu</label><input id="w-nama" class="form-control" name="nama_tamu" placeholder="Nama tamu" required></div>
<div class="col-md-2"><label class="form-label" for="w-tipe">Tipe kamar</label><select id="w-tipe" class="form-select" name="tipe"><?php foreach($tipe as $t):?><option value="<?=$t['id']?>"><?=e($t['nama'])?></option><?php endforeach;?></select></div>
<div class="col-md-2"><label class="form-label" for="w-in">Check-in</label><input id="w-in" class="form-control" type="date" name="in" value="<?=date('Y-m-d')?>" required></div>
<div class="col-md-2"><label class="form-label" for="w-out">Check-out</label><input id="w-out" class="form-control" type="date" name="out" value="<?=date('Y-m-d',strtotime('+1 day'))?>" required></div>
<div class="col-md-3"><button class="btn btn-primary w-100">Simpan walk-in</button></div></form></details>
<form class="row g-2"><div class="col-12 col-md-3"><label class="form-label" for="q-q">Cari</label><div class="input-icon"><i class="bi bi-search"></i><input id="q-q" class="form-control" name="q" value="<?=e($q)?>" placeholder="Kode (HN000123) / nama"></div></div>
<div class="col-6 col-md-2"><label class="form-label" for="q-st">Status</label><select id="q-st" class="form-select" name="st"><option value="">Semua status</option><?php foreach($bc as $k=>$_):?><option value="<?=$k?>" <?=$st===$k?'selected':''?>><?=$k?></option><?php endforeach;?></select></div>
<div class="col-6 col-md-2"><label class="form-label" for="q-sm">Sumber</label><select id="q-sm" class="form-select" name="sm"><option value="">Semua sumber</option><option value="online" <?=$sm==='online'?'selected':''?>>Online</option><option value="walkin" <?=$sm==='walkin'?'selected':''?>>Walk-in</option></select></div>
<div class="col-6 col-md-2"><label class="form-label" for="q-dari">Check-in dari</label><input id="q-dari" class="form-control" type="date" name="dari" value="<?=e($f1)?>"></div>
<div class="col-6 col-md-2"><label class="form-label" for="q-sampai">Check-in sampai</label><input id="q-sampai" class="form-control" type="date" name="sampai" value="<?=e($f2)?>"></div>
<div class="col-12 col-md-1"><button class="btn btn-primary w-100">Cari</button></div></form>
<p class="text-muted small mb-2"><?=number_format($total,0,',','.')?> reservasi &middot; halaman <?=$pg?> dari <?=$pages?></p>
<div class="table-responsive"><table class="table table-sm align-middle"><tr><th>Kode</th><th>Tamu</th><th>Kamar</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Bayar</th><th>Sumber</th><th>Aksi</th></tr>
<?php foreach($rows as $r):?><tr><td><a href="<?=BASE?>/voucher.php?id=<?=$r['id']?>"><?=kode($r['id'])?></a></td>
<td><?=e($r['nama_tamu'])?><small class="text-muted d-block"><?=(int)$r['jumlah_tamu']?> tamu<?=$r['permintaan']?' &middot; '.e($r['permintaan']):''?></small></td>
<td class="text-nowrap"><?=e($r['tipe'])?> (<?=e($r['nomor'])?>)</td><td class="text-nowrap"><?=tgl_id($r['checkin'],false)?> &rarr; <?=tgl_id($r['checkout'])?></td><td class="text-nowrap"><?=rp($r['total'])?></td>
<td><span class="badge text-bg-<?=$bc[$r['status']]?>"><?=e($r['status'])?></span></td><td><span class="badge text-bg-<?=$r['bayar']==='lunas'?'success':'light'?>"><?=e($r['bayar'])?></span></td>
<td><span class="badge text-bg-<?=$r['sumber']==='online'?'info':'dark'?>"><?=e($r['sumber'])?></span></td><td style="min-width:150px">
<?php if($r['status']==='dipesan')echo '<a class="btn btn-sm btn-success" href="checkin.php?id='.$r['id'].'">Check-in</a> '.btn($r['id'],'batal','Batal','outline-danger','Batalkan reservasi?');
if(in_array($r['status'],['dipesan','checkin','checkout'],true))echo '<a class="btn btn-sm btn-outline-primary" href="folio.php?id='.$r['id'].'">Tagihan</a> ';if($r['status']==='checkin')echo btn($r['id'],'checkout','Check-out','warning');
if($r['bayar']==='belum'&&$r['status']!=='batal')echo btn($r['id'],'lunas','Lunas','primary');
if(can('reservasi.hapus'))echo btn($r['id'],'hapus','Hapus','danger','Hapus permanen?');?></td></tr><?php endforeach;?></table></div>
<?php if(!$rows)echo '<div class="empty"><i class="bi bi-search"></i>Tidak ada reservasi yang cocok.</div>';?>
<div class="d-flex gap-2"><?php if($pg>1)echo '<a class="btn btn-outline-secondary btn-sm" href="'.$pgl($pg-1).'">&larr; Sebelumnya</a>';if($pg<$pages)echo '<a class="btn btn-outline-secondary btn-sm" href="'.$pgl($pg+1).'">Berikutnya &rarr;</a>';?></div>
<?php page_bottom();
