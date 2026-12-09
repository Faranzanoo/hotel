<?php require __DIR__.'/inc.php';
if($_SERVER['REQUEST_METHOD']==='POST'){chk();
 $n=trim($_POST['nama']??'');$m=trim($_POST['email']??'');$p=$_POST['password']??'';
 if($n===''||!filter_var($m,FILTER_VALIDATE_EMAIL)||strlen($p)<6)flash('Isi nama, email valid, dan password minimal 6 karakter.');
 else try{
  $pdo->prepare("INSERT INTO users(nama,email,password,role) VALUES(?,?,?,'tamu')")->execute([$n,$m,password_hash($p,PASSWORD_DEFAULT)]);
  flash('Pendaftaran berhasil, silakan masuk.');header('Location: '.BASE.'/login.php');exit;
 }catch(PDOException $x){flash('Email sudah terdaftar.');}}
page_top('Buat Akun',['auth'=>1,'sub'=>'Daftar sebagai tamu untuk memesan kamar dengan mudah.']);?>
<form method="post"><?=tok()?>
<div class="mb-3"><label class="form-label" for="r-nama">Nama lengkap</label><div class="input-icon"><i class="bi bi-person"></i><input id="r-nama" class="form-control" name="nama" placeholder="Nama sesuai identitas" autocomplete="name" required autofocus></div></div>
<div class="mb-3"><label class="form-label" for="r-email">Email</label><div class="input-icon"><i class="bi bi-envelope"></i><input id="r-email" class="form-control" type="email" name="email" placeholder="nama@email.com" autocomplete="email" required></div></div>
<div class="mb-2"><label class="form-label" for="r-pw">Password</label><div class="input-icon"><i class="bi bi-lock"></i><input id="r-pw" class="form-control" type="password" name="password" placeholder="Minimal 6 karakter" autocomplete="new-password" required><button class="pw-toggle" type="button" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye"></i></button></div></div>
<button class="btn btn-primary">Daftar</button></form>
<p class="auth-alt">Sudah punya akun? <a href="login.php">Masuk</a></p>
<?php page_bottom();
