<?php require __DIR__.'/inc.php';if(!user()){header('Location: '.BASE.'/login.php');exit;}
// bukti denda hanya dilihat staf berwenang atau tamu pemilik reservasi
$s=$pdo->prepare('SELECT f.foto,r.user_id FROM folio f JOIN reservasi r ON r.id=f.reservasi_id WHERE f.id=? AND f.foto IS NOT NULL');$s->execute([(int)($_GET['id']??0)]);$x=$s->fetch();
if(!$x||!(can('reservasi.kelola')||can('denda')||(int)$x['user_id']===(int)user()['id'])){http_response_code(404);exit('Tidak ditemukan');}
$base=realpath(__DIR__.'/uploads/denda');$p=realpath(__DIR__.'/uploads/denda/'.basename($x['foto']));
if(!$base||!$p||strpos($p,$base)!==0||!is_file($p)){http_response_code(404);exit('Tidak ditemukan');}
$i=@getimagesize($p);header('Content-Type: '.($i['mime']??'application/octet-stream'));header('X-Content-Type-Options: nosniff');header('Cache-Control: private, max-age=3600');readfile($p);
