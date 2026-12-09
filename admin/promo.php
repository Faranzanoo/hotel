<?php require __DIR__.'/../inc.php';need('promo');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';$id=(int)($_POST['id']??0);
 try{
  if($a==='hapus')$pdo->prepare('DELETE FROM promo WHERE id=?')->execute([$id]);
  elseif($a==='toggle')$pdo->prepare('UPDATE promo SET aktif=1-aktif WHERE id=?')->execute([$id]);
  else{$kode=strtoupper(trim($_POST['kode']??''));$jenis=($_POST['jenis']??'')==='nominal'?'nominal':'persen';$nilai=(int)($_POST['nilai']??0);$min=max(1,(int)($_POST['min_malam']??1));$d1=$_POST['dari']??'';$d2=$_POST['sampai']??'';$kuota=max(0,(int)($_POST['kuota']??0));
   if(!preg_match('/^[A-Z0-9]{3,20}$/',$kode)||$nilai<=0||($jenis==='persen'&&$nilai>100)||!DateTime::createFromFormat('Y-m-d',$d1)||!DateTime::createFromFormat('Y-m-d',$d2)||$d2<$d1)throw new InvalidArgumentException('Gagal: data promo tidak valid (kode 3-20 huruf/angka, nilai > 0, persen maks 100, tanggal benar).');
   $d=[$kode,$jenis,$nilai,$min,$d1,$d2,$kuota];
   if($a==='ubah'){$d[]=$id;$pdo->prepare('UPDATE promo SET kode=?,jenis=?,nilai=?,min_malam=?,berlaku_dari=?,berlaku_sampai=?,kuota=? WHERE id=?')->execute($d);}
   else $pdo->prepare('INSERT INTO promo(kode,jenis,nilai,min_malam,berlaku_dari,berlaku_sampai,kuota) VALUES(?,?,?,?,?,?,?)')->execute($d);}
  flash('Berhasil.');
 }catch(InvalidArgumentException $x){flash($x->getMessage());}catch(PDOException $x){flash('Gagal: kode promo sudah ada.');}
 header('Location: promo.php');exit;}
$e=null;if(isset($_GET['edit'])){$s=$pdo->prepare('SELECT * FROM promo WHERE id=?');$s->execute([(int)$_GET['edit']]);$e=$s->fetch();}
$rows=$pdo->query('SELECT * FROM promo ORDER BY aktif DESC,id DESC')->fetchAll();
page_top('Kode Promo');?>
<form method="post" class="row g-2 mb-4"><?=tok()?><input type="hidden" name="a" value="<?=$e?'ubah':'tambah'?>"><input type="hidden" name="id" value="<?=$e['id']??''?>">
<div class="col-6 col-md-2"><label class="form-label" for="f-kode">Kode promo</label><input id="f-kode" class="form-control" name="kode" placeholder="KODE" value="<?=e($e['kode']??'')?>" required></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-jenis">Jenis diskon</label><select id="f-jenis" class="form-select" name="jenis"><?php foreach(['persen','nominal'] as $j):?><option <?=($e['jenis']??'persen')===$j?'selected':''?>><?=$j?></option><?php endforeach;?></select></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-nilai">Nilai</label><input id="f-nilai" class="form-control" type="number" name="nilai" placeholder="Nilai" value="<?=e($e['nilai']??'')?>" required></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-min_malam">Min. malam</label><input id="f-min_malam" class="form-control" type="number" name="min_malam" placeholder="Min. malam" value="<?=e($e['min_malam']??1)?>"></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-dari">Berlaku dari</label><input id="f-dari" class="form-control" type="date" name="dari" value="<?=e($e['berlaku_dari']??date('Y-m-d'))?>" required></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-sampai">Berlaku sampai</label><input id="f-sampai" class="form-control" type="date" name="sampai" value="<?=e($e['berlaku_sampai']??date('Y-m-d',strtotime('+3 month')))?>" required></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-kuota">Kuota (0 = bebas)</label><input id="f-kuota" class="form-control" type="number" name="kuota" placeholder="Kuota (0=bebas)" value="<?=e($e['kuota']??0)?>"></div>
<div class="col-6 col-md-2"><button class="btn btn-primary"><?=$e?'Simpan':'Tambah'?></button><?php if($e):?> <a class="btn btn-link" href="promo.php">Batal</a><?php endif;?></div></form>
<div class="table-responsive"><table class="table table-sm table-hover dt"><tr><th>Kode</th><th>Diskon</th><th>Min. malam</th><th>Berlaku</th><th>Terpakai</th><th>Status</th><th></th></tr>
<?php foreach($rows as $r):?><tr><td><b><?=e($r['kode'])?></b></td><td><?=$r['jenis']==='persen'?$r['nilai'].'%':rp($r['nilai'])?></td><td><?=$r['min_malam']?></td><td class="text-nowrap"><?=e($r['berlaku_dari'])?> s/d <?=e($r['berlaku_sampai'])?></td><td><?=$r['terpakai']?> / <?=$r['kuota']?:'&infin;'?></td>
<td><span class="badge text-bg-<?=$r['aktif']?'success':'secondary'?>"><?=$r['aktif']?'aktif':'nonaktif'?></span></td>
<td class="text-nowrap"><a class="btn btn-sm btn-warning" href="?edit=<?=$r['id']?>">Ubah</a> <?=btn($r['id'],'toggle',$r['aktif']?'Nonaktifkan':'Aktifkan','outline-secondary')?><?=btn($r['id'],'hapus','Hapus','danger','Hapus promo ini?')?></td></tr><?php endforeach;?></table></div>
<?php page_bottom();
