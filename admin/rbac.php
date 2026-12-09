<?php require __DIR__.'/../inc.php';need('rbac');
$PL=['dashboard'=>'Dashboard admin','laporan'=>'Laporan & export CSV','audit'=>'Audit log','tipe'=>'CRUD tipe kamar','kamar'=>'CRUD kamar','user'=>'CRUD pengguna','pengaturan'=>'Pengaturan hotel','rbac'=>'Kelola role & akses','promo'=>'Kelola kode promo','housekeeping'=>'Housekeeping (kebersihan kamar)','blokir'=>'Blokir kamar (perawatan)','tarif'=>'Kelola tarif musiman','galeri'=>'Kelola galeri foto','denda'=>'Mencatat denda & kelola deposit','denda.master'=>'Kelola jenis denda','reservasi.kelola'=>'Kelola reservasi (front desk)','reservasi.hapus'=>'Hapus reservasi','reservasi.sendiri'=>'Pesan & lihat pesanan sendiri (tamu)'];
$roles=$pdo->query('SELECT r.*,(SELECT COUNT(*) FROM users u WHERE u.role=r.nama) n FROM roles r ORDER BY bawaan DESC,nama')->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$a=$_POST['a']??'';
 if($a==='simpan'){$pdo->beginTransaction();$pdo->exec('DELETE FROM role_permission');
  $ins=$pdo->prepare('INSERT INTO role_permission(role,permission) VALUES(?,?)');
  foreach($roles as $r){$set=array_keys(array_filter($_POST['p'][$r['nama']]??[]));if($r['nama']==='admin')$set=array_merge($set,['rbac','user']); // admin tidak boleh terkunci
   foreach(array_unique($set) as $p)if(isset($PL[$p]))$ins->execute([$r['nama'],$p]);}
  $pdo->commit();flash('Hak akses disimpan.');
 }elseif($a==='tambah'){$n=trim($_POST['nama']??'');
  if(!preg_match('/^[a-z][a-z0-9_]{2,19}$/',$n))flash('Nama role: huruf kecil/angka/underscore, 3-20 karakter.');
  else try{$pdo->prepare('INSERT INTO roles(nama,keterangan) VALUES(?,?)')->execute([$n,trim($_POST['keterangan']??'')]);flash('Role ditambahkan. Atur hak aksesnya di matriks.');}catch(PDOException $x){flash('Gagal: nama role sudah ada.');}
 }elseif($a==='hapus'){$s=$pdo->prepare('DELETE FROM roles WHERE nama=? AND bawaan=0 AND NOT EXISTS(SELECT 1 FROM users WHERE role=?)');$s->execute([$_POST['role']??'',$_POST['role']??'']);
  flash($s->rowCount()?'Role dihapus.':'Gagal: role bawaan atau masih dipakai pengguna.');}
 header('Location: rbac.php');exit;}
page_top('Role & Hak Akses');?>
<form method="post" class="card card-body mb-3"><?=tok()?><input type="hidden" name="a" value="simpan"><div class="table-responsive"><table class="table table-sm align-middle mb-2"><tr><th>Hak akses</th><?php foreach($roles as $r)echo '<th class="text-center">'.e($r['nama']).'</th>';?></tr>
<?php foreach($PL as $p=>$l):?><tr><td><?=e($l)?> <code class="small text-muted"><?=$p?></code></td><?php foreach($roles as $r):$lock=$r['nama']==='admin'&&in_array($p,['rbac','user'],true);?>
<td class="text-center"><input class="form-check-input" type="checkbox" name="p[<?=e($r['nama'])?>][<?=$p?>]" value="1" <?=in_array($p,perms($r['nama']),true)||$lock?'checked':''?> <?=$lock?'disabled title="Dikunci agar admin tidak kehilangan akses"':''?>></td><?php endforeach;?></tr><?php endforeach;?></table></div>
<div><button class="btn btn-primary">Simpan hak akses</button></div></form>
<div class="row"><div class="col-md-6 mb-3"><div class="card card-body"><h6>Tambah role baru</h6><form method="post" class="row g-2"><?=tok()?><input type="hidden" name="a" value="tambah">
<div class="col-5"><input class="form-control" name="nama" placeholder="mis. owner" required></div><div class="col-5"><input class="form-control" name="keterangan" placeholder="Keterangan"></div><div class="col-2"><button class="btn btn-success w-100">+</button></div></form></div></div>
<div class="col-md-6 mb-3"><div class="card card-body"><h6>Daftar role</h6><?php foreach($roles as $r):?><div class="d-flex justify-content-between align-items-center border-bottom py-1"><span><b><?=e($r['nama'])?></b> <small class="text-muted"><?=e($r['keterangan'])?> &middot; <?=$r['n']?> pengguna</small></span>
<?php if(!$r['bawaan']&&!$r['n']):?><form method="post" onsubmit="return confirm('Hapus role?')"><?=tok()?><input type="hidden" name="a" value="hapus"><input type="hidden" name="role" value="<?=e($r['nama'])?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form><?php else:?><span class="badge text-bg-light"><?=$r['bawaan']?'bawaan':'dipakai'?></span><?php endif;?></div><?php endforeach;?></div></div></div>
<?php page_bottom();
