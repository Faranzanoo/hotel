<?php require __DIR__.'/inc.php';$tk=$_REQUEST['token']??'';
$s=$pdo->prepare('SELECT id,user_id FROM reset_password WHERE token_hash=? AND dipakai=0 AND kedaluwarsa>NOW()');$s->execute([hash('sha256',$tk)]);$r=$s->fetch();
if(!$r){flash('Tautan reset tidak valid atau sudah kedaluwarsa.');header('Location: '.BASE.'/lupa.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$new=$_POST['baru']??'';
 if(strlen($new)<6)flash('Password baru minimal 6 karakter.');
 elseif($new!==($_POST['ulang']??''))flash('Konfirmasi password tidak sama.');
 else{$pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$r['user_id']]);$pdo->prepare('UPDATE reset_password SET dipakai=1 WHERE user_id=?')->execute([$r['user_id']]);flash('Password berhasil diatur ulang. Silakan masuk.');header('Location: '.BASE.'/login.php');exit;}}
page_top('Atur Ulang Password',['auth'=>1,'sub'=>'Buat password baru untuk akun Anda.']);?>
<form method="post"><?=tok()?><input type="hidden" name="token" value="<?=e($tk)?>">
<div class="mb-3"><label class="form-label" for="s-baru">Password baru</label><div class="input-icon"><i class="bi bi-lock"></i><input id="s-baru" class="form-control" type="password" name="baru" placeholder="Minimal 6 karakter" autocomplete="new-password" required autofocus><button class="pw-toggle" type="button" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye"></i></button></div></div>
<div class="mb-2"><label class="form-label" for="s-ulang">Ulangi password baru</label><div class="input-icon"><i class="bi bi-lock-fill"></i><input id="s-ulang" class="form-control" type="password" name="ulang" autocomplete="new-password" required></div></div>
<button class="btn btn-primary">Simpan password</button></form>
<?php page_bottom();
