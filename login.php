<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
if (!empty($_SESSION['user'])) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT id,name,username,password,role FROM users WHERE username=? AND is_active=1 LIMIT 1");
    $stmt->execute([$username]); $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        unset($user['password']); $_SESSION['user'] = $user;
        redirect('index.php');
    } else $error = 'Username atau password tidak sesuai.';
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | Screen Manufacturing Management System</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet"></head>
<body class="d-flex align-items-center justify-content-center min-vh-100"><div class="card border-0 shadow-sm p-4" style="width:min(420px,92vw);border-radius:18px"><div class="d-flex align-items-center gap-3 mb-4"><div class="brand-icon"><i class="bi bi-grid-1x2-fill"></i></div><div><b>SCREEN MANAGEMENT</b><div class="text-secondary small">Manufacturing workspace</div></div></div><h4 class="fw-bold">Selamat datang</h4><p class="text-secondary small">Masuk untuk mengelola operasional departemen Screen.</p><?php if($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>"><label class="form-label">Username</label><input class="form-control mb-3" name="username" required autofocus><label class="form-label">Password</label><input class="form-control mb-4" type="password" name="password" required><button class="btn btn-primary w-100">Masuk ke sistem</button></form><div class="text-secondary mt-4" style="font-size:10px">Screen Manufacturing Management System · v1.0</div></div></body></html>
