<?php require __DIR__.'/inc.php';
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 $s=$pdo->prepare('SELECT * FROM users WHERE email=?');$s->execute([trim($_POST['email']??'')]);$u=$s->fetch();
 if($u&&password_verify($_POST['password']??'',$u['password'])){
  session_regenerate_id(true);$_SESSION['u']=['id'=>$u['id'],'nama'=>$u['nama'],'role'=>$u['role']];
  $go=can('dashboard')?'/admin/dashboard.php':(can('reservasi.kelola')?'/staff/hari-ini.php':(can('housekeeping')?'/staff/housekeeping.php':'/index.php'));
  header('Location: '.BASE.$go);exit;}
 flash('Email atau password salah.');}
page_top('Masuk',['auth'=>1,'sub'=>'Masuk untuk memesan kamar dan melihat pesanan Anda.']);?>
<form method="post"><?=tok()?>
<div class="mb-3"><label class="form-label" for="l-email">Email</label><div class="input-icon"><i class="bi bi-envelope"></i><input id="l-email" class="form-control" type="email" name="email" placeholder="nama@email.com" autocomplete="email" required autofocus></div></div>
<div class="mb-2"><div class="d-flex justify-content-between align-items-baseline"><label class="form-label" for="l-pw">Password</label><a class="small fw-semibold" href="lupa.php">Lupa password?</a></div><div class="input-icon"><i class="bi bi-lock"></i><input id="l-pw" class="form-control" type="password" name="password" autocomplete="current-password" required><button class="pw-toggle" type="button" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye"></i></button></div></div>
<button class="btn btn-primary">Masuk</button></form>
<p class="auth-alt">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
<?php page_bottom();
