<?php require __DIR__.'/../inc.php';need('pengaturan');
$F=['nama_hotel'=>'Nama hotel','alamat'=>'Alamat','telepon'=>'Telepon','email'=>'Email','jam_checkin'=>'Jam check-in (HH:MM)','jam_checkout'=>'Jam check-out (HH:MM)','batas_bayar_menit'=>'Batas waktu pembayaran (menit)','weekend_persen'=>'Kenaikan harga weekend (%), sama untuk semua hari weekend','late_batas'=>'Batas late check-out tarif pertama (HH:MM)','late_persen_1'=>'Biaya late check-out sampai batas (% tarif malam)','late_persen_2'=>'Biaya late check-out lewat batas (% tarif malam)','deposit_nominal'=>'Deposit jaminan standar (Rp, 0 = tanpa deposit)','denda_susulan_hari'=>'Denda susulan setelah check-out (hari, 0 = tidak boleh)'];
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$v=[];foreach($F as $k=>$_)$v[$k]=trim($_POST[$k]??'');$wh=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['weekend_hari']??[])),fn($x)=>$x>=1&&$x<=7)));sort($wh);$jam='/^([01]\d|2[0-3]):[0-5]\d$/';
 if($v['nama_hotel']==='')$err='Nama hotel wajib diisi.';
 elseif($v['email']!==''&&!filter_var($v['email'],FILTER_VALIDATE_EMAIL))$err='Format email tidak valid.';
 elseif(!preg_match($jam,$v['jam_checkin'])||!preg_match($jam,$v['jam_checkout']))$err='Format jam harus HH:MM.';
 elseif((int)$v['batas_bayar_menit']<5||(int)$v['batas_bayar_menit']>1440)$err='Batas waktu pembayaran harus 5-1440 menit.';
 elseif((int)$v['weekend_persen']<0||(int)$v['weekend_persen']>200)$err='Format: kenaikan weekend harus 0-200%.';
 elseif(!preg_match($jam,$v['late_batas']))$err='Format jam late check-out harus HH:MM.';
 elseif((int)$v['late_persen_1']<0||(int)$v['late_persen_1']>200||(int)$v['late_persen_2']<0||(int)$v['late_persen_2']>200)$err='Format: persen late check-out harus 0-200.';
 elseif((int)$v['deposit_nominal']<0||(int)$v['deposit_nominal']>10000000||(int)$v['denda_susulan_hari']<0||(int)$v['denda_susulan_hari']>14)$err='Batas: deposit 0-10.000.000 dan hari susulan 0-14.';
 else $err=null;
 if($err)flash($err);else{$v['weekend_hari']=implode(',',$wh);foreach($v as $k=>$x)$pdo->prepare('INSERT INTO pengaturan(kunci,nilai) VALUES(?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)')->execute([$k,$x]);flash('Pengaturan disimpan.');}
 header('Location: pengaturan.php');exit;}
page_top('Pengaturan Hotel',['sub'=>'Data hotel, jam operasional, dan aturan tarif yang tampil di situs tamu.']);?>
<form method="post" class="card card-body p-4"><?=tok()?>
<div class="row g-3"><?php foreach($F as $k=>$l):?><div class="<?=$k==='alamat'?'col-12':'col-md-6'?>"><label class="form-label" for="s-<?=$k?>"><?=e($l)?></label><input id="s-<?=$k?>" class="form-control" name="<?=$k?>" value="<?=e(setting($k))?>" <?=$k==='nama_hotel'?'required':''?>></div><?php endforeach;?>
<div class="col-12"><label class="form-label">Hari yang dihitung weekend (berdasarkan malam menginap)</label><div class="d-flex flex-wrap gap-3"><?php $sel=array_map('intval',array_filter(explode(',',setting('weekend_hari','5,6,7')),'strlen'));foreach([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'] as $n=>$h):?><div class="form-check"><input class="form-check-input" type="checkbox" name="weekend_hari[]" value="<?=$n?>" id="wh<?=$n?>" <?=in_array($n,$sel,true)?'checked':''?>><label class="form-check-label" for="wh<?=$n?>"><?=$h?></label></div><?php endforeach;?></div></div>
<div class="col-12"><button class="btn btn-primary">Simpan pengaturan</button></div></div></form>
<?php page_bottom();
