<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$message = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!csrf_validate()) {
        $error = 'Sesi formulir tidak valid.';
    } else {
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? '');
        if (!$userId || $userId < 1 || !in_array($status, ['active', 'inactive'], true)) {
            $error = 'Perubahan akun tidak valid.';
        } elseif ($userId === (int) current_user()['id'] && $status !== 'active') {
            $error = 'Admin tidak dapat menonaktifkan sesi akunnya sendiri.';
        } else {
            $statement = $pdo->prepare("UPDATE users SET status=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND role='student'");
            $statement->execute([$status, $userId]);
            if ($statement->rowCount()) {
                log_activity($pdo, 'update_user_status', 'user', $userId);
                $message = 'Status akun mahasiswa diperbarui.';
            } else {
                $error = 'Akun mahasiswa tidak ditemukan atau status tidak berubah.';
            }
        }
    }
}
$users = $pdo ? $pdo->query('SELECT u.id,u.name,u.email,u.role,u.status,un.name AS university FROM users u LEFT JOIN universities un ON un.id=u.university_id ORDER BY u.created_at DESC')->fetchAll() : [];
$dashboardRole = 'admin';
$activePage = 'users';
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pengguna | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body><div class="dashboard-shell">
<?php require dirname(__DIR__) . '/includes/dashboard-sidebar.php'; ?>
<main class="dashboard-main">
  <header class="dashboard-head"><div><span class="eyebrow">Admin Studio</span><h1>Pengguna</h1><p class="form-hint">Kelola akses akun. Data jurnal dan kesehatan personal tidak ditampilkan.</p></div></header>
  <?php if ($message): ?><div class="form-success" role="status"><?= e($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
  <section class="panel"><div class="panel-heading-row"><h2>Daftar akun</h2><span class="status-pill"><?= count($users) ?> akun</span></div>
    <?php if (!$users): ?><div class="empty-state">Belum ada pengguna terdaftar.</div><?php else: ?>
      <div class="table-scroll"><table class="data-table"><thead><tr><th>Nama</th><th>Email</th><th>Universitas</th><th>Role</th><th>Status</th><th>Akses</th></tr></thead><tbody>
      <?php foreach ($users as $user): ?><tr><td><?= e($user['name']) ?></td><td><?= e($user['email']) ?></td><td><?= e($user['university'] ?? 'Belum dipilih') ?></td><td><?= e($user['role']) ?></td><td><span class="status-pill <?= e($user['status'] === 'inactive' ? 'pending' : '') ?>"><?= e($user['status']) ?></span></td><td>
        <?php if ($user['role'] === 'student'): ?><form method="post" class="admin-form-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>"><select name="status" aria-label="Status akun"><option value="active" <?= $user['status']==='active'?'selected':'' ?>>Aktif</option><option value="inactive" <?= $user['status']==='inactive'?'selected':'' ?>>Nonaktif</option></select><button class="button button-small" type="submit">Simpan</button></form><?php else: ?><span class="form-hint">Admin</span><?php endif; ?>
      </td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
</main></div></body></html>
