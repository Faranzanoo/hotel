<?php require __DIR__.'/../inc.php';need('tarif');
function tgl($x){$d=DateTime::createFromFormat('Y-m-d',(string)$x);return $d&&$d->format('Y-m-d')===$x;}
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';$id=(int)($_POST['id']??0);
 if($a==='hapus'){$pdo->prepare('DELETE FROM tarif_musim WHERE id=?')->execute([$id]);flash('Tarif musiman dihapus.');}
 else{$n=trim($_POST['nama']??'');$d1=$_POST['dari']??'';$d2=$_POST['sampai']??'';$p=(int)($_POST['persen']??0);
  if($n===''||strlen($n)>80||!tgl($d1)||!tgl($d2)||$d2<$d1||$p<1||$p>300)flash('Gagal: isi nama (maks 80 huruf), tanggal yang benar, dan kenaikan 1-300%.');
  else{if($a==='ubah')$pdo->prepare('UPDATE tarif_musim SET nama=?,dari=?,sampai=?,persen=? WHERE id=?')->execute([$n,$d1,$d2,$p,$id]);else $pdo->prepare('INSERT INTO tarif_musim(nama,dari,sampai,persen) VALUES(?,?,?,?)')->execute([$n,$d1,$d2,$p]);flash('Tersimpan.');}}
 header('Location: tarif.php');exit;}
$e=null;if(isset($_GET['edit'])){$s=$pdo->prepare('SELECT * FROM tarif_musim WHERE id=?');$s->execute([(int)$_GET['edit']]);$e=$s->fetch();}
$rows=$pdo->query('SELECT * FROM tarif_musim ORDER BY dari')->fetchAll();$tipes=$pdo->query('SELECT id,nama,harga FROM tipe_kamar ORDER BY harga')->fetchAll();
$pt=(int)($_GET['pt']??($tipes[0]['id']??0));$pm=tgl($_GET['pm']??'')?$_GET['pm']:date('Y-m-d');$tp=null;foreach($tipes as $x)if($x['id']==$pt)$tp=$x;
$pv=$tp?tarif($pdo,(int)$tp['harga'],$pm,date('Y-m-d',strtotime("$pm +14 day")))['malam']:[];$hr=['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
page_top('Tarif Musiman');?>
<div class="alert alert-light border small">Harga per malam = harga dasar &times; (1 + kenaikan tertinggi yang berlaku). Kenaikan <b>weekend</b> (hari yang dicentang di Pengaturan, default Jumat&ndash;Minggu) saat ini <b><?=(int)setting('weekend_persen',0)?>%</b> (ubah di <a href="pengaturan.php">Pengaturan</a>). Jika sebuah malam terkena weekend dan musim/libur sekaligus, yang dipakai adalah persentase terbesar.</div>
<form method="post" class="row g-2 mb-3"><?=tok()?><input type="hidden" name="a" value="<?=$e?'ubah':'tambah'?>"><input type="hidden" name="id" value="<?=$e['id']??''?>">
<div class="col-12 col-md-4"><label class="form-label" for="f-nama">Nama musim / hari libur</label><input id="f-nama" class="form-control" name="nama" placeholder="Nama musim / hari libur" value="<?=e($e['nama']??'')?>" required></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-dari">Dari tanggal</label><input id="f-dari" class="form-control" type="date" name="dari" value="<?=e($e['dari']??date('Y-m-d'))?>" required></div><div class="col-6 col-md-2"><label class="form-label" for="f-sampai">Sampai tanggal</label><input id="f-sampai" class="form-control" type="date" name="sampai" value="<?=e($e['sampai']??date('Y-m-d'))?>" required></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-persen">Kenaikan (%)</label><input id="f-persen" class="form-control" type="number" name="persen" min="1" max="300" placeholder="Kenaikan %" value="<?=e($e['persen']??'')?>" required></div>
<div class="col-6 col-md-2"><button class="btn btn-primary"><?=$e?'Simpan':'Tambah'?></button><?php if($e):?> <a class="btn btn-link" href="tarif.php">Batal</a><?php endif;?></div></form>
<div class="table-responsive"><table class="table table-sm table-hover dt"><tr><th>Nama</th><th>Malam yang terkena (dari - sampai)</th><th>Kenaikan</th><th></th></tr>
<?php foreach($rows as $r):?><tr><td><?=e($r['nama'])?></td><td class="text-nowrap"><?=e($r['dari'])?> s/d <?=e($r['sampai'])?></td><td>+<?=$r['persen']?>%</td><td class="text-nowrap"><a class="btn btn-sm btn-warning" href="?edit=<?=$r['id']?>">Ubah</a> <?=btn($r['id'],'hapus','Hapus','danger','Hapus tarif ini?')?></td></tr><?php endforeach;?></table></div>
<h6 class="mt-3">Pratinjau harga 14 malam</h6><form class="row g-2 mb-2"><div class="col-6 col-md-3"><select class="form-select form-select-sm" name="pt"><?php foreach($tipes as $x):?><option value="<?=$x['id']?>" <?=$x['id']==$pt?'selected':''?>><?=e($x['nama'])?> (<?=rp($x['harga'])?>)</option><?php endforeach;?></select></div><div class="col-6 col-md-3"><input class="form-control form-control-sm" type="date" name="pm" value="<?=e($pm)?>"></div><div class="col-12 col-md-2"><button class="btn btn-sm btn-outline-primary">Lihat</button></div></form>
<div class="table-responsive"><table class="table table-sm"><tr><th>Malam</th><th>Hari</th><th>Kenaikan</th><th>Keterangan</th><th class="text-end">Harga</th></tr>
<?php foreach($pv as $r):?><tr><td><?=e($r[0])?></td><td><?=$hr[(int)date('N',strtotime($r[0]))-1]?></td><td><?=$r[1]?'+'.$r[1].'%':'-'?></td><td><?=e($r[3])?></td><td class="text-end"><?=rp($r[2])?></td></tr><?php endforeach;?></table></div>
<?php page_bottom();
