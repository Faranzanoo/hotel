<?php require __DIR__.'/inc.php';need('reservasi.sendiri');$u=user();$id=(int)($_REQUEST['id']??0);
$s=$pdo->prepare("SELECT r.*,k.tipe_id,t.nama tipe FROM reservasi r JOIN kamar k ON k.id=r.kamar_id JOIN tipe_kamar t ON t.id=k.tipe_id WHERE r.id=? AND r.user_id=? AND r.status='checkout' AND NOT EXISTS(SELECT 1 FROM ulasan WHERE reservasi_id=r.id)");$s->execute([$id,$u['id']]);$r=$s->fetch();
if(!$r){flash('Tidak ada ulasan yang bisa ditulis untuk pesanan ini (belum selesai atau sudah diulas).');header('Location: '.BASE.'/my.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$rt=(int)($_POST['rating']??0);$km=trim($_POST['komentar']??'');$km=preg_match('/^.{0,500}/su',$km,$m)?$m[0]:'';
 if($rt<1||$rt>5)flash('Pilih rating 1 sampai 5.');
 else{try{$pdo->prepare('INSERT INTO ulasan(reservasi_id,user_id,tipe_id,rating,komentar) VALUES(?,?,?,?,?)')->execute([$id,$u['id'],$r['tipe_id'],$rt,$km]);flash('Terima kasih atas ulasan Anda!');}catch(PDOException $x){flash('Gagal: ulasan sudah pernah dikirim.');}
  header('Location: '.BASE.'/my.php');exit;}}
page_top('Beri Ulasan',['sub'=>'Bagikan pengalaman menginap Anda untuk membantu tamu lain.']);?>
<div class="card card-body p-4 mx-auto" style="max-width:560px"><div class="ref-sum"><div><b><?=e($r['tipe'])?></b><small><?=kode($id)?> &middot; <?=tgl_id($r['checkin'],false)?> &rarr; <?=tgl_id($r['checkout'])?></small></div></div>
<form method="post"><?=tok()?><input type="hidden" name="id" value="<?=$id?>"><label class="form-label d-block">Rating</label>
<div class="star-input mb-3"><?php for($i=5;$i>=1;$i--)echo '<input type="radio" name="rating" id="st'.$i.'" value="'.$i.'"'.($i==5?' required':'').'><label for="st'.$i.'" title="'.$i.' bintang">&#9733;</label>';?></div>
<label class="form-label" for="u-kom">Komentar (opsional)</label><textarea id="u-kom" class="form-control mb-3" name="komentar" rows="4" maxlength="500" placeholder="Ceritakan kebersihan, pelayanan, atau fasilitas yang Anda rasakan"></textarea>
<button class="btn btn-primary">Kirim ulasan</button> <a class="btn btn-link" href="<?=BASE?>/my.php">Batal</a></form></div>
<?php page_bottom();
