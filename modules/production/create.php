<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$pageTitle='Input Produksi';$active='production'; verify_csrf();
$products=$pdo->query("SELECT id,product_name FROM products ORDER BY product_name")->fetchAll();$machines=$pdo->query("SELECT id,machine_name FROM machines WHERE is_active=1 ORDER BY machine_name")->fetchAll();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
 $stmt=$pdo->prepare("INSERT INTO production_reports(report_date,shift,operator_name,product_id,machine_id,target_qty,actual_qty,reject_qty,notes,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)");
 $stmt->execute([$_POST['report_date'],$_POST['shift'],trim($_POST['operator_name']),$_POST['product_id']?:null,$_POST['machine_id']?:null,max(0,(int)$_POST['target_qty']),max(0,(int)$_POST['actual_qty']),max(0,(int)$_POST['reject_qty']),trim($_POST['notes']),current_user()['id']]);
 flash('success','Laporan produksi berhasil disimpan.');redirect('modules/production/index.php');
 }catch(Throwable $e){$error='Data gagal disimpan. Periksa kembali isian.';}
}
require __DIR__.'/../../includes/header.php'; ?>
<div class="panel"><h3 class="panel-title mb-1">Form laporan hasil produksi</h3><div class="panel-subtitle mb-4">Isi data sesuai hasil aktual pada shift terkait.</div><?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><div class="row g-3">
<div class="col-md-4"><label class="form-label">Tanggal produksi *</label><input type="date" class="form-control" name="report_date" value="<?= date('Y-m-d') ?>" required></div>
<div class="col-md-4"><label class="form-label">Shift *</label><select class="form-select" name="shift" required><option value="">Pilih shift</option><option>Shift 1</option><option>Shift 2</option><option>Shift 3</option><option>Non-shift</option></select></div>
<div class="col-md-4"><label class="form-label">Nama operator *</label><input class="form-control" name="operator_name" required></div>
<div class="col-md-6">
<label class="form-label d-flex justify-content-between align-items-center"><span>Produk</span><a class="small text-decoration-none" href="<?= BASE_URL ?>/modules/products/index.php"><i class="bi bi-plus-circle"></i> Tambah / Kelola Produk</a></label>
<select class="form-select" name="product_id"><option value="">Pilih produk (opsional)</option><?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['product_name']) ?></option><?php endforeach; ?></select>
<?php if (!$products): ?><div class="form-text text-warning"><i class="bi bi-info-circle"></i> Belum ada produk. Tambahkan nama produk melalui Master Produk, lalu kembali ke form ini.</div><?php else: ?><div class="form-text">Daftar pilihan diambil dari Master Produk.</div><?php endif; ?>
</div>
<div class="col-md-6"><label class="form-label">Line</label><select class="form-select" name="machine_id"><option value="">Pilih line (opsional)</option><?php foreach($machines as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['machine_name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Target produksi *</label><input type="number" min="0" class="form-control" name="target_qty" value="0" required></div>
<div class="col-md-4"><label class="form-label">Output aktual *</label><input type="number" min="0" class="form-control" name="actual_qty" value="0" required></div>
<div class="col-md-4"><label class="form-label">Jumlah reject *</label><input type="number" min="0" class="form-control" name="reject_qty" value="0" required></div>
<div class="col-12"><label class="form-label">Catatan / kendala</label><textarea class="form-control" name="notes" rows="3"></textarea></div>
</div><div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Simpan laporan</button><a class="btn btn-light" href="index.php">Batal</a></div></form></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
