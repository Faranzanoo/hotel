<?php require __DIR__.'/../inc.php';need('denda.master');
$KT=['kerusakan','kekotoran','kehilangan','pelanggaran'];
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';$id=(int)($_POST['id']??0);
 if($a==='hapus'){$pdo->prepare('DELETE FROM jenis_denda WHERE id=?')->execute([$id]);flash('Jenis denda dihapus. Denda yang sudah tercatat pada tagihan tidak berubah.');}
 elseif($a==='toggle'){$pdo->prepare('UPDATE jenis_denda SET aktif=1-aktif WHERE id=?')->execute([$id]);flash('Status diperbarui.');}
 else{$n=trim($_POST['nama']??'');$k=in_array($_POST['kategori']??'',$KT,true)?$_POST['kategori']:'';$v=(int)($_POST['nominal']??0);
  if($n===''||strlen($n)>80||$k===''||$v<=0||$v>50000000)flash('Gagal: isi nama (maks 80 huruf), kategori, dan nominal 1 - 50.000.000.');
  else{if($a==='ubah')$pdo->prepare('UPDATE jenis_denda SET nama=?,kategori=?,nominal=? WHERE id=?')->execute([$n,$k,$v,$id]);else $pdo->prepare('INSERT INTO jenis_denda(nama,kategori,nominal) VALUES(?,?,?)')->execute([$n,$k,$v]);flash('Tersimpan.');}}
 header('Location: denda.php');exit;}
$e=null;if(isset($_GET['edit'])){$s=$pdo->prepare('SELECT * FROM jenis_denda WHERE id=?');$s->execute([(int)$_GET['edit']]);$e=$s->fetch();}
$rows=$pdo->query('SELECT * FROM jenis_denda ORDER BY kategori,nama')->fetchAll();
page_top('Jenis Denda');?>
<form method="post" class="row g-2 mb-3"><?=tok()?><input type="hidden" name="a" value="<?=$e?'ubah':'tambah'?>"><input type="hidden" name="id" value="<?=$e['id']??''?>">
<div class="col-12 col-md-5"><label class="form-label" for="f-nama">Nama denda</label><input id="f-nama" class="form-control" name="nama" placeholder="Nama denda (mis. Handuk hilang)" value="<?=e($e['nama']??'')?>" required></div>
<div class="col-6 col-md-3"><label class="form-label" for="f-kategori">Kategori</label><select id="f-kategori" class="form-select" name="kategori"><?php foreach($KT as $k):?><option <?=($e['kategori']??'')===$k?'selected':''?>><?=$k?></option><?php endforeach;?></select></div>
<div class="col-6 col-md-2"><label class="form-label" for="f-nominal">Nominal standar (Rp)</label><input id="f-nominal" class="form-control" type="number" name="nominal" min="1" placeholder="Nominal" value="<?=e($e['nominal']??'')?>" required></div>
<div class="col-12 col-md-2"><button class="btn btn-primary"><?=$e?'Simpan':'Tambah'?></button><?php if($e):?> <a class="btn btn-link" href="denda.php">Batal</a><?php endif;?></div></form>
<div class="table-responsive"><table class="table table-sm table-hover dt"><tr><th>Nama</th><th>Kategori</th><th>Nominal standar</th><th>Status</th><th></th></tr>
<?php foreach($rows as $r):?><tr><td><?=e($r['nama'])?></td><td><span class="badge text-bg-secondary"><?=e($r['kategori'])?></span></td><td><?=rp($r['nominal'])?></td><td><span class="badge text-bg-<?=$r['aktif']?'success':'secondary'?>"><?=$r['aktif']?'aktif':'nonaktif'?></span></td>
<td class="text-nowrap"><a class="btn btn-sm btn-warning" href="?edit=<?=$r['id']?>">Ubah</a> <?=btn($r['id'],'toggle',$r['aktif']?'Nonaktifkan':'Aktifkan','outline-secondary')?><?=btn($r['id'],'hapus','Hapus','danger','Hapus jenis denda ini?')?></td></tr><?php endforeach;?></table></div>
<p class="small text-muted">Resepsionis memilih jenis denda saat mencatat denda di halaman Tagihan dan boleh menyesuaikan nominalnya sesuai kondisi sebenarnya.</p>
<?php page_bottom();
