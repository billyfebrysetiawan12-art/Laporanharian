<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle='Dashboard'; $active='dashboard';
$today=date('Y-m-d');
$production=(int)$pdo->query("SELECT COALESCE(SUM(actual_qty),0) FROM production_reports WHERE report_date='$today'")->fetchColumn();
$target=(int)$pdo->query("SELECT COALESCE(SUM(target_qty),0) FROM production_reports WHERE report_date='$today'")->fetchColumn();
$reject=(int)$pdo->query("SELECT COALESCE(SUM(reject_qty),0) FROM production_reports WHERE report_date='$today'")->fetchColumn();
$frames=$pdo->query("SELECT availability_status,COUNT(*) total FROM screen_frames GROUP BY availability_status")->fetchAll();
$frameCounts=['available'=>0,'in_use'=>0,'maintenance'=>0,'damaged'=>0]; foreach($frames as $r)$frameCounts[$r['availability_status']] = (int)$r['total'];
$lowStock=(int)$pdo->query("SELECT COUNT(*) FROM materials m JOIN screen_material_stock s ON s.material_id=m.id WHERE s.stock_qty<=m.min_stock")->fetchColumn();
$recent=$pdo->query("SELECT report_date,shift,operator_name,actual_qty,reject_qty FROM production_reports ORDER BY id DESC LIMIT 6")->fetchAll();
$week=$pdo->query("SELECT report_date,SUM(actual_qty) qty FROM production_reports WHERE report_date>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY report_date ORDER BY report_date")->fetchAll();
require __DIR__.'/includes/header.php';
?>
<div class="row g-3 mb-4">
<?php foreach([['Produksi hari ini',number_format($production),'bi-boxes','Output aktual'],['Target hari ini',number_format($target),'bi-bullseye','Target produksi'],['Reject hari ini',number_format($reject),'bi-exclamation-triangle','Produk tidak sesuai'],['Bingkai tersedia',number_format($frameCounts['available']),'bi-bounding-box','Siap digunakan'],['Stok material kritis',number_format($lowStock),'bi-archive','Stok ruangan di bawah minimum'] ] as $s): ?>
<div class="col-6 col-xl"><div class="stat-card"><div class="d-flex justify-content-between"><span class="stat-label"><?= e($s[0]) ?></span><span class="stat-icon"><i class="bi <?= e($s[2]) ?>"></i></span></div><div class="stat-value"><?= e($s[1]) ?></div><div class="text-secondary" style="font-size:10px"><?= e($s[3]) ?></div></div></div>
<?php endforeach; ?>
</div>
<div class="row g-3">
<div class="col-lg-8"><div class="panel"><div class="d-flex justify-content-between align-items-start mb-3"><div><h3 class="panel-title">Tren hasil produksi</h3><div class="panel-subtitle">Output aktual 7 hari terakhir</div></div><span class="badge-soft">7 hari</span></div><canvas id="productionChart" height="105"></canvas></div></div>
<div class="col-lg-4"><div class="panel h-100"><h3 class="panel-title">Status bingkai screen</h3><div class="panel-subtitle mb-3">Ringkasan kondisi persediaan</div>
<?php foreach([['Tersedia',$frameCounts['available'],'success'],['Sedang digunakan',$frameCounts['in_use'],'primary'],['Maintenance',$frameCounts['maintenance'],'warning'],['Rusak',$frameCounts['damaged'],'danger']] as $f): ?><div class="d-flex justify-content-between align-items-center py-2 border-bottom"><span class="small"><?= e($f[0]) ?></span><span class="badge text-bg-<?= e($f[2]) ?>"><?= $f[1] ?></span></div><?php endforeach; ?>
<a class="btn btn-outline-primary w-100 mt-3" href="<?= BASE_URL ?>/modules/frames/index.php">Kelola bingkai</a></div></div>
<div class="col-12"><div class="panel"><div class="d-flex justify-content-between mb-3"><div><h3 class="panel-title">Produksi terbaru</h3><div class="panel-subtitle">Enam catatan produksi terakhir</div></div><a class="btn btn-primary" href="<?= BASE_URL ?>/modules/production/create.php"><i class="bi bi-plus-lg"></i> Input produksi</a></div>
<div class="table-responsive"><table class="table"><thead><tr><th>Tanggal</th><th>Shift</th><th>Operator</th><th>Aktual</th><th>Reject</th></tr></thead><tbody><?php if(!$recent): ?><tr><td colspan="5" class="empty-state">Belum ada laporan produksi.</td></tr><?php else: foreach($recent as $r): ?><tr><td><?= e($r['report_date']) ?></td><td><?= e($r['shift']) ?></td><td><?= e($r['operator_name']) ?></td><td><?= number_format($r['actual_qty']) ?></td><td><?= number_format($r['reject_qty']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></div></div>
</div>
<script>
new Chart(document.getElementById('productionChart'),{type:'bar',data:{labels:<?= json_encode(array_column($week,'report_date')) ?>,datasets:[{label:'Output aktual',data:<?= json_encode(array_map('intval',array_column($week,'qty'))) ?>,backgroundColor:'#4d83ed',borderRadius:6}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});
</script>
<?php require __DIR__.'/includes/footer.php'; ?>
