<?php require __DIR__.'/../inc.php';need('kamar');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';
 try{
  if($a==='hapus')$pdo->prepare('DELETE FROM kamar WHERE id=?')->execute([(int)$_POST['id']]);
  else{$d=[trim($_POST['nomor']),(int)$_POST['tipe_id'],($_POST['status']??'')==='perawatan'?'perawatan':'aktif',max(1,(int)$_POST['lantai'])];
   if($d[0]==='')throw new PDOException('x');
   if($a==='ubah'){$d[]=(int)$_POST['id'];$pdo->prepare('UPDATE kamar SET nomor=?,tipe_id=?,status=?,lantai=? WHERE id=?')->execute($d);}
   else $pdo->prepare('INSERT INTO kamar(nomor,tipe_id,status,lantai) VALUES(?,?,?,?)')->execute($d);}
  flash('Berhasil.');
 }catch(PDOException $x){flash('Gagal: nomor duplikat, tipe tidak valid, atau kamar masih punya reservasi.');}
 header('Location: kamar.php');exit;}
$e=null;if(isset($_GET['edit'])){$s=$pdo->prepare('SELECT * FROM kamar WHERE id=?');$s->execute([(int)$_GET['edit']]);$e=$s->fetch();}
$tipe=$pdo->query('SELECT id,nama FROM tipe_kamar')->fetchAll();
$rows=$pdo->query('SELECT k.*,t.nama tipe FROM kamar k JOIN tipe_kamar t ON t.id=k.tipe_id ORDER BY k.nomor')->fetchAll();
page_top('Kelola Kamar');?>
<form method="post" class="row g-2 mb-4"><?=tok()?><input type="hidden" name="a" value="<?=$e?'ubah':'tambah'?>"><input type="hidden" name="id" value="<?=$e['id']??''?>">
<div class="col-md-3"><label class="form-label" for="f-nomor">Nomor kamar</label><input id="f-nomor" class="form-control" name="nomor" placeholder="Nomor kamar" value="<?=e($e['nomor']??'')?>" required></div>
<div class="col-md-3"><label class="form-label" for="f-tipe_id">Tipe kamar</label><select id="f-tipe_id" class="form-select" name="tipe_id"><?php foreach($tipe as $t):?><option value="<?=$t['id']?>" <?=($e['tipe_id']??0)==$t['id']?'selected':''?>><?=e($t['nama'])?></option><?php endforeach;?></select></div>
<div class="col-md-3"><label class="form-label" for="f-status">Status</label><select id="f-status" class="form-select" name="status"><?php foreach(['aktif','perawatan'] as $st):?><option <?=($e['status']??'aktif')===$st?'selected':''?>><?=$st?></option><?php endforeach;?></select></div>
<div class="col-md-3"><label class="form-label" for="f-lantai">Lantai</label><input id="f-lantai" class="form-control" type="number" min="1" name="lantai" placeholder="Lantai" value="<?=e($e['lantai']??1)?>" required></div><div class="col-md-3"><button class="btn btn-primary"><?=$e?'Simpan':'Tambah'?></button><?php if($e):?> <a class="btn btn-link" href="kamar.php">Batal</a><?php endif;?></div></form>
<div class="table-responsive"><table class="table table-sm table-hover dt"><tr><th>Nomor</th><th>Tipe</th><th>Lantai</th><th>Status</th><th></th></tr>
<?php foreach($rows as $r):?><tr><td><?=e($r['nomor'])?></td><td><?=e($r['tipe'])?></td><td><?=(int)$r['lantai']?></td><td><?=e($r['status'])?></td>
<td><a class="btn btn-sm btn-warning" href="?edit=<?=$r['id']?>">Ubah</a> <?=btn($r['id'],'hapus','Hapus','danger','Hapus kamar ini?')?></td></tr><?php endforeach;?></table></div>
<?php page_bottom();
