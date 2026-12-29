<?php

declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } elseif (!$pdo) {
        $error = 'Database belum siap.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $statement = $pdo->prepare('SELECT id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();
        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            log_activity($pdo, 'login');
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
        }
        $error = 'Email atau kata sandi tidak sesuai.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk | CampusWell</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-page">
  <div class="wellness-scene ambient-3d-scene" data-wellness-scene="ambient" aria-hidden="true"><div class="scene-fallback"><span class="fallback-planet"></span><span class="fallback-orbit"></span><span class="fallback-moon"></span></div></div>
  <section class="auth-card">
    <a class="brand" href="index.php"><span class="brand-mark">CW</span><span>CAMPUS<b>WELL</b></span></a>
    <div class="auth-heading"><span class="eyebrow">Selamat datang kembali</span><h1>Masuk ke CampusWell</h1></div>
    <?php if ($error): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="login.php" class="auth-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label>Email<input type="email" name="email" autocomplete="email" required value="<?= e((string) ($_POST['email'] ?? '')) ?>"></label>
      <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
      <button class="button" type="submit">Masuk</button>
    </form>
    <p class="auth-switch">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
  </section>
  <script src="assets/js/app.js" defer></script>
  <script type="module" src="assets/js/wellness-3d.js"></script>
</body>
</html>
