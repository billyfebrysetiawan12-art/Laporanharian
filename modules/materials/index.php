<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$pageTitle='Material & Pemakaian'; $active='materials'; verify_csrf();
$error=''; $editMaterial=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=$_POST['action']??'';
    try {
        if ($action==='save') {
            $id=(int)($_POST['id']??0); $code=trim($_POST['item_code']??'');
            $name=trim($_POST['item_name']??''); $unit=trim($_POST['unit']??'');
            $category=trim($_POST['category']??''); $minRaw=$_POST['min_stock']??'0'; $min=is_numeric($minRaw)?(float)$minRaw:-1;
            if ($name==='' || $unit==='' || $min<0) throw new RuntimeException('Nama, satuan, dan stok minimum harus valid.');
            if ($code==='') $code='MAT-'.strtoupper(bin2hex(random_bytes(4)));
            if ($id>0) {
                $q=$pdo->prepare('UPDATE materials SET item_code=?,item_name=?,category=?,unit=?,min_stock=?,location=?,description=? WHERE id=?');
                $q->execute([$code,$name,$category,$unit,$min,trim($_POST['location']??''),trim($_POST['description']??''),$id]);
                flash('success','Master material berhasil diperbarui.');
            } else {
                $pdo->beginTransaction();
                $q=$pdo->prepare('INSERT INTO materials(item_code,item_name,category,unit,stock_qty,min_stock,location,description) VALUES(?,?,?,?,0,?,?,?)');
                $q->execute([$code,$name,$category,$unit,$min,trim($_POST['location']??''),trim($_POST['description']??'')]);
                $materialId=(int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO screen_material_stock(material_id,stock_qty) VALUES(?,0)')->execute([$materialId]);
                $pdo->commit(); flash('success','Master material berhasil ditambahkan. Saldo awal ruangan Screen = 0.');
            }
            redirect('modules/materials/index.php');
        }
        if ($action==='delete') {
            $id=(int)($_POST['id']??0);
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT stock_qty FROM screen_material_stock WHERE material_id=? FOR UPDATE'); $q->execute([$id]); $balance=$q->fetchColumn();
            if ($balance===false || (float)$balance>0) throw new RuntimeException('Material tidak dapat dihapus jika saldo ruangan masih tersedia.');
            $q=$pdo->prepare('SELECT COUNT(*) FROM screen_material_transactions WHERE material_id=?'); $q->execute([$id]);
            if ((int)$q->fetchColumn()>0) throw new RuntimeException('Material memiliki riwayat transaksi dan tidak dapat dihapus.');
            $pdo->prepare('DELETE FROM screen_material_stock WHERE material_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM materials WHERE id=?')->execute([$id]);
            $pdo->commit(); flash('success','Master material berhasil dihapus.'); redirect('modules/materials/index.php');
        }
    } catch (Throwable $e) {
        if($pdo->inTransaction()) $pdo->rollBack();
        $error=$e instanceof PDOException && $e->getCode()==='23000' ? 'Kode material sudah digunakan atau material masih terhubung dengan riwayat.' : $e->getMessage();
    }
}
if (isset($_GET['edit'])) { $q=$pdo->prepare('SELECT * FROM materials WHERE id=?');$q->execute([(int)$_GET['edit']]);$editMaterial=$q->fetch(); }
$items=$pdo->query("SELECT m.*,COALESCE(s.stock_qty,0) room_stock FROM materials m LEFT JOIN screen_material_stock s ON s.material_id=m.id ORDER BY m.item_name")->fetchAll();
$history=$pdo->query("SELECT t.*,m.item_name,m.unit,u.name user_name FROM screen_material_transactions t JOIN materials m ON m.id=t.material_id LEFT JOIN users u ON u.id=t.user_id ORDER BY t.id DESC LIMIT 20")->fetchAll();
require __DIR__.'/../../includes/header.php';
?>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<div class="row g-3">
 <div class="col-lg-5"><div class="panel">
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h3 class="panel-title"><?=$editMaterial?'Edit master material':'Tambah master material'?></h3><div class="panel-subtitle">Master data tidak mengubah saldo ruangan.</div></div><?php if($editMaterial): ?><a class="btn btn-light btn-sm" href="index.php">Batal</a><?php endif; ?></div>
  <form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($editMaterial['id']??0) ?>">
   <label class="form-label">Kode material</label><input name="item_code" class="form-control mb-2" value="<?=e($editMaterial['item_code']??'')?>" placeholder="Kosongkan untuk kode otomatis">
   <label class="form-label">Nama material *</label><input name="item_name" class="form-control mb-2" value="<?=e($editMaterial['item_name']??'')?>" required>
   <div class="row g-2"><div class="col-7"><label class="form-label">Kategori</label><input name="category" class="form-control" value="<?=e($editMaterial['category']??'')?>" placeholder="Kimia, bahan screen..."></div><div class="col-5"><label class="form-label">Satuan *</label><input name="unit" class="form-control" value="<?=e($editMaterial['unit']??'pcs')?>" required></div></div>
   <div class="row g-2 mt-1"><div class="col-6"><label class="form-label">Stok minimum</label><input type="number" step="0.01" min="0" name="min_stock" class="form-control" value="<?=e((string)($editMaterial['min_stock']??'0'))?>"></div><div class="col-6"><label class="form-label">Lokasi rak</label><input name="location" class="form-control" value="<?=e($editMaterial['location']??'')?>"></div></div>
   <label class="form-label mt-2">Keterangan</label><textarea name="description" class="form-control" rows="2"><?=e($editMaterial['description']??'')?></textarea>
   <button class="btn btn-primary mt-3"><i class="bi bi-check2"></i> Simpan material</button>
  </form>
 </div><div class="panel"><h3 class="panel-title">Alur pemakaian material</h3><p class="panel-subtitle mb-2">Pencatatan pemakaian dilakukan langsung pada form Aktivitas Harian. Stok yang dipilih berasal dari persediaan ruangan Screen.</p><a href="<?=BASE_URL?>/modules/activities/index.php" class="btn btn-outline-primary">Buka Aktivitas Harian</a><a href="<?=BASE_URL?>/modules/screen-stock/index.php" class="btn btn-light">Lihat stok ruangan</a></div></div>
 <div class="col-lg-7"><div class="panel"><div class="d-flex justify-content-between mb-3"><div><h3 class="panel-title">Master material</h3><div class="panel-subtitle">Saldo ruangan ditampilkan terpisah dari stok master lama/perusahaan.</div></div><span class="badge-soft"><?=count($items)?> jenis</span></div><div class="table-responsive"><table class="table"><thead><tr><th>Kode / Nama</th><th>Kategori</th><th>Stok ruangan</th><th>Min.</th><th>Aksi</th></tr></thead><tbody>
 <?php if(!$items):?><tr><td colspan="5" class="empty-state">Belum ada master material.</td></tr><?php else:foreach($items as $m):?><tr><td><b><?=e($m['item_code'])?></b><br><?=e($m['item_name'])?></td><td><?=e($m['category']?:'-')?></td><td><?=number_format((float)$m['room_stock'],2)?> <?=e($m['unit'])?></td><td><?=number_format((float)$m['min_stock'],2)?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?=(int)$m['id']?>"><i class="bi bi-pencil"></i></a><form method="post" class="d-inline" onsubmit="return confirm('Hapus master material ini? Material yang memiliki saldo atau riwayat tidak dapat dihapus.')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$m['id']?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach;endif;?></tbody></table></div></div>
 <div class="panel"><h3 class="panel-title mb-3">Riwayat transaksi stok ruangan</h3><div class="table-responsive"><table class="table"><thead><tr><th>Waktu</th><th>Material</th><th>Transaksi</th><th>Jumlah</th><th>Pengguna</th></tr></thead><tbody><?php if(!$history):?><tr><td colspan="5" class="empty-state">Belum ada transaksi stok ruangan.</td></tr><?php else:foreach($history as $h):?><tr><td><?=e($h['transaction_date'])?></td><td><?=e($h['item_name'])?></td><td><?=e(['in'=>'Masuk','out'=>'Keluar','use'=>'Pemakaian aktivitas','return'=>'Pengembalian','adjustment'=>'Penyesuaian'][$h['transaction_type']]??$h['transaction_type'])?></td><td><?=number_format((float)$h['quantity'],2)?> <?=e($h['unit'])?></td><td><?=e($h['user_name']??'-')?></td></tr><?php endforeach;endif;?></tbody></table></div></div>
 </div>
</div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
