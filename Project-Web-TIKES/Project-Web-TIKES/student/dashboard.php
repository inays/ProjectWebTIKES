<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('student');

$message = null;
$error = null;
$userId = (int) current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!csrf_validate()) {
        $error = 'Sesi formulir tidak valid.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_checkin') {
            $date = (string) ($_POST['checkin_date'] ?? date('Y-m-d'));
            $water = max(0, (int) ($_POST['water_ml'] ?? 0));
            $feeling = max(1, min(5, (int) ($_POST['overall_feeling'] ?? 3)));
            $notes = trim((string) ($_POST['notes'] ?? ''));
            try {
                $statement = $pdo->prepare(
                    'INSERT INTO wellness_checkins (user_id, checkin_date, water_ml, overall_feeling, notes)
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE water_ml=VALUES(water_ml), overall_feeling=VALUES(overall_feeling),
                     notes=VALUES(notes), updated_at=CURRENT_TIMESTAMP'
                );
                $statement->execute([$userId, $date, $water, $feeling, $notes]);
                log_activity($pdo, 'save_checkin', 'wellness_checkin');
                $message = 'Daily check-in berhasil disimpan.';
            } catch (PDOException $exception) {
                $error = 'Check-in gagal disimpan.';
            }
        } elseif ($action === 'delete_checkin') {
            $id = (int) ($_POST['id'] ?? 0);
            $statement = $pdo->prepare('DELETE FROM wellness_checkins WHERE id=? AND user_id=?');
            $statement->execute([$id, $userId]);
            log_activity($pdo, 'delete_checkin', 'wellness_checkin', $id);
            $message = 'Riwayat check-in dihapus.';
        }
    }
}

$todayCheckin = null;
$checkins = [];
$recordCounts = [
    'sleep_records' => 0,
    'activity_records' => 0,
    'meal_records' => 0,
    'mood_records' => 0,
    'digital_records' => 0,
];
$weeklyData = [];
if ($pdo) {
    $statement = $pdo->prepare('SELECT * FROM wellness_checkins WHERE user_id=? AND checkin_date=?');
    $statement->execute([$userId, date('Y-m-d')]);
    $todayCheckin = $statement->fetch();

    $statement = $pdo->prepare('SELECT * FROM wellness_checkins WHERE user_id=? ORDER BY checkin_date DESC LIMIT 7');
    $statement->execute([$userId]);
    $checkins = $statement->fetchAll();

    foreach (array_keys($recordCounts) as $table) {
        $statement = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE user_id=?");
        $statement->execute([$userId]);
        $recordCounts[$table] = (int) $statement->fetchColumn();
    }

    $statement = $pdo->prepare(
        'SELECT checkin_date, overall_feeling FROM wellness_checkins
         WHERE user_id=? AND checkin_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()'
    );
    $statement->execute([$userId]);
    foreach ($statement->fetchAll() as $weeklyRecord) {
        $weeklyData[$weeklyRecord['checkin_date']] = $weeklyRecord;
    }
}
require_once dirname(__DIR__) . '/includes/wellness-index.php';
$wellnessIndex = $pdo
    ? calculate_wellness_index($pdo, $userId)
    : ['indicators' => [], 'total' => null, 'available' => 0, 'required' => 5];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard | CampusWell</title>
  <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
  <div class="dashboard-shell">
    <?php $dashboardRole = 'student'; $activePage = 'dashboard'; require dirname(__DIR__) . '/includes/dashboard-sidebar.php'; ?>

    <main class="dashboard-main">
      <header class="dashboard-head">
        <div><span class="eyebrow">Student overview</span><h1>Halo, <?= e(explode(' ', current_user()['name'])[0]) ?></h1></div>
        <span class="dashboard-date"><?= date('d M Y') ?></span>
      </header>

      <?php if ($message): ?><div class="form-success"><?= e($message) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="form-alert"><?= e($error) ?></div><?php endif; ?>
      <?php if (!$pdo): ?><div class="form-alert"><?= e($databaseError ?? 'Database belum siap.') ?></div><?php endif; ?>

      <nav class="quick-actions" aria-label="Aksi cepat">
        <a href="checkin.php"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg> Check-in hari ini</a>
        <a href="mindspace.php"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg> Catat mood</a>
        <a href="quests.php"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M7 7h10v10M7 17 17 7"/></svg> Lihat challenge</a>
      </nav>

      <section class="panel-grid" style="margin-bottom:14px">
        <article class="panel index-card">
          <div class="wellness-index-ring" style="--score-progress:<?= $wellnessIndex['total'] !== null ? (float)$wellnessIndex['total'] : 0 ?>%" aria-label="<?= $wellnessIndex['total'] !== null ? 'Wellness Index '.e((string)$wellnessIndex['total']).' dari 100' : 'Wellness Index belum tersedia' ?>"><strong><?= $wellnessIndex['total'] !== null ? e(number_format((float)$wellnessIndex['total'],0)) : '—' ?></strong></div>
          <div class="index-copy"><h2>Student Wellness Index</h2><p><?= (int)$wellnessIndex['available'] ?> dari <?= (int)$wellnessIndex['required'] ?> indikator memiliki data yang cukup. Skor total <?= $wellnessIndex['total'] !== null ? 'tersedia' : 'belum tersedia' ?>; ini ringkasan kebiasaan non-klinis.</p><a class="text-button" href="twin.php">Lihat detail indikator →</a></div>
        </article>
        <article class="panel">
          <h2>Check-in hari ini</h2>
          <?php if ($todayCheckin): ?>
            <span class="status-pill">Sudah dicatat</span>
            <p class="form-hint"><?= (int) $todayCheckin['water_ml'] ?> ml air · perasaan <?= (int) $todayCheckin['overall_feeling'] ?>/5</p>
          <?php else: ?>
            <div class="empty-state"><div><span class="empty-icon" aria-hidden="true">＋</span>Belum ada check-in hari ini.<br><a href="checkin.php" style="color:var(--primary);font-weight:700">Mulai catat</a></div></div>
          <?php endif; ?>
        </article>
      </section>
      <section class="panel" style="margin-bottom:14px"><div class="panel-heading-row"><div><h2>Indikator wellness · 7 hari</h2><p class="form-hint">Target ditentukan olehmu. Nutrition Habit mengukur konsistensi pencatatan, bukan kualitas nutrisi.</p></div><a class="text-button" href="profile.php">Atur target</a></div><div class="index-indicators"><?php foreach($wellnessIndex['indicators'] as $label=>$score):?><div class="indicator-row"><span><?=e($label)?></span><?php if($score===null):?><span class="form-hint">Data belum cukup</span><?php else:?><strong><?= (int)$score ?>/100</strong><div class="progress-track"><span style="width:<?= (int)$score ?>%"></span></div><?php endif;?></div><?php endforeach;?></div><p class="form-hint" style="margin-top:12px">Rumus: setiap indikator dinormalisasi terhadap target personal (mood memakai rata-rata check-in). Skor total adalah rata-rata setara lima indikator, hanya ketika semuanya memenuhi minimum data. Bukan skor klinis.</p></section>

      <section class="metric-grid">
        <article class="metric-card"><span>Check-in · 7 hari</span><strong><?= count($checkins) ?></strong><small>catatan tersedia</small></article>
        <article class="metric-card"><span>Catatan tidur</span><strong><?= $recordCounts['sleep_records'] ?></strong><small>data tersimpan</small></article>
        <article class="metric-card"><span>Aktivitas fisik</span><strong><?= $recordCounts['activity_records'] ?></strong><small>data tersimpan</small></article>
        <article class="metric-card"><span>Catatan makan</span><strong><?= $recordCounts['meal_records'] ?></strong><small>data tersimpan</small></article>
        <article class="metric-card"><span>Check-in mood</span><strong><?= $recordCounts['mood_records'] ?></strong><small>data privat</small></article>
        <article class="metric-card"><span>Keseimbangan digital</span><strong><?= $recordCounts['digital_records'] ?></strong><small>data tersimpan</small></article>
      </section>

      <section class="panel-grid">
        <article class="panel">
          <h2>Perkembangan check-in mingguan</h2>
          <?php if (!$weeklyData): ?>
            <div class="empty-state"><div><span class="empty-icon" aria-hidden="true">◌</span>Grafik akan tampil setelah check-in harian mulai dicatat.</div></div>
          <?php else: ?>
            <div class="week-chart" role="img" aria-label="Grafik skor perasaan pada check-in selama tujuh hari terakhir">
              <?php for ($offset = 6; $offset >= 0; $offset--):
                $chartDate = date('Y-m-d', strtotime("-{$offset} days"));
                $chartRecord = $weeklyData[$chartDate] ?? null;
                $barHeight = $chartRecord ? max(18, (int) $chartRecord['overall_feeling'] * 18) : 4;
              ?>
                <div class="week-day">
                  <div class="week-bar-wrap"><span class="week-bar <?= $chartRecord ? 'has-data' : '' ?>" style="height:<?= $barHeight ?>px"></span></div>
                  <span class="week-label"><?= e(date('D', strtotime($chartDate))) ?></span>
                </div>
              <?php endfor; ?>
            </div>
            <p class="form-hint">Kolom menunjukkan skor perasaan harian dari catatan check-in yang tersedia; hari tanpa data tidak diisi.</p>
          <?php endif; ?>
        </article>
        <article class="panel">
          <h2>Challenge yang diikuti</h2>
          <?php
            $challengeStatement = $pdo ? $pdo->prepare(
                'SELECT c.title, c.duration_days, cp.progress_days FROM challenge_participants cp
                 JOIN challenges c ON c.id=cp.challenge_id WHERE cp.user_id=? ORDER BY cp.joined_at DESC LIMIT 3'
            ) : null;
            if ($challengeStatement) {
                $challengeStatement->execute([$userId]);
                $joinedChallenges = $challengeStatement->fetchAll();
            } else {
                $joinedChallenges = [];
            }
          ?>
          <?php if (!$joinedChallenges): ?>
            <div class="empty-state"><div><span class="empty-icon" aria-hidden="true">↗</span>Belum ada challenge yang diikuti.<br><a href="challenges.php" style="color:var(--primary);font-weight:700">Jelajahi challenge</a></div></div>
          <?php else: ?>
            <div class="challenge-list">
              <?php foreach ($joinedChallenges as $joinedChallenge):
                $progress = min(100, (int) round(((int) $joinedChallenge['progress_days'] / max(1, (int) $joinedChallenge['duration_days'])) * 100));
              ?>
                <div class="challenge-row"><div><strong><?= e($joinedChallenge['title']) ?></strong><span><?= (int) $joinedChallenge['progress_days'] ?> dari <?= (int) $joinedChallenge['duration_days'] ?> hari</span></div><div class="progress-track"><span style="width:<?= $progress ?>%"></span></div></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </article>
      </section>

      <section class="panel-grid" style="margin-top:14px">
        <article class="panel">
          <h2>Daily wellness check-in</h2>
          <form method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_checkin">
            <label>Tanggal<input type="date" name="checkin_date" value="<?= date('Y-m-d') ?>" required></label>
            <label>Konsumsi air (ml)<input type="number" name="water_ml" min="0" max="10000" value="<?= (int) ($todayCheckin['water_ml'] ?? 0) ?>"></label>
            <label>Perasaan hari ini
              <select name="overall_feeling">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                  <option value="<?= $i ?>" <?= (int) ($todayCheckin['overall_feeling'] ?? 3) === $i ? 'selected' : '' ?>><?= $i ?> / 5</option>
                <?php endfor; ?>
              </select>
            </label>
            <label>Catatan singkat<textarea name="notes" rows="3" placeholder="Opsional"><?= e($todayCheckin['notes'] ?? '') ?></textarea></label>
            <button class="button" type="submit">Simpan check-in</button>
          </form>
        </article>

        <article class="panel">
          <h2>Riwayat terbaru</h2>
          <?php if (!$checkins): ?>
            <div class="empty-state">Belum ada data check-in.<br>Mulai dengan form di samping.</div>
          <?php else: ?>
            <table class="data-table">
              <thead><tr><th>Tanggal</th><th>Air</th><th>Perasaan</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($checkins as $checkin): ?>
                <tr>
                  <td><?= e(date('d M', strtotime($checkin['checkin_date']))) ?></td>
                  <td><?= (int) $checkin['water_ml'] ?> ml</td>
                  <td><?= (int) $checkin['overall_feeling'] ?>/5</td>
                  <td>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_checkin">
                      <input type="hidden" name="id" value="<?= (int) $checkin['id'] ?>">
                      <button type="submit" data-confirm="Hapus check-in ini?" style="border:0;background:none;color:#f87171;cursor:pointer">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </article>
      </section>
    </main>
  </div>
  <script type="module" src="../assets/js/wellness-3d.js"></script>
</body>
</html>
