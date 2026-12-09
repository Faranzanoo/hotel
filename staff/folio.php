<?php require __DIR__.'/../inc.php';need('reservasi.kelola');
$id=(int)($_REQUEST['id']??0);$me=user()['nama'];
$q=$pdo->prepare('SELECT r.*,t.id tipe_id,t.nama tipe,t.harga,k.nomor,k.lantai,(r.checkout_at IS NOT NULL AND r.checkout_at>=DATE_SUB(NOW(),INTERVAL '.(int)setting('denda_susulan_hari',2).' DAY)) susulan FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.id=?');$q->execute([$id]);$r=$q->fetch();
if(!$r){flash('Reservasi tidak ditemukan.');header('Location: reservasi.php');exit;}
$open=in_array($r['status'],['dipesan','checkin'],true);$stay=$r['status']==='checkin';$susulan=$r['status']==='checkout'&&$r['susulan'];$act=$open||$susulan;
$hari=$pdo->query('SELECT CURDATE()')->fetchColumn();$from=max($hari,$r['checkin']);
$tipes=$pdo->query('SELECT id,nama,harga FROM tipe_kamar ORDER BY harga')->fetchAll();
$dd=__DIR__.'/../uploads/denda';if(!is_dir($dd))@mkdir($dd,0755,true);
$kd=fn($p)=>$p.str_pad($id,8,'0',STR_PAD_LEFT).'-'.strtoupper(bin2hex(random_bytes(3)));
if($_SERVER['REQUEST_METHOD']==='POST'&&$act){chk();$a=$_POST['a']??'';
 if($a==='item'&&$open){$it=trim($_POST['item']??'');$qty=max(1,min(99,(int)($_POST['qty']??1)));$hg=(int)($_POST['harga']??0);
  if($it===''||$hg<=0)flash('Gagal: isi nama layanan dan harga yang valid.');
  else{$pdo->prepare("INSERT INTO folio(reservasi_id,jenis,item,qty,harga,oleh) VALUES(?,'layanan',?,?,?,?)")->execute([$id,substr($it,0,100),$qty,$hg,$me]);flash('Biaya tambahan dicatat.');}
 }elseif($a==='hapus'){$s=$pdo->prepare('SELECT * FROM folio WHERE id=? AND reservasi_id=? AND lunas=0');$s->execute([(int)($_POST['fid']??0),$id]);$x=$s->fetch();
  if($x&&($x['jenis']==='layanan'||$x['jenis']==='late'||($x['jenis']==='denda'&&can('denda')))){
   $pdo->prepare('DELETE FROM folio WHERE id=?')->execute([$x['id']]);
   if($x['jenis']==='late')$pdo->prepare('UPDATE reservasi SET late_waived=1 WHERE id=?')->execute([$id]);
   if($x['foto']){$p=realpath($dd.'/'.basename($x['foto']));if($p&&strpos($p,realpath($dd))===0&&is_file($p))@unlink($p);}
   flash($x['jenis']==='late'?'Biaya late check-out dibebaskan.':'Item dihapus.');}
 }elseif($a==='lunasi'){$b=folio_belum($pdo,$id);
  if($b>0){$pdo->beginTransaction();$pakai=0;
   if(isset($_POST['deposit'])){$ds=$pdo->prepare("SELECT jumlah-dipotong FROM deposit WHERE reservasi_id=? AND status='ditahan' FOR UPDATE");$ds->execute([$id]);$pakai=min((int)$ds->fetchColumn(),$b);}
   $tunai=$b-$pakai;$pdo->prepare('UPDATE folio SET lunas=1 WHERE reservasi_id=? AND lunas=0')->execute([$id]);
   $ins=$pdo->prepare("INSERT INTO pembayaran(reservasi_id,metode,kode,jumlah,status,dibayar) VALUES(?,?,?,?,'berhasil',NOW())");
   if($pakai>0){$pdo->prepare('UPDATE deposit SET dipotong=dipotong+? WHERE reservasi_id=?')->execute([$pakai,$id]);$ins->execute([$id,'DEPOSIT',$kd('DEP'),$pakai]);}
   if($tunai>0)$ins->execute([$id,'TUNAI',$kd('FLO'),$tunai]);
   $pdo->commit();flash('Tagihan tambahan '.rp($b).' lunas'.($pakai?': '.rp($pakai).' dipotong dari deposit'.($tunai?', '.rp($tunai).' tunai':''):' (tunai)').'.');}
 }elseif($a==='denda'&&can('denda')){$ket=trim($_POST['ket']??'');$nom=(int)($_POST['nominal']??0);
  $js=$pdo->prepare('SELECT * FROM jenis_denda WHERE id=? AND aktif=1');$js->execute([(int)($_POST['jenis']??0)]);$j=$js->fetch();
  if(!$j||$nom<=0||strlen($ket)<5)flash('Gagal: pilih jenis denda, isi nominal, dan keterangan (minimal 5 huruf).');
  else{$fo=null;$ok=true;
   if(isset($_FILES['foto'])&&$_FILES['foto']['error']!==UPLOAD_ERR_NO_FILE){[$fo,$er]=simpan_foto($_FILES['foto'],$dd);if($er){flash('Gagal: foto bukti '.$er.'.');$ok=false;}}
   if($ok){$pdo->prepare("INSERT INTO folio(reservasi_id,jenis,item,qty,harga,kategori,foto,oleh) VALUES(?,'denda',?,1,?,?,?,?)")->execute([$id,substr($j['nama'].' - '.$ket,0,100),$nom,$j['kategori'],$fo,$me]);flash('Denda dicatat: '.$j['nama'].' '.rp($nom).'.');}}
 }elseif($a==='perpanjang'&&$stay){$n=max(1,min(7,(int)($_POST['n']??1)));$nco=(new DateTime($r['checkout']))->modify("+$n day")->format('Y-m-d');
  $c=$pdo->prepare("SELECT COUNT(*) FROM reservasi WHERE kamar_id=? AND id<>? AND status IN('dipesan','checkin') AND checkin<? AND checkout>?");$c->execute([$r['kamar_id'],$id,$nco,$r['checkout']]);
  $bk=$pdo->prepare('SELECT COUNT(*) FROM blokir_kamar WHERE kamar_id=? AND dari<? AND sampai>?');$bk->execute([$r['kamar_id'],$nco,$r['checkout']]);
  if($c->fetchColumn()||$bk->fetchColumn())flash('Gagal: kamar sudah dipesan atau diblokir pada tanggal tersebut. Gunakan pindah kamar.');
  else{$pdo->beginTransaction();$pdo->prepare('UPDATE reservasi SET malam=malam+?,checkout=? WHERE id=?')->execute([$n,$nco,$id]);
   $pdo->prepare("INSERT INTO folio(reservasi_id,jenis,item,qty,harga,malam,oleh) VALUES(?,'perpanjangan',?,1,?,?,?)")->execute([$id,'Perpanjangan '.$n.' malam (kamar '.$r['nomor'].')',tarif($pdo,$r['harga'],$r['checkout'],$nco,$n)['total'],$n,$me]);$pdo->commit();flash('Menginap diperpanjang '.$n.' malam sampai '.$nco.'.');}
 }elseif($a==='pindah'&&$open){$nid=(int)($_POST['kamar']??0);$ok=false;$nh=0;$nn='';
  if($from<$r['checkout'])foreach($tipes as $tp)foreach(free_rooms($pdo,$tp['id'],$from,$r['checkout']) as $fr)if((int)$fr['id']===$nid&&(!$stay||$fr['kebersihan']==='siap')){$ok=true;$nh=(int)$tp['harga'];$nn=$fr['nomor'];}
  if(!$ok)flash('Gagal: kamar tujuan tidak tersedia atau belum siap.');
  else{$mal=(new DateTime($from))->diff(new DateTime($r['checkout']))->days;$pdo->beginTransaction();
   $pdo->prepare('UPDATE reservasi SET kamar_id=? WHERE id=?')->execute([$nid,$id]);
   if($stay)$pdo->prepare("UPDATE kamar SET kebersihan='kotor' WHERE id=?")->execute([$r['kamar_id']]);
   $dif=tarif($pdo,$nh,$from,$r['checkout'],$mal)['total']-tarif($pdo,(int)$r['harga'],$from,$r['checkout'],$mal)['total'];
   if($dif>0)$pdo->prepare("INSERT INTO folio(reservasi_id,jenis,item,qty,harga,oleh) VALUES(?,'pindah',?,1,?,?)")->execute([$id,'Upgrade kamar '.$r['nomor'].' ke '.$nn.' ('.$mal.' malam)',$dif,$me]);
   $pdo->commit();flash('Tamu dipindahkan ke kamar '.$nn.'.');}}
 header('Location: folio.php?id='.$id);exit;}
$f=$pdo->prepare('SELECT * FROM folio WHERE reservasi_id=? ORDER BY id');$f->execute([$id]);$items=$f->fetchAll();
$sf=array_sum(array_map(fn($x)=>$x['qty']*$x['harga'],$items));$belum=folio_belum($pdo,$id);
$p=$pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM pembayaran WHERE reservasi_id=? AND status='berhasil'");$p->execute([$id]);$dibayar=(int)$p->fetchColumn();
$dq=$pdo->prepare('SELECT * FROM deposit WHERE reservasi_id=?');$dq->execute([$id]);$dp=$dq->fetch();$sisaDep=($dp&&$dp['status']==='ditahan')?$dp['jumlah']-$dp['dipotong']:0;
$jd=$pdo->query('SELECT * FROM jenis_denda WHERE aktif=1 ORDER BY kategori,nama')->fetchAll();
page_top('Tagihan '.kode($id));?>
<div class="d-flex flex-wrap gap-2 mb-3"><a class="btn btn-outline-secondary btn-sm" href="reservasi.php?q=<?=kode($id)?>">&larr; Reservasi</a><a class="btn btn-outline-primary btn-sm" href="<?=BASE?>/invoice.php?id=<?=$id?>"><i class="bi bi-receipt"></i> Invoice</a></div>
<?php if($susulan)echo '<div class="alert alert-warning py-2 small">Tamu sudah check-out. Denda susulan masih bisa dicatat sampai '.(int)setting('denda_susulan_hari',2).' hari setelah check-out.</div>';elseif(!$open)echo '<div class="alert alert-secondary py-2 small">Reservasi berstatus '.e($r['status']).': tagihan hanya dapat dilihat.</div>';?>
<div class="row g-4"><div class="col-lg-7"><div class="card card-body"><p class="mb-1"><b><?=e($r['nama_tamu'])?></b> <span class="badge text-bg-secondary"><?=e($r['status'])?></span></p>
<p class="small mb-2"><?=e($r['tipe'])?> &middot; kamar <b><?=e($r['nomor'])?></b> (Lt <?=(int)$r['lantai']?>) &middot; <?=e($r['checkin'])?> &rarr; <?=e($r['checkout'])?> (<?=$r['malam']?> malam)</p>
<div class="table-responsive"><table class="table table-sm mb-2"><tr><th>Item</th><th>Qty</th><th>Harga</th><th>Subtotal</th><th>Status</th><th></th></tr>
<tr><td>Kamar (<?=e($r['tipe'])?>)<?=$r['diskon']?' <small class="text-success">- promo '.e($r['kode_promo']).'</small>':''?></td><td>-</td><td>-</td><td><?=rp($r['total'])?></td><td><span class="badge text-bg-<?=$r['bayar']==='lunas'?'success':'warning'?>"><?=e($r['bayar'])?></span></td><td></td></tr>
<?php foreach($items as $x):?><tr><td><?=e($x['item'])?><?=$x['jenis']==='denda'?' <span class="badge text-bg-danger">denda</span>':($x['jenis']==='late'?' <span class="badge text-bg-warning">late</span>':'')?><?=$x['foto']?' <a class="small" target="_blank" href="'.BASE.'/foto.php?id='.$x['id'].'">bukti</a>':''?></td><td><?=$x['qty']?></td><td><?=rp($x['harga'])?></td><td><?=rp($x['qty']*$x['harga'])?></td><td><span class="badge text-bg-<?=$x['lunas']?'success':'warning'?>"><?=$x['lunas']?'lunas':'belum'?></span></td>
<td><?=$act&&!$x['lunas']&&($x['jenis']==='layanan'||$x['jenis']==='late'||($x['jenis']==='denda'&&can('denda')))?'<form method="post" class="d-inline" onsubmit="return confirm(\'Hapus / bebaskan item ini?\')">'.tok().'<input type="hidden" name="a" value="hapus"><input type="hidden" name="fid" value="'.$x['id'].'"><button class="btn btn-sm btn-outline-danger" title="'.($x['jenis']==='late'?'Bebaskan':'Hapus').'">&times;</button></form>':''?></td></tr><?php endforeach;?></table></div>
<p class="mb-1">Total tagihan: <b><?=rp($r['total']+$sf)?></b> &middot; dibayar: <b><?=rp($dibayar)?></b></p>
<?php if($belum>0):?><div class="alert alert-warning py-2 mb-0"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2">Tagihan tambahan belum dibayar: <b><?=rp($belum)?></b><?php if($act):?><form method="post" class="d-flex gap-2"><?=tok()?><input type="hidden" name="a" value="lunasi"><button class="btn btn-sm btn-success">Terima tunai</button><?php if($sisaDep>0):?><button class="btn btn-sm btn-outline-success" name="deposit" value="1">Potong deposit (<?=rp(min($sisaDep,$belum))?>)</button><?php endif;?></form><?php endif;?></div></div><?php endif;?></div></div>
<?php if($act):?><div class="col-lg-5">
<div class="card card-body mb-3"><h6>Deposit jaminan</h6><?php if($dp):?><p class="mb-0 small">Diterima <?=rp($dp['jumlah'])?> &middot; dipotong <?=rp($dp['dipotong'])?> &middot; <?=$dp['status']==='dikembalikan'?'<b class="text-success">dikembalikan '.rp($dp['dikembalikan']).'</b>':'<b>ditahan, sisa '.rp($sisaDep).'</b>'?></p><?php else:?><p class="mb-0 small text-muted">Tidak ada deposit untuk reservasi ini.</p><?php endif;?></div>
<?php if(can('denda')&&$jd):?><div class="card card-body mb-3"><h6>Catat denda (kerusakan / kekotoran / kehilangan)</h6><form method="post" enctype="multipart/form-data" class="row g-2"><?=tok()?><input type="hidden" name="a" value="denda">
<div class="col-12"><select class="form-select form-select-sm" name="jenis" required onchange="var o=this.selectedOptions[0];this.form.nominal.value=o.dataset.n||''"><option value="">Pilih jenis denda...</option><?php foreach($jd as $x):?><option value="<?=$x['id']?>" data-n="<?=$x['nominal']?>">[<?=e($x['kategori'])?>] <?=e($x['nama'])?> (<?=rp($x['nominal'])?>)</option><?php endforeach;?></select></div>
<div class="col-5"><input class="form-control form-control-sm" type="number" name="nominal" min="1" placeholder="Nominal" required></div><div class="col-7"><input class="form-control form-control-sm" name="ket" placeholder="Keterangan (wajib)" maxlength="60" required></div>
<div class="col-12"><label class="form-label small mb-0">Foto bukti (opsional)</label><input class="form-control form-control-sm" type="file" name="foto" accept="image/jpeg,image/png,image/webp"></div><div class="col-12"><button class="btn btn-sm btn-danger">Catat denda</button></div></form></div><?php endif;?>
<?php if($open):?><div class="card card-body mb-3"><h6>Tambah biaya layanan</h6><form method="post" class="row g-2"><?=tok()?><input type="hidden" name="a" value="item">
<div class="col-12"><select class="form-select form-select-sm" onchange="var v=this.value.split('|');this.form.item.value=v[0];this.form.harga.value=v[1]||''"><option value="">Pilih cepat...</option><option value="Minibar|35000">Minibar (35.000)</option><option value="Laundry|50000">Laundry (50.000)</option><option value="Sarapan tambahan|75000">Sarapan tambahan (75.000)</option><option value="Extra bed|150000">Extra bed (150.000)</option><option value="Parkir|25000">Parkir (25.000)</option></select></div>
<div class="col-6"><input class="form-control form-control-sm" name="item" placeholder="Nama layanan" required></div><div class="col-3"><input class="form-control form-control-sm" type="number" name="qty" value="1" min="1"></div><div class="col-3"><input class="form-control form-control-sm" type="number" name="harga" placeholder="Harga" min="1" required></div>
<div class="col-12"><button class="btn btn-sm btn-primary">Tambah</button></div></form></div>
<?php if($stay):?><div class="card card-body mb-3"><h6>Perpanjang menginap</h6><form method="post" class="d-flex gap-2"><?=tok()?><input type="hidden" name="a" value="perpanjang"><select class="form-select form-select-sm" name="n"><?php for($i=1;$i<=7;$i++)echo '<option value="'.$i.'">+'.$i.' malam ('.rp(tarif($pdo,$r['harga'],$r['checkout'],(new DateTime($r['checkout']))->modify("+$i day")->format('Y-m-d'),$i)['total']).')</option>';?></select><button class="btn btn-sm btn-warning">Perpanjang</button></form></div><?php endif;?>
<div class="card card-body"><h6>Pindah kamar</h6><form method="post" class="d-flex gap-2"><?=tok()?><input type="hidden" name="a" value="pindah"><select class="form-select form-select-sm" name="kamar" required><option value="">Pilih kamar tujuan...</option>
<?php if($from<$r['checkout'])foreach($tipes as $tp){foreach(free_rooms($pdo,$tp['id'],$from,$r['checkout']) as $fr){if($stay&&$fr['kebersihan']!=='siap')continue;echo '<option value="'.$fr['id'].'">'.e($fr['nomor']).' &middot; '.e($tp['nama']).' &middot; Lt '.(int)$fr['lantai'].' &middot; '.rp($tp['harga']).'</option>';}}?></select><button class="btn btn-sm btn-outline-primary">Pindah</button></form>
<p class="small text-muted mt-2 mb-0">Upgrade ke tipe lebih mahal menambah selisih ke tagihan. Kamar lama ditandai kotor.</p></div><?php endif;?></div><?php endif;?></div>
<?php page_bottom();
