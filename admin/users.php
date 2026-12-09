<?php require __DIR__.'/../inc.php';need('user');$me=user();
define('ROLES',$pdo->query('SELECT nama FROM roles ORDER BY bawaan DESC,nama')->fetchAll(PDO::FETCH_COLUMN));
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';$id=(int)($_POST['id']??0);$self=$id===(int)$me['id'];
 try{
  if($a==='hapus'){
   if($self)flash('Tidak bisa menghapus akun sendiri.');
   else{$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);flash('Pengguna dihapus.');}
  }else{
   $nama=trim($_POST['nama']??'');$email=trim($_POST['email']??'');$pw=$_POST['password']??'';
   $role=in_array($_POST['role']??'',ROLES,true)?$_POST['role']:'tamu';
   if($nama===''||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Nama atau email tidak valid.');
   if($a==='ubah'){
    if($self)$role=$me['role']; // tidak boleh mengubah role diri sendiri
    if($pw!==''&&strlen($pw)<6)throw new InvalidArgumentException('Password minimal 6 karakter.');
    if($pw!=='')$pdo->prepare('UPDATE users SET nama=?,email=?,role=?,password=? WHERE id=?')->execute([$nama,$email,$role,password_hash($pw,PASSWORD_DEFAULT),$id]);
    else $pdo->prepare('UPDATE users SET nama=?,email=?,role=? WHERE id=?')->execute([$nama,$email,$role,$id]);
    if($self)$_SESSION['u']['nama']=$nama;
   }else{
    if(strlen($pw)<6)throw new InvalidArgumentException('Password minimal 6 karakter.');
    $pdo->prepare('INSERT INTO users(nama,email,password,role) VALUES(?,?,?,?)')->execute([$nama,$email,password_hash($pw,PASSWORD_DEFAULT),$role]);
   }
   flash('Tersimpan.');
  }
 }catch(InvalidArgumentException $x){flash($x->getMessage());}
 catch(PDOException $x){flash('Gagal: email sudah terdaftar.');}
 header('Location: users.php');exit;}
$e=null;if(isset($_GET['edit'])){$s=$pdo->prepare('SELECT * FROM users WHERE id=?');$s->execute([(int)$_GET['edit']]);$e=$s->fetch();}
$rows=$pdo->query('SELECT id,nama,email,role,created_at FROM users ORDER BY id')->fetchAll();
page_top('Kelola Pengguna');?>
<form method="post" class="row g-2 mb-4"><?=tok()?><input type="hidden" name="a" value="<?=$e?'ubah':'tambah'?>"><input type="hidden" name="id" value="<?=$e['id']??''?>">
<div class="col-md-3"><label class="form-label" for="f-nama">Nama</label><input id="f-nama" class="form-control" name="nama" placeholder="Nama" value="<?=e($e['nama']??'')?>" required></div>
<div class="col-md-3"><label class="form-label" for="f-email">Email</label><input id="f-email" class="form-control" type="email" name="email" placeholder="Email" value="<?=e($e['email']??'')?>" required></div>
<div class="col-md-2"><label class="form-label" for="f-password">Password</label><input id="f-password" class="form-control" type="password" name="password" placeholder="<?=$e?'Password baru (opsional)':'Password'?>" <?=$e?'':'required'?>></div>
<div class="col-md-2"><label class="form-label" for="f-role">Role</label><select id="f-role" class="form-select" name="role"><?php foreach(ROLES as $r):?><option <?=($e['role']??'tamu')===$r?'selected':''?>><?=$r?></option><?php endforeach;?></select></div>
<div class="col-md-2"><button class="btn btn-primary"><?=$e?'Simpan':'Tambah'?></button><?php if($e):?> <a class="btn btn-link" href="users.php">Batal</a><?php endif;?></div></form>
<div class="table-responsive"><table class="table table-sm table-hover dt"><tr><th>#</th><th>Nama</th><th>Email</th><th>Role</th><th>Terdaftar</th><th></th></tr>
<?php foreach($rows as $r):?><tr><td><?=$r['id']?></td><td><?=e($r['nama'])?></td><td><?=e($r['email'])?></td><td><span class="badge text-bg-<?=(['admin'=>'danger','resepsionis'=>'primary','tamu'=>'secondary'][$r['role']]??'dark')?>"><?=e($r['role'])?></span></td><td><?=e($r['created_at'])?></td>
<td><a class="btn btn-sm btn-warning" href="?edit=<?=$r['id']?>">Ubah</a> <?php if((int)$r['id']!==(int)$me['id'])echo btn($r['id'],'hapus','Hapus','danger','Hapus pengguna ini?');?></td></tr><?php endforeach;?></table></div>
<?php page_bottom();
