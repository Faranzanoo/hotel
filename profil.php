<?php require __DIR__.'/inc.php';if(!user()){header('Location: '.BASE.'/login.php');exit;}$me=user();
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';
 if($a==='nama'){$n=trim($_POST['nama']??'');if($n==='')flash('Nama tidak boleh kosong.');else{$pdo->prepare('UPDATE users SET nama=? WHERE id=?')->execute([$n,$me['id']]);$_SESSION['u']['nama']=$n;flash('Profil diperbarui.');}}
 elseif($a==='password'){$s=$pdo->prepare('SELECT password FROM users WHERE id=?');$s->execute([$me['id']]);$h=$s->fetchColumn();$new=$_POST['baru']??'';
  if(!password_verify($_POST['lama']??'',$h))flash('Password lama salah.');
  elseif(strlen($new)<6)flash('Password baru minimal 6 karakter.');
  elseif($new!==($_POST['ulang']??''))flash('Konfirmasi password tidak sama.');
  else{$pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$me['id']]);session_regenerate_id(true);flash('Password berhasil diubah.');}}
 header('Location: profil.php');exit;}
$s=$pdo->prepare('SELECT nama,email,role,created_at FROM users WHERE id=?');$s->execute([$me['id']]);$u=$s->fetch();
page_top('Profil Saya',['sub'=>'Kelola data akun dan keamanan Anda.']);?>
<div class="row g-4"><div class="col-lg-6"><div class="card card-body p-4"><div class="prof"><span class="avatar"><?=inisial($u['nama'])?></span><div><b class="d-block fs-5"><?=e($u['nama'])?></b><span class="text-muted small"><?=e($u['email'])?></span></div></div>
<div class="d-flex flex-wrap gap-2 mb-3"><span class="badge text-bg-primary"><?=e($u['role'])?></span><span class="badge text-bg-secondary">Sejak <?=tgl_id(substr($u['created_at'],0,10))?></span></div>
<form method="post"><?=tok()?><input type="hidden" name="a" value="nama"><label class="form-label" for="pf-nama">Nama</label><input id="pf-nama" class="form-control mb-3" name="nama" value="<?=e($u['nama'])?>" required><button class="btn btn-primary">Simpan perubahan</button></form></div></div>
<div class="col-lg-6"><div class="card card-body p-4"><h2 class="h5 mb-3">Ubah password</h2><form method="post"><?=tok()?><input type="hidden" name="a" value="password">
<label class="form-label" for="pf-lama">Password lama</label><input id="pf-lama" class="form-control mb-3" type="password" name="lama" autocomplete="current-password" required>
<label class="form-label" for="pf-baru">Password baru</label><input id="pf-baru" class="form-control mb-3" type="password" name="baru" placeholder="Minimal 6 karakter" autocomplete="new-password" required>
<label class="form-label" for="pf-ulang">Ulangi password baru</label><input id="pf-ulang" class="form-control mb-3" type="password" name="ulang" autocomplete="new-password" required><button class="btn btn-primary">Ubah password</button></form></div></div></div>
<?php page_bottom();
