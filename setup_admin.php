<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
$count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$message = '';
if ($count === 0) {
    $stmt = $pdo->prepare("INSERT INTO users(name,username,password,role) VALUES(?,?,?,'admin')");
    $stmt->execute(['Administrator','admin',password_hash('Admin@123', PASSWORD_DEFAULT)]);
    $message = 'Akun administrator berhasil dibuat.';
} else {
    $message = 'Akun pengguna sudah tersedia. Setup tidak membuat akun tambahan.';
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><title>Setup Admin | Screen Manufacturing Management System</title></head><body class="bg-light"><div class="container py-5"><div class="card mx-auto p-4" style="max-width:520px"><h4>Setup Administrator</h4><p><?= htmlspecialchars($message) ?></p><?php if($count===0): ?><p>Username: <b>admin</b><br>Password: <b>Admin@123</b></p><?php endif; ?><a class="btn btn-primary" href="login.php">Ke halaman login</a><small class="text-danger mt-3">Hapus file setup_admin.php setelah selesai.</small></div></div></body></html>
