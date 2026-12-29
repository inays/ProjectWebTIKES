<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$stats = [
    'students' => 0,
    'checkins' => 0,
    'reports' => 0,
    'articles' => 0,
];
$recentReports = [];
if ($pdo) {
    $stats['students'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND status='active'")->fetchColumn();
    $stats['checkins'] = (int) $pdo->query('SELECT COUNT(*) FROM wellness_checkins')->fetchColumn();
    $stats['reports'] = (int) $pdo->query("SELECT COUNT(*) FROM health_reports WHERE status!='resolved'")->fetchColumn();
    $stats['articles'] = (int) $pdo->query("SELECT COUNT(*) FROM health_articles WHERE status='published'")->fetchColumn();
    $recentReports = $pdo->query(
        'SELECT id, category, location_description, status, report_date
         FROM health_reports ORDER BY created_at DESC LIMIT 6'
    )->fetchAll();
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | CampusWell</title>
  <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
  <div class="dashboard-shell">
    <?php $dashboardRole = 'admin'; $activePage = 'dashboard'; require dirname(__DIR__) . '/includes/dashboard-sidebar.php'; ?>

    <main class="dashboard-main">
      <header class="dashboard-head">
        <div><span class="eyebrow">Administration</span><h1>Wellness Intelligence</h1></div>
        <span class="eyebrow"><?= date('d M Y') ?></span>
      </header>

      <?php if (!$pdo): ?><div class="form-alert"><?= e($databaseError ?? 'Database belum siap.') ?></div><?php endif; ?>

      <section class="metric-grid">
        <article class="metric-card"><span>Mahasiswa aktif</span><strong><?= $stats['students'] ?></strong><small>terdaftar</small></article>
        <article class="metric-card"><span>Total check-in</span><strong><?= $stats['checkins'] ?></strong><small>aggregat</small></article>
        <article class="metric-card"><span>Laporan terbuka</span><strong><?= $stats['reports'] ?></strong><small>perlu tindak lanjut</small></article>
        <article class="metric-card"><span>Artikel terbit</span><strong><?= $stats['articles'] ?></strong><small>konten edukasi</small></article>
      </section>

      <section class="panel-grid">
        <article class="panel">
          <h2>Laporan lingkungan terbaru</h2>
          <?php if (!$recentReports): ?>
            <div class="empty-state">Belum ada laporan lingkungan yang tersimpan.</div>
          <?php else: ?>
            <table class="data-table">
              <thead><tr><th>Kategori</th><th>Lokasi</th><th>Status</th><th>Tanggal</th></tr></thead>
              <tbody>
                <?php foreach ($recentReports as $report): ?>
                  <tr>
                    <td><?= e($report['category']) ?></td>
                    <td><?= e($report['location_description'] ?: '-') ?></td>
                    <td><?= e(str_replace('_', ' ', $report['status'])) ?></td>
                    <td><?= e($report['report_date']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </article>
        <article class="panel">
          <h2>Status agregat</h2>
          <div class="empty-state">Data komunitas akan tampil jika ambang minimum privasi terpenuhi.</div>
        </article>
      </section>
    </main>
  </div>
</body>
</html>
