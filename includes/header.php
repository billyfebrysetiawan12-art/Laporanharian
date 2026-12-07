<?php $pageTitle = $pageTitle ?? 'Dashboard'; $user = current_user(); ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="<?= BASE_URL ?>/index.php"><span class="brand-icon"><i class="bi bi-grid-1x2-fill"></i></span><span><b>SCREEN</b><small>MANUFACTURING</small></span></a>
  <div class="nav-label">WORKSPACE</div>
  <a class="nav-link <?= ($active ?? '')==='dashboard'?'active':'' ?>" href="<?= BASE_URL ?>/index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
  <div class="nav-label">OPERASIONAL</div>
  <a class="nav-link <?= ($active ?? '')==='production'?'active':'' ?>" href="<?= BASE_URL ?>/modules/production/index.php"><i class="bi bi-clipboard-data"></i> Laporan Produksi</a>
  <a class="nav-link <?= ($active ?? '')==='products'?'active':'' ?>" href="<?= BASE_URL ?>/modules/products/index.php"><i class="bi bi-tags"></i> Master Produk</a>
  <div class="nav-label">MANAJEMEN SCREEN</div>
  <a class="nav-link <?= ($active ?? '')==='activities'?'active':'' ?>" href="<?= BASE_URL ?>/modules/activities/index.php"><i class="bi bi-activity"></i> Aktivitas Harian</a>
  <a class="nav-link <?= ($active ?? '')==='materials'?'active':'' ?>" href="<?= BASE_URL ?>/modules/materials/index.php"><i class="bi bi-box-seam"></i> Material & Pemakaian</a>
  <a class="nav-link <?= ($active ?? '')==='screen-stock'?'active':'' ?>" href="<?= BASE_URL ?>/modules/screen-stock/index.php"><i class="bi bi-boxes"></i> Stok Material Ruangan</a>
  <a class="nav-link <?= ($active ?? '')==='frames'?'active':'' ?>" href="<?= BASE_URL ?>/modules/frames/index.php"><i class="bi bi-bounding-box"></i> Stok Bingkai</a>
  <div class="nav-label">SISTEM</div>
  <a class="nav-link" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Keluar</a>
  <div class="sidebar-footer"><span class="status-dot"></span> Sistem siap digunakan</div>
</aside>
<main class="main-content">
<header class="topbar">
  <div><div class="eyebrow">SCREEN MANAGEMENT SYSTEM</div><h1><?= e($pageTitle) ?></h1></div>
  <div class="user-chip"><span class="avatar"><?= e(strtoupper(substr($user['name'] ?? 'A',0,1))) ?></span><span><b><?= e($user['name'] ?? 'Administrator') ?></b><small><?= e(ucfirst($user['role'] ?? 'admin')) ?></small></span></div>
</header>
<?php if (!empty($_SESSION['flash'])): $f=$_SESSION['flash']; unset($_SESSION['flash']); ?>
<div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show"><?= e($f['message']) ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
