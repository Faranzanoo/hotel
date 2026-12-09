<?php require __DIR__.'/../inc.php';need('tipe');
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';
 try{
  if($a==='hapus')$pdo->prepare('DELETE FROM tipe_kamar WHERE id=?')->execute([(int)$_POST['id']]);
  else{$d=[trim($_POST['nama']),(int)$_POST['harga'],max(1,(int)$_POST['kapasitas']),trim($_POST['deskripsi']),trim($_POST['fasilitas']),max(0,(int)$_POST['luas']),trim($_POST['tempat_tidur'])];
   if($d[0]===''||$d[1]<=0)throw new PDOException('x');
   if($a==='ubah'){$d[]=(int)$_POST['id'];$pdo->prepare('UPDATE tipe_kamar SET nama=?,harga=?,kapasitas=?,deskripsi=?,fasilitas=?,luas=?,tempat_tidur=? WHERE id=?')->execute($d);}
   else $pdo->prepare('INSERT INTO tipe_kamar(nama,harga,kapasitas,deskripsi,fasilitas,luas,tempat_tidur) VALUES(?,?,?,?,?,?,?)')->execute($d);}
  flash('Berhasil.');
 }catch(PDOException $x){flash('Gagal: data tidak valid atau masih dipakai kamar.');}
 header('Location: tipe.php');exit;}
$e=null;if(isset($_GET['edit'])){$s=$pdo->prepare('SELECT * FROM tipe_kamar WHERE id=?');$s->execute([(int)$_GET['edit']]);$e=$s->fetch();}
$rows=$pdo->query('SELECT * FROM tipe_kamar ORDER BY id')->fetchAll();
page_top('Kelola Tipe Kamar');?>
<form method="post" class="row g-2 mb-4"><?=tok()?><input type="hidden" name="a" value="<?=$e?'ubah':'tambah'?>"><input type="hidden" name="id" value="<?=$e['id']??''?>">
<div class="col-md-2"><label class="form-label" for="f-nama">Nama tipe</label><input id="f-nama" class="form-control" name="nama" placeholder="Nama" value="<?=e($e['nama']??'')?>" required></div>
<div class="col-md-2"><label class="form-label" for="f-harga">Harga per malam (Rp)</label><input id="f-harga" class="form-control" type="number" name="harga" placeholder="Harga/malam" value="<?=e($e['harga']??'')?>" required></div>
<div class="col-md-2"><label class="form-label" for="f-kapasitas">Kapasitas (tamu)</label><input id="f-kapasitas" class="form-control" type="number" name="kapasitas" placeholder="Kapasitas" value="<?=e($e['kapasitas']??2)?>" required></div>
<div class="col-md-4"><label class="form-label" for="f-deskripsi">Deskripsi</label><input id="f-deskripsi" class="form-control" name="deskripsi" placeholder="Deskripsi" value="<?=e($e['deskripsi']??'')?>"></div>
<div class="col-md-6"><label class="form-label" for="f-fasilitas">Fasilitas (pisahkan dengan koma)</label><input id="f-fasilitas" class="form-control" name="fasilitas" placeholder="Fasilitas, pisahkan dengan koma" value="<?=e($e['fasilitas']??'')?>"></div>
<div class="col-md-2"><label class="form-label" for="f-luas">Luas (m&sup2;)</label><input id="f-luas" class="form-control" type="number" name="luas" placeholder="Luas m&sup2;" value="<?=e($e['luas']??'')?>"></div>
<div class="col-md-2"><label class="form-label" for="f-tempat_tidur">Tempat tidur</label><input id="f-tempat_tidur" class="form-control" name="tempat_tidur" placeholder="Tempat tidur" value="<?=e($e['tempat_tidur']??'')?>"></div>
<div class="col-md-2"><button class="btn btn-primary"><?=$e?'Simpan':'Tambah'?></button><?php if($e):?> <a class="btn btn-link" href="tipe.php">Batal</a><?php endif;?></div></form>
<div class="table-responsive"><table class="table table-sm table-hover dt"><tr><th>#</th><th>Nama</th><th>Harga</th><th>Kapasitas</th><th>Deskripsi</th><th></th></tr>
<?php foreach($rows as $r):?><tr><td><?=$r['id']?></td><td><?=e($r['nama'])?></td><td><?=rp($r['harga'])?></td><td><?=$r['kapasitas']?></td><td><?=e($r['deskripsi'])?></td>
<td><a class="btn btn-sm btn-warning" href="?edit=<?=$r['id']?>">Ubah</a> <?=btn($r['id'],'hapus','Hapus','danger','Hapus tipe kamar ini?')?></td></tr><?php endforeach;?></table></div>
<?php page_bottom();
