<?php

declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$error = null;
$success = null;
$universities = $pdo ? $pdo->query('SELECT id, name FROM universities ORDER BY name')->fetchAll() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } elseif (!$pdo) {
        $error = 'Database belum siap.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $universityId = (int) ($_POST['university_id'] ?? 0);

        if (strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $error = 'Nama minimal 3 karakter, email valid, dan kata sandi minimal 8 karakter.';
        } else {
            try {
                $statement = $pdo->prepare(
                    'INSERT INTO users (university_id, name, email, password_hash, role) VALUES (?, ?, ?, ?, "student")'
                );
                $statement->execute([$universityId ?: null, $name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO student_profiles (user_id) VALUES (?)')->execute([$userId]);
                log_activity($pdo, 'register', 'user', $userId);
                $success = 'Registrasi berhasil. Silakan masuk.';
            } catch (PDOException $exception) {
                $error = str_contains($exception->getMessage(), 'uq_users_email')
                    ? 'Email sudah terdaftar.'
                    : 'Registrasi gagal. Periksa kembali data Anda.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar | CampusWell</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-page">
  <div class="wellness-scene ambient-3d-scene" data-wellness-scene="ambient" aria-hidden="true"><div class="scene-fallback"><span class="fallback-planet"></span><span class="fallback-orbit"></span><span class="fallback-moon"></span></div></div>
  <section class="auth-card auth-card-wide">
    <a class="brand" href="index.php"><span class="brand-mark">CW</span><span>CAMPUS<b>WELL</b></span></a>
    <div class="auth-heading"><span class="eyebrow">Mulai perjalanan sehatmu</span><h1>Buat akun mahasiswa</h1></div>
    <?php if ($error): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="form-success" role="status"><?= e($success) ?> <a href="login.php">Masuk</a></div><?php endif; ?>
    <form method="post" action="register.php" class="auth-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label>Nama lengkap<input type="text" name="name" autocomplete="name" required value="<?= e((string) ($_POST['name'] ?? '')) ?>"></label>
      <label>Email<input type="email" name="email" autocomplete="email" required value="<?= e((string) ($_POST['email'] ?? '')) ?>"></label>
      <label>Universitas
        <select name="university_id">
          <option value="">Pilih universitas</option>
          <?php foreach ($universities as $university): ?>
            <option value="<?= (int) $university['id'] ?>" <?= (isset($_POST['university_id']) && (int) $_POST['university_id'] === (int) $university['id']) ? 'selected' : '' ?>><?= e($university['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Kata sandi<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
      <button class="button" type="submit">Daftar</button>
    </form>
    <p class="auth-switch">Sudah punya akun? <a href="login.php">Masuk</a></p>
  </section>
  <script src="assets/js/app.js" defer></script>
  <script type="module" src="assets/js/wellness-3d.js"></script>
</body>
</html>
