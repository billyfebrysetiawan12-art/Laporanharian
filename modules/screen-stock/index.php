<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$pageTitle='Stok Material Ruangan'; $active='screen-stock'; verify_csrf(); $error='';
if (empty($_SESSION['stock_form_token'])) $_SESSION['stock_form_token']=bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD']==='POST') {
 try {
  $postedToken=$_POST['request_token']??''; if(!hash_equals($_SESSION['stock_form_token']??'', $postedToken)) throw new RuntimeException('Form transaksi sudah pernah diproses atau kedaluwarsa. Muat ulang halaman.');
  $materialId=(int)($_POST['material_id']??0); $qty=(float)($_POST['quantity']??0); $type=$_POST['transaction_type']??'';
  $date=trim($_POST['transaction_date']??''); $purpose=trim($_POST['purpose']??''); $notes=trim($_POST['notes']??'');
  if($materialId<1 || !is_finite($qty) || $qty<=0 || !in_array($type,['in','out'],true)) throw new RuntimeException('Material, jenis transaksi, dan jumlah harus diisi dengan benar.');
  $pdo->beginTransaction();
  $q=$pdo->prepare('SELECT m.item_name,s.stock_qty FROM materials m JOIN screen_material_stock s ON s.material_id=m.id WHERE m.id=? FOR UPDATE');
  $q->execute([$materialId]); $m=$q->fetch(); if(!$m) throw new RuntimeException('Material tidak ditemukan pada master atau stok ruangan.');
  $before=(float)$m['stock_qty']; $after=$type==='in'?$before+$qty:$before-$qty;
  if($after<0) throw new RuntimeException('Stok ruangan tidak mencukupi. Saldo saat ini '.number_format($before,2).'.');
  $pdo->prepare('UPDATE screen_material_stock SET stock_qty=? WHERE material_id=?')->execute([$after,$materialId]);
  if($date!==''){ $parsedDate=DateTime::createFromFormat('Y-m-d\TH:i',$date); if(!$parsedDate) throw new RuntimeException('Format tanggal transaksi tidak valid.'); $dateSql=$parsedDate->format('Y-m-d H:i:s'); } else { $dateSql=date('Y-m-d H:i:s'); }
  $tx=$pdo->prepare('INSERT INTO screen_material_transactions(material_id,transaction_type,quantity,stock_before,stock_after,transaction_date,purpose,notes,user_id,reference_no,request_token) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
  $tx->execute([$materialId,$type,$qty,$before,$after,$dateSql,$purpose,$notes,current_user()['id']??null,trim($_POST['reference_no']??''),$postedToken]);
  $audit=$pdo->prepare('INSERT INTO audit_logs(user_id,action,detail) VALUES(?,?,?)');$audit->execute([current_user()['id']??null,'screen_material_'.$type,'Material #'.$materialId.' qty '.$qty.' saldo '.$before.' -> '.$after]);
  $pdo->commit(); unset($_SESSION['stock_form_token']); flash('success',$type==='in'?'Stok berhasil ditambahkan ke ruangan Screen.':'Stok berhasil dicatat keluar dari ruangan Screen.'); redirect('modules/screen-stock/index.php');
 } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); $error=$e->getMessage(); }
}
$search=trim($_GET['q']??''); $category=trim($_GET['category']??'');
$where=[];$params=[];
if($search!==''){$where[]='(m.item_code LIKE ? OR m.item_name LIKE ?)';$params[]='%'.$search.'%';$params[]='%'.$search.'%';}
if($category!==''){$where[]='m.category=?';$params[]=$category;}
$sql="SELECT m.id,m.item_code,m.item_name,m.category,m.unit,m.min_stock,COALESCE(s.stock_qty,0) room_stock FROM materials m LEFT JOIN screen_material_stock s ON s.material_id=m.id".($where?' WHERE '.implode(' AND ',$where):'')." ORDER BY m.item_name";
$q=$pdo->prepare($sql);$q->execute($params);$items=$q->fetchAll();
$stats=$pdo->query("SELECT COUNT(*) material_types,COALESCE(SUM(s.stock_qty),0) total_qty,SUM(CASE WHEN s.stock_qty<=m.min_stock THEN 1 ELSE 0 END) low_count FROM materials m LEFT JOIN screen_material_stock s ON s.material_id=m.id")->fetch();
$categories=$pdo->query("SELECT DISTINCT category FROM materials WHERE category IS NOT NULL AND category<>'' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$history=$pdo->query("SELECT t.*,m.item_code,m.item_name,m.unit,u.name user_name,a.activity_type FROM screen_material_transactions t JOIN materials m ON m.id=t.material_id LEFT JOIN users u ON u.id=t.user_id LEFT JOIN daily_activities a ON a.id=t.activity_id ORDER BY t.transaction_date DESC,t.id DESC LIMIT 30")->fetchAll();
$selectItems=$pdo->query('SELECT m.id,m.item_code,m.item_name,m.unit,s.stock_qty FROM materials m JOIN screen_material_stock s ON s.material_id=m.id ORDER BY m.item_name')->fetchAll();
require __DIR__.'/../../includes/header.php';
?>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<?php if((int)$stats['low_count']>0):?><div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill me-2"></i><b>Perhatian:</b> <?= (int)$stats['low_count']?> material mencapai atau berada di bawah batas stok minimum.</div><?php endif;?>
<div class="row g-3 mb-3">
 <div class="col-4"><div class="stat-card"><div class="stat-label">Jenis material</div><div class="stat-value"><?=number_format((int)$stats['material_types'])?></div><div class="text-secondary small">Master material aktif</div></div></div>
 <div class="col-4"><div class="stat-card"><div class="stat-label">Total stok ruangan</div><div class="stat-value"><?=number_format((float)$stats['total_qty'],2)?></div><div class="text-secondary small">Akumulasi kuantitas sesuai satuan</div></div></div>
 <div class="col-4"><div class="stat-card"><div class="stat-label">Stok minimum</div><div class="stat-value text-danger"><?=number_format((int)$stats['low_count'])?></div><div class="text-secondary small">Perlu tindak lanjut</div></div></div>
</div>
<div class="row g-3"><div class="col-lg-4"><div class="panel"><h3 class="panel-title mb-1">Transaksi stok ruangan</h3><div class="panel-subtitle mb-3">Masuk dari gudang utama atau keluar selain pemakaian aktivitas.</div>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="request_token" value="<?=e($_SESSION['stock_form_token'])?>"><label class="form-label">Material</label><select name="material_id" class="form-select mb-2" required><option value="">Pilih material</option><?php foreach($selectItems as $m):?><option value="<?=(int)$m['id']?>"><?=e($m['item_code'].' — '.$m['item_name'].' (saldo '.number_format((float)$m['stock_qty'],2).' '.$m['unit'].')')?></option><?php endforeach;?></select>
<label class="form-label">Jenis transaksi</label><select name="transaction_type" class="form-select mb-2" required><option value="in">Material masuk ke ruangan</option><option value="out">Material keluar ruangan</option></select>
<label class="form-label">Jumlah</label><input type="number" name="quantity" class="form-control mb-2" min="0.01" step="0.01" required>
<label class="form-label">Tanggal transaksi</label><input type="datetime-local" name="transaction_date" class="form-control mb-2" value="<?=date('Y-m-d\TH:i')?>">
<label class="form-label">Nomor referensi / dokumen</label><input name="reference_no" class="form-control mb-2" placeholder="No. bon gudang / dokumen">
<label class="form-label">Keperluan</label><input name="purpose" class="form-control mb-2" placeholder="Penerimaan gudang utama / transfer..."><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2"></textarea>
<button class="btn btn-primary mt-3 w-100"><i class="bi bi-arrow-left-right me-1"></i> Proses transaksi</button></form>
<div class="small text-secondary mt-3">Pemakaian untuk pekerjaan dicatat dari menu Aktivitas Harian agar setiap pengeluaran terhubung ke aktivitas terkait.</div></div></div>
<div class="col-lg-8"><div class="panel"><div class="d-flex justify-content-between align-items-start mb-3"><div><h3 class="panel-title">Persediaan ruangan Screen</h3><div class="panel-subtitle">Saldo aktual yang berada di ruangan Screen, bukan stok perusahaan.</div></div><a href="<?=BASE_URL?>/modules/materials/index.php" class="btn btn-outline-primary btn-sm">Kelola master</a></div>
<form method="get" class="row g-2 mb-3"><div class="col-md-6"><input name="q" class="form-control" placeholder="Cari kode atau nama material..." value="<?=e($search)?>"></div><div class="col-md-4"><select name="category" class="form-select"><option value="">Semua kategori</option><?php foreach($categories as $c):?><option value="<?=e($c)?>" <?=$category===$c?'selected':''?>><?=e($c)?></option><?php endforeach;?></select></div><div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div></form>
<div class="table-responsive"><table class="table"><thead><tr><th>Kode / Material</th><th>Kategori</th><th>Stok ruangan</th><th>Minimum</th><th>Status</th><th>Riwayat</th></tr></thead><tbody><?php if(!$items):?><tr><td colspan="6" class="empty-state">Material tidak ditemukan.</td></tr><?php else:foreach($items as $m):$low=(float)$m['room_stock']<=(float)$m['min_stock'];?><tr><td><b><?=e($m['item_code'])?></b><br><?=e($m['item_name'])?></td><td><?=e($m['category']?:'-')?></td><td><b><?=number_format((float)$m['room_stock'],2)?></b> <?=e($m['unit'])?></td><td><?=number_format((float)$m['min_stock'],2)?></td><td><?=$low?'<span class="badge text-bg-danger">Minimum</span>':'<span class="badge text-bg-success">Aman</span>'?></td><td><a class="btn btn-sm btn-outline-secondary" href="?material_id=<?=(int)$m['id']?>#riwayat">Detail</a></td></tr><?php endforeach;endif;?></tbody></table></div></div></div></div>
<div class="panel" id="riwayat"><div class="d-flex justify-content-between mb-3"><div><h3 class="panel-title">Riwayat material masuk & keluar</h3><div class="panel-subtitle">Termasuk pemakaian aktivitas, pengembalian, dan koreksi.</div></div><span class="badge-soft">30 transaksi terakhir</span></div>
<?php if(isset($_GET['material_id'])): $detailQ=$pdo->prepare("SELECT t.*,m.item_name,m.unit,u.name user_name FROM screen_material_transactions t JOIN materials m ON m.id=t.material_id LEFT JOIN users u ON u.id=t.user_id WHERE t.material_id=? ORDER BY t.transaction_date DESC,t.id DESC LIMIT 100");$detailQ->execute([(int)$_GET['material_id']]);$history=$detailQ->fetchAll();?><div class="alert alert-info py-2">Detail transaksi material terpilih. <a href="index.php#riwayat">Tampilkan semua transaksi</a></div><?php endif;?>
<div class="table-responsive"><table class="table"><thead><tr><th>Tanggal</th><th>Material</th><th>Jenis</th><th>Jumlah</th><th>Saldo sesudah</th><th>Aktivitas / Keperluan</th><th>Pengguna</th></tr></thead><tbody><?php if(!$history):?><tr><td colspan="7" class="empty-state">Belum ada riwayat transaksi.</td></tr><?php else:foreach($history as $h):?><tr><td><?=e($h['transaction_date'])?></td><td><?=e($h['item_name'])?></td><td><?=e(['in'=>'Masuk ruangan','out'=>'Keluar ruangan','use'=>'Pemakaian aktivitas','return'=>'Pengembalian stok','adjustment'=>'Penyesuaian'][$h['transaction_type']]??$h['transaction_type'])?></td><td><?=number_format((float)$h['quantity'],2)?> <?=e($h['unit'])?></td><td><?=number_format((float)$h['stock_after'],2)?></td><td><?=e($h['activity_type']?:$h['purpose']?:'-')?></td><td><?=e($h['user_name']??'-')?></td></tr><?php endforeach;endif;?></tbody></table></div></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
