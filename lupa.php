<?php require __DIR__.'/inc.php';$link=null;$sent=false;
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$sent=true;
 $s=$pdo->prepare('SELECT id,role,email FROM users WHERE email=?');$s->execute([trim($_POST['email']??'')]);$u=$s->fetch();$uid=$u['id']??0;
 // Tautan reset ditampilkan di layar (simulasi, tanpa email). Agar akun tidak bisa diambil alih di server publik,
 // simulasi hanya berlaku untuk akun Tamu biasa. Akun demo (@demo.com), resepsionis, dan admin tidak diberi tautan.
 if($uid&&$u['role']==='tamu'&&!preg_match('/@demo\.com$/i',$u['email'])){$tk=bin2hex(random_bytes(24));$pdo->prepare('INSERT INTO reset_password(user_id,token_hash,kedaluwarsa) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))')->execute([$uid,hash('sha256',$tk)]);$link=BASE.'/reset.php?token='.$tk;}}
page_top('Lupa Password',['auth'=>1,'sub'=>'Masukkan email akun Anda, kami kirimkan tautan untuk mengatur ulang password.']);?>
<?php if($sent):?><div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i>Jika email terdaftar, tautan reset telah dikirim.</div>
<?php if($link):?><div class="alert alert-warning small">SIMULASI &mdash; tidak ada email yang dikirim. Pada sistem nyata tautan ini dikirim ke kotak masuk. Klik untuk melanjutkan: <a href="<?=e($link)?>">Atur ulang password</a> (berlaku 30 menit)</div><?php endif;?>
<?php else:?><form method="post"><?=tok()?><div class="mb-3"><label class="form-label" for="p-email">Email akun</label><div class="input-icon"><i class="bi bi-envelope"></i><input id="p-email" class="form-control" type="email" name="email" placeholder="nama@email.com" required autofocus></div></div>
<button class="btn btn-primary">Kirim tautan reset</button></form><?php endif;?>
<p class="auth-alt"><a href="login.php"><i class="bi bi-arrow-left"></i> Kembali ke halaman masuk</a></p>
<?php page_bottom();
