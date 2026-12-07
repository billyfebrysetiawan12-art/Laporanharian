<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$pageTitle='Master Produk'; $active='products'; verify_csrf();
$error=''; $editProduct=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=$_POST['action']??'';
    try {
        if ($action==='save') {
            $id=(int)($_POST['id']??0); $code=trim($_POST['product_code']??'');
            $name=trim($_POST['product_name']??''); $description=trim($_POST['description']??'');
            if ($name==='') throw new RuntimeException('Nama produk wajib diisi.');
            if ($code==='') $code='PRD-'.strtoupper(bin2hex(random_bytes(4)));
            if ($id>0) {
                $q=$pdo->prepare('UPDATE products SET product_code=?,product_name=?,description=? WHERE id=?');
                $q->execute([$code,$name,$description,$id]);
                flash('success','Master produk berhasil diperbarui.');
            } else {
                $q=$pdo->prepare('INSERT INTO products(product_code,product_name,description) VALUES(?,?,?)');
                $q->execute([$code,$name,$description]);
                flash('success','Master produk berhasil ditambahkan.');
            }
            redirect('modules/products/index.php');
        }
        if ($action==='delete') {
            $id=(int)($_POST['id']??0);
            $q=$pdo->prepare('SELECT COUNT(*) FROM production_reports WHERE product_id=?'); $q->execute([$id]);
            if ((int)$q->fetchColumn()>0) throw new RuntimeException('Produk sudah digunakan pada laporan produksi sehingga tidak dapat dihapus.');
            $q=$pdo->prepare('DELETE FROM products WHERE id=?'); $q->execute([$id]);
            flash('success','Master produk berhasil dihapus.'); redirect('modules/products/index.php');
        }
    } catch (Throwable $e) {
        $error=$e instanceof PDOException && $e->getCode()==='23000' ? 'Kode produk sudah digunakan.' : $e->getMessage();
    }
}
if (isset($_GET['edit'])) { $q=$pdo->prepare('SELECT * FROM products WHERE id=?'); $q->execute([(int)$_GET['edit']]); $editProduct=$q->fetch(); }
$items=$pdo->query('SELECT p.*,COUNT(pr.id) report_count FROM products p LEFT JOIN production_reports pr ON pr.product_id=p.id GROUP BY p.id ORDER BY p.product_name')->fetchAll();
require __DIR__.'/../../includes/header.php';
?>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<div class="row g-3">
 <div class="col-lg-4"><div class="panel">
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h3 class="panel-title"><?=$editProduct?'Edit produk':'Tambah produk'?></h3><div class="panel-subtitle">Data produk akan tersedia pada form laporan produksi.</div></div><?php if($editProduct): ?><a class="btn btn-light btn-sm" href="index.php">Batal</a><?php endif; ?></div>
  <form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=(int)($editProduct['id']??0)?>">
   <label class="form-label">Kode produk</label><input name="product_code" class="form-control mb-3" value="<?=e($editProduct['product_code']??'')?>" placeholder="Kosongkan untuk kode otomatis">
   <label class="form-label">Nama produk *</label><input name="product_name" class="form-control mb-3" value="<?=e($editProduct['product_name']??'')?>" required>
   <label class="form-label">Keterangan</label><textarea name="description" class="form-control" rows="3"><?=e($editProduct['description']??'')?></textarea>
   <button class="btn btn-primary mt-3"><i class="bi bi-check2"></i> Simpan produk</button>
  </form>
 </div></div>
 <div class="col-lg-8"><div class="panel"><div class="d-flex justify-content-between align-items-center mb-3"><div><h3 class="panel-title">Daftar master produk</h3><div class="panel-subtitle">Produk yang terdaftar dapat dipilih saat menginput laporan produksi.</div></div><span class="badge-soft"><?=count($items)?> produk</span></div>
  <div class="table-responsive"><table class="table"><thead><tr><th>Kode produk</th><th>Nama produk</th><th>Keterangan</th><th>Laporan</th><th>Aksi</th></tr></thead><tbody>
  <?php if(!$items): ?><tr><td colspan="5" class="empty-state">Belum ada produk. Tambahkan produk melalui formulir.</td></tr><?php else: foreach($items as $p): ?><tr><td><b><?=e($p['product_code'])?></b></td><td><?=e($p['product_name'])?></td><td><?=e($p['description']?:'-')?></td><td><?=number_format((int)$p['report_count'])?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?=(int)$p['id']?>" title="Edit"><i class="bi bi-pencil"></i></a> <form method="post" class="d-inline" onsubmit="return confirm('Hapus produk ini?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button class="btn btn-sm btn-outline-danger" title="Hapus" <?=((int)$p['report_count']>0?'disabled':'')?>><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; endif; ?>
  </tbody></table></div><div class="form-text">Produk yang sudah dipakai pada laporan produksi tidak dapat dihapus agar riwayat tetap aman.</div>
 </div></div>
</div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
