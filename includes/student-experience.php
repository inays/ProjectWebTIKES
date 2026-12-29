<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require_role('student');

$experience = $experience ?? (string) ($_GET['view'] ?? '');
$pageConfig = [
    'twin' => ['My Wellness Twin', 'A personal view of the habits you choose to record.', 'twin'],
    'planet' => ['Wellness Planet', 'A small world that grows with real activity records.', 'planet'],
    'patterns' => ['Life Pattern Explorer', 'Explore your recorded routine across the past week or month.', 'patterns'],
    'insights' => ['Habit Intelligence', 'Rule-based observations from records you have chosen to save.', 'insights'],
    'quests' => ['Wellness Quest', 'Join a small habit challenge at your own pace.', 'quests'],
    'library' => ['Wellness Library', 'Browse educational resources from CampusWell.', 'library'],
    'community' => ['Community Insights', 'Privacy-preserving trends from available community records.', 'community'],
];
if (!isset($pageConfig[$experience])) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}
[$pageTitle, $pageDescription, $activePage] = $pageConfig[$experience];
$pdo = $pdo ?? null;
$userId = (int) current_user()['id'];
$message = null;
$error = null;
$period = (string) ($_GET['period'] ?? 'week');
if (!in_array($period, ['week', 'month'], true)) {
    $period = 'week';
}

$recordTables = [
    'sleep_records' => ['Sleep', 'sleep_date'],
    'activity_records' => ['Activity', 'activity_date'],
    'meal_records' => ['Meals', 'meal_date'],
    'digital_records' => ['Digital', 'record_date'],
    'mood_records' => ['Mood', 'mood_date'],
    'wellness_checkins' => ['Check-ins', 'checkin_date'],
];
$recordCounts = [];
$recordTotal = 0;
if ($pdo) {
    foreach ($recordTables as $table => [$label, $dateColumn]) {
        $statement = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE user_id=?");
        $statement->execute([$userId]);
        $recordCounts[$table] = (int) $statement->fetchColumn();
        $recordTotal += $recordCounts[$table];
    }
}
$wellnessIndex = null;
$scoreHistory = [];
if ($pdo && $experience === 'twin') {
    require_once __DIR__ . '/wellness-index.php';
    $wellnessIndex = calculate_wellness_index($pdo, $userId);
    $statement = $pdo->prepare('SELECT period_start,total_score FROM wellness_scores WHERE user_id=? AND total_score IS NOT NULL ORDER BY period_start DESC LIMIT 8');
    $statement->execute([$userId]);
    $scoreHistory = $statement->fetchAll();
}

$challengeRows = [];
$challengeHistory = [];
$articleRows = [];
$articleCategories = [];
$selectedArticle = null;
$patternDays = [];
$insightRows = [];
$communityRows = [];
$communityReady = false;
$communityProvinces = [];
$selectedProvince = trim((string) ($_GET['province'] ?? ''));

if ($pdo && $experience === 'patterns') {
    $startDate = $period === 'month' ? date('Y-m-d', strtotime('-29 days')) : date('Y-m-d', strtotime('-6 days'));
    $endDate = date('Y-m-d');
    $patternDays = [];
    $patternMetrics = [
        'sleep_records' => ['sleep_date', 'ROUND(AVG(duration_minutes))'],
        'activity_records' => ['activity_date', 'SUM(duration_minutes)'],
        'meal_records' => ['meal_date', 'COUNT(*)'],
        'digital_records' => ['record_date', 'SUM(screen_minutes)'],
    ];
    foreach ($patternMetrics as $table => [$column, $metric]) {
        $statement = $pdo->prepare("SELECT {$column} AS record_day, {$metric} AS metric FROM {$table} WHERE user_id=? AND {$column} BETWEEN ? AND ? GROUP BY {$column}");
        $statement->execute([$userId, $startDate, $endDate]);
        foreach ($statement->fetchAll() as $row) {
            $patternDays[$row['record_day']][$table] = (int) $row['metric'];
        }
    }
}

if ($pdo && $experience === 'insights') {
    $sleep = $pdo->prepare('SELECT COUNT(*) AS entries, AVG(duration_minutes) AS average_minutes, MAX(duration_minutes)-MIN(duration_minutes) AS spread FROM sleep_records WHERE user_id=? AND sleep_date>=DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
    $sleep->execute([$userId]);
    $sleepData = $sleep->fetch();
    if ((int) $sleepData['entries'] >= 4 && (int) $sleepData['spread'] >= 120) {
        $insightRows[] = ['label' => 'Variasi durasi tidur', 'detail' => 'Durasi tidur tercatat memiliki rentang dua jam atau lebih dalam tujuh hari. Coba amati kebiasaan dan jadwal yang terasa nyaman.', 'tone' => 'lavender'];
    }
    if ((int) $sleepData['entries'] > 0 && (int) $sleepData['entries'] < 4) {
        $insightRows[] = ['label' => 'Data tidur masih terbatas', 'detail' => 'Ada beberapa catatan tidur, tetapi belum cukup untuk menyimpulkan pola mingguan.', 'tone' => 'sky'];
    }
    $activity = $pdo->prepare('SELECT COUNT(*) AS entries, COALESCE(SUM(duration_minutes),0) AS minutes FROM activity_records WHERE user_id=? AND activity_date>=DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
    $activity->execute([$userId]);
    $activityData = $activity->fetch();
    if ((int) $activityData['entries'] === 0) {
        $insightRows[] = ['label' => 'Belum ada catatan gerak', 'detail' => 'Belum ada aktivitas yang dicatat minggu ini. Bila relevan, tambahkan gerak sederhana yang sesuai dengan keseharianmu.', 'tone' => 'mint'];
    }
    $digital = $pdo->prepare('SELECT COUNT(*) AS entries, AVG(screen_minutes) AS average_minutes FROM digital_records WHERE user_id=? AND record_date>=DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
    $digital->execute([$userId]);
    $digitalData = $digital->fetch();
    if ((int) $digitalData['entries'] < 4) {
        $insightRows[] = ['label' => 'Screen time belum cukup untuk tren', 'detail' => 'Catatan screen time mingguan masih kurang dari empat hari. Insight ini bersifat deskriptif dan bukan penilaian kesehatan.', 'tone' => 'peach'];
    }
    if (!$insightRows) {
        $insightRows[] = ['label' => 'Kebiasaanmu sedang tercatat', 'detail' => 'Belum ada pola khusus yang memenuhi aturan insight saat ini. Insight akan berubah jika data aktual bertambah.', 'tone' => 'mint'];
    }
}

if ($pdo && $experience === 'quests') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_validate()) {
            $error = 'Sesi formulir tidak valid.';
        } else {
            $challengeId = filter_var($_POST['challenge_id'] ?? null, FILTER_VALIDATE_INT);
            $action = (string) ($_POST['action'] ?? '');
            if (!$challengeId || $challengeId < 1 || !in_array($action, ['join','progress'], true)) {
                $error = 'Quest yang dipilih tidak valid.';
            } elseif ($action === 'join') {
                $statement = $pdo->prepare("INSERT IGNORE INTO challenge_participants (challenge_id,user_id) SELECT id,? FROM challenges WHERE id=? AND status='active'");
                $statement->execute([$userId, $challengeId]);
                $message = $statement->rowCount() ? 'Quest berhasil ditambahkan ke perjalananmu.' : 'Quest sudah diikuti atau tidak tersedia.';
            } else {
                $reflection = trim((string) ($_POST['reflection'] ?? ''));
                if (strlen($reflection) > 255) {
                    $error = 'Refleksi maksimal 255 karakter.';
                } else {
                    try {
                        $pdo->beginTransaction();
                        $statement = $pdo->prepare(
                            "SELECT cp.id,cp.progress_days,c.duration_days,c.points FROM challenge_participants cp
                             JOIN challenges c ON c.id=cp.challenge_id
                             WHERE cp.challenge_id=? AND cp.user_id=? AND c.status='active' FOR UPDATE"
                        );
                        $statement->execute([$challengeId, $userId]);
                        $participant = $statement->fetch();
                        if (!$participant) {
                            $pdo->rollBack();
                            $error = 'Quest belum diikuti atau sudah tidak aktif.';
                        } elseif ((int)$participant['progress_days'] >= (int)$participant['duration_days']) {
                            $pdo->rollBack();
                            $error = 'Quest ini sudah selesai.';
                        } else {
                            $statement = $pdo->prepare('INSERT IGNORE INTO challenge_daily_progress (participant_id,progress_date,reflection) VALUES (?,CURDATE(),?)');
                            $statement->execute([(int)$participant['id'], $reflection ?: null]);
                            if (!$statement->rowCount()) {
                                $pdo->rollBack();
                                $error = 'Progress hari ini sudah dicatat.';
                            } else {
                                $statement = $pdo->prepare('SELECT progress_date FROM challenge_daily_progress WHERE participant_id=? ORDER BY progress_date DESC');
                                $statement->execute([(int)$participant['id']]);
                                $dates = $statement->fetchAll(PDO::FETCH_COLUMN);
                                $progressDays = min(count($dates), (int)$participant['duration_days']);
                                $currentStreak = 0;
                                $expected = new DateTimeImmutable('today');
                                foreach ($dates as $progressDate) {
                                    $actual = new DateTimeImmutable($progressDate);
                                    if ($actual->format('Y-m-d') !== $expected->format('Y-m-d')) {
                                        break;
                                    }
                                    $currentStreak++;
                                    $expected = $expected->modify('-1 day');
                                }
                                $pointsEarned = $progressDays >= (int)$participant['duration_days']
                                    ? (int)$participant['points']
                                    : (int)floor((int)$participant['points'] * $progressDays / (int)$participant['duration_days']);
                                $statement = $pdo->prepare(
                                    'UPDATE challenge_participants SET progress_days=?,current_streak=?,points_earned=?,
                                     completed_at=IF(? >= duration_days,COALESCE(completed_at,NOW()),completed_at) WHERE id=?'
                                );
                                $statement->execute([$progressDays,$currentStreak,$pointsEarned,$progressDays,(int)$participant['id']]);
                                $pdo->commit();
                                log_activity($pdo, 'record_challenge_progress', 'challenge', $challengeId);
                                $message = 'Progress hari ini tercatat.';
                            }
                        }
                    } catch (PDOException $exception) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        $error = 'Progress gagal disimpan.';
                    }
                }
            }
        }
    }
    $statement = $pdo->prepare(
        'SELECT c.id,c.title,c.description,c.category,c.duration_days,c.points,cp.progress_days,cp.current_streak,cp.points_earned
         FROM challenges c LEFT JOIN challenge_participants cp ON cp.challenge_id=c.id AND cp.user_id=?
         WHERE c.status="active" ORDER BY cp.joined_at DESC,c.id ASC'
    );
    $statement->execute([$userId]);
    $challengeRows = $statement->fetchAll();
    $challengeHistory = $pdo->prepare(
        'SELECT c.title,dp.progress_date,dp.reflection FROM challenge_daily_progress dp
         JOIN challenge_participants cp ON cp.id=dp.participant_id
         JOIN challenges c ON c.id=cp.challenge_id WHERE cp.user_id=?
         ORDER BY dp.progress_date DESC,dp.id DESC LIMIT 20'
    );
    $challengeHistory->execute([$userId]);
    $challengeHistory = $challengeHistory->fetchAll();
}

if ($pdo && $experience === 'library') {
    $articleCategories = $pdo->query('SELECT id,name FROM article_categories ORDER BY name')->fetchAll();
    $search = trim((string) ($_GET['q'] ?? ''));
    $categoryId = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT);
    if (!empty($_GET['article'])) {
        $articleId = filter_var($_GET['article'], FILTER_VALIDATE_INT);
        if ($articleId) {
            $statement = $pdo->prepare("SELECT id,title,summary,content,published_at FROM health_articles WHERE id=? AND status='published'");
            $statement->execute([$articleId]);
            $selectedArticle = $statement->fetch() ?: null;
        }
    }
    $sql = "SELECT ha.id,ha.title,ha.summary,ha.published_at,ac.name AS category FROM health_articles ha LEFT JOIN article_categories ac ON ac.id=ha.category_id WHERE ha.status='published'";
    $params = [];
    if ($search !== '') {
        $sql .= ' AND (ha.title LIKE ? OR ha.summary LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    if ($categoryId && $categoryId > 0) {
        $sql .= ' AND ha.category_id=?';
        $params[] = $categoryId;
    }
    $sql .= ' ORDER BY ha.published_at DESC,ha.id DESC LIMIT 50';
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $articleRows = $statement->fetchAll();
}

if ($pdo && $experience === 'community') {
    $periodDays = $period === 'month' ? 30 : 7;
    $communityProvinces = $pdo->query("SELECT DISTINCT province FROM universities WHERE province IS NOT NULL AND province<>'' ORDER BY province")->fetchAll(PDO::FETCH_COLUMN);
    if ($selectedProvince !== '' && !in_array($selectedProvince, $communityProvinces, true)) {
        $selectedProvince = '';
    }
    $communitySql =
        "SELECT un.name AS university, un.province, COUNT(DISTINCT wc.user_id) AS respondents, COUNT(wc.id) AS checkins
         FROM wellness_checkins wc JOIN users u ON u.id=wc.user_id AND u.role='student'
         JOIN universities un ON un.id=u.university_id
         WHERE wc.checkin_date>=DATE_SUB(CURDATE(), INTERVAL {$periodDays} DAY)";
    $communityParams = [];
    if ($selectedProvince !== '') {
        $communitySql .= ' AND un.province=?';
        $communityParams[] = $selectedProvince;
    }
    $communitySql .= ' GROUP BY un.id,un.name,un.province HAVING COUNT(DISTINCT wc.user_id)>=5 ORDER BY checkins DESC';
    $statement = $pdo->prepare($communitySql);
    $statement->execute($communityParams);
    $communityRows = $statement->fetchAll();
    $communityReady = count($communityRows) > 0;
}

$dashboardRole = 'student';
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($pageTitle) ?> | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body>
<div class="dashboard-shell">
  <?php require __DIR__ . '/dashboard-sidebar.php'; ?>
  <main class="dashboard-main">
    <header class="dashboard-head"><div><span class="eyebrow">CampusWell · My Universe</span><h1><?= e($pageTitle) ?></h1><p class="form-hint"><?= e($pageDescription) ?></p></div><span class="dashboard-date"><?= e(date('d M Y')) ?></span></header>
    <?php if ($message): ?><div class="form-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>

    <?php if (in_array($experience, ['twin', 'planet'], true)): ?>
      <section class="experience-hero">
        <div class="wellness-scene scene-dashboard" data-wellness-scene="universe" role="img" aria-label="Objek 3D wellness pastel interaktif">
          <div class="scene-fallback" aria-hidden="true"><span class="fallback-planet"></span><span class="fallback-orbit"></span><span class="fallback-moon"></span></div>
          <span class="scene-tag"><?= $experience === 'twin' ? 'WELLNESS TWIN' : 'WELLNESS PLANET' ?></span>
        </div>
        <article class="panel experience-intro">
          <span class="eyebrow"><?= $experience === 'twin' ? 'A reflection, not a diagnosis' : 'A world grown from your records' ?></span>
          <h2><?= $experience === 'twin' ? 'Your wellness, at your own pace.' : 'Small steps shape your planet.' ?></h2>
          <p><?= $experience === 'twin' ? 'Twin ini merangkum cakupan catatan kebiasaanmu. Tidak ada prediksi klinis atau skor kesehatan tersembunyi.' : 'Perkembangan dihitung dari jumlah catatan tracker yang benar-benar kamu simpan. Data tidak dibuat otomatis.' ?></p>
          <div class="record-total"><strong><?= $recordTotal ?></strong><span>catatan pribadi tersimpan</span></div>
          <?php if ($experience === 'twin' && $wellnessIndex): ?><div class="twin-score"><strong><?= $wellnessIndex['total'] !== null ? e(number_format((float)$wellnessIndex['total'],0)) : '—' ?></strong><span>Student Wellness Index</span></div><div class="twin-indicators"><?php foreach($wellnessIndex['indicators'] as $label=>$score):?><div><span><?=e($label)?></span><strong><?=$score===null?'Data kurang':(int)$score.'/100'?></strong></div><?php endforeach;?></div><?php endif; ?>
          <a class="button button-small" href="patterns.php">Jelajahi life patterns</a>
        </article>
      </section>
      <section class="metric-grid">
        <?php foreach ($recordTables as $table => [$label, $dateColumn]): ?>
          <article class="metric-card"><span><?= e($label) ?></span><strong><?= (int) ($recordCounts[$table] ?? 0) ?></strong><small>catatan aktual</small></article>
        <?php endforeach; ?>
      </section>
      <?php if ($experience === 'planet'): ?>
        <?php $planetLevel = 1 + intdiv($recordTotal, 5); $nextLevelCount = 5 - $recordTotal % 5; ?>
        <section class="panel"><h2>Planet growth</h2><p class="form-hint">Level <?= $planetLevel ?> · <?= $nextLevelCount ?> catatan lagi menuju level berikutnya.</p><div class="progress-track"><span style="width:<?= (int) round(($recordTotal % 5) * 20) ?>%"></span></div><p class="module-note mint">Satu catatan pribadi yang tersimpan dihitung sebagai satu langkah perkembangan. Tidak ada level yang diberikan berdasarkan data simulasi.</p></section>
      <?php endif; ?>
      <?php if ($experience === 'twin'): ?><section class="panel score-history"><div class="panel-heading-row"><div><h2>Score history</h2><p class="form-hint">Skor tersedia hanya ketika lima indikator memenuhi syarat datanya.</p></div></div><?php if (!$scoreHistory): ?><div class="empty-state">Belum ada skor mingguan yang memenuhi kecukupan data.</div><?php else: ?><div class="score-history-list"><?php foreach($scoreHistory as $history):?><div><span><?=e(date('d M',strtotime($history['period_start'])))?></span><strong><?=e(number_format((float)$history['total_score'],0))?></strong><div class="progress-track"><span style="width:<?= (float)$history['total_score']?>%"></span></div></div><?php endforeach;?></div><?php endif;?></section><?php endif;?>
    <?php elseif ($experience === 'patterns'): ?>
      <section class="panel">
        <div class="panel-heading-row"><div><h2>Timeline kebiasaan</h2><p class="form-hint">Hari hanya muncul jika ada catatan aktual.</p></div><form method="get" class="inline-filter"><label for="period">Rentang</label><select id="period" name="period" onchange="this.form.submit()"><option value="week" <?= $period === 'week' ? 'selected' : '' ?>>7 hari</option><option value="month" <?= $period === 'month' ? 'selected' : '' ?>>30 hari</option></select></form></div>
        <?php if (!$patternDays): ?><div class="empty-state"><div><span class="empty-icon" aria-hidden="true">◌</span>Belum ada pola yang dapat ditampilkan. Catat tidur, aktivitas, makanan, atau digital balance terlebih dahulu.</div></div>
        <?php else: ?>
          <div class="pattern-heatmap" role="group" aria-label="Heatmap hari dengan catatan tracker"><?php for($offset=($period==='month'?29:6);$offset>=0;$offset--):$heatDate=date('Y-m-d',strtotime("-{$offset} days"));$hasRecord=!empty($patternDays[$heatDate]);?><span class="heatmap-cell <?=$hasRecord?'has-record':''?>" title="<?=e(date('d M Y',strtotime($heatDate)).($hasRecord?' · ada catatan':' · tanpa catatan'))?>" aria-label="<?=e(date('d M Y',strtotime($heatDate)).($hasRecord?' ada catatan':' tanpa catatan'))?>"></span><?php endfor;?></div><p class="form-hint">Heatmap menandai hari dengan minimal satu catatan; hari kosong tidak diisi dengan perkiraan.</p>
          <div class="pattern-timeline"><?php foreach ($patternDays as $day => $tables): ?><article class="pattern-day"><time><?= e(date('d M', strtotime($day))) ?></time><div><?php foreach ($tables as $table => $metric): ?><span class="pattern-chip"><?php if($table==='sleep_records'):?>Sleep · <?=e(number_format($metric/60,1))?> jam<?php elseif($table==='activity_records'):?>Movement · <?= (int)$metric?> menit<?php elseif($table==='meal_records'):?>Meals · <?= (int)$metric?> entri<?php else:?>Screen · <?= (int)$metric?> menit<?php endif;?></span><?php endforeach; ?></div></article><?php endforeach; ?></div>
          <p class="module-note">Waktu istirahat terpisah belum dicatat oleh sistem, sehingga tidak ditampilkan sebagai data. Study time dapat dilihat pada Digital Balance.</p>
        <?php endif; ?>
      </section>
    <?php elseif ($experience === 'insights'): ?>
      <section class="insight-grid"><?php foreach ($insightRows as $insight): ?><article class="insight-card <?= e($insight['tone']) ?>"><span class="eyebrow">Rule-based · data aktual</span><h2><?= e($insight['label']) ?></h2><p><?= e($insight['detail']) ?></p></article><?php endforeach; ?></section>
      <p class="module-note">Insight hanya menjelaskan pola yang memenuhi aturan sederhana. Ini bukan diagnosis, rekomendasi medis, atau pengganti konsultasi profesional.</p>
    <?php elseif ($experience === 'quests'): ?>
      <section class="quest-grid"><?php foreach ($challengeRows as $quest): ?><article class="quest-card"><div class="quest-card-top"><span class="quest-category"><?= e($quest['category']) ?></span><span class="quest-reward"><?= (int)$quest['points'] ?> pts</span></div><h2><?= e($quest['title']) ?></h2><p><?= e($quest['description']) ?></p><div class="quest-progress"><span><?= (int)($quest['progress_days'] ?? 0) ?> / <?= (int)$quest['duration_days'] ?> hari</span><div class="progress-track"><span style="width:<?= (int) min(100, round(((int)($quest['progress_days'] ?? 0) / max(1,(int)$quest['duration_days'])) * 100)) ?>%"></span></div></div><?php if ($quest['progress_days'] === null): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="join"><input type="hidden" name="challenge_id" value="<?= (int)$quest['id'] ?>"><button class="button button-small" type="submit">Ikuti quest</button></form><?php elseif ((int)$quest['progress_days'] < (int)$quest['duration_days']): ?><form method="post" class="quest-progress-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="progress"><input type="hidden" name="challenge_id" value="<?= (int)$quest['id'] ?>"><label class="sr-only" for="reflection-<?= (int)$quest['id'] ?>">Catatan progres (opsional)</label><input id="reflection-<?= (int)$quest['id'] ?>" name="reflection" maxlength="255" placeholder="Catatan hari ini (opsional)"><button class="button button-small" type="submit">Catat hari ini</button></form><span class="status-pill">Streak <?= (int)$quest['current_streak'] ?> · <?= (int)$quest['points_earned'] ?> pts terkumpul</span><?php else: ?><span class="status-pill">Selesai · <?= (int)$quest['points_earned'] ?> pts</span><?php endif; ?></article><?php endforeach; ?></section>
      <?php if (!$challengeRows): ?><div class="empty-state">Belum ada quest aktif saat ini.</div><?php endif; ?>
      <section class="panel quest-history"><h2>Riwayat quest</h2><?php if (!$challengeHistory): ?><div class="empty-state">Belum ada progress harian. Setelah bergabung, kamu dapat mencatat satu langkah per quest setiap hari.</div><?php else: ?><div class="table-scroll"><table class="data-table"><thead><tr><th>Tanggal</th><th>Quest</th><th>Refleksi</th></tr></thead><tbody><?php foreach ($challengeHistory as $history): ?><tr><td><?= e($history['progress_date']) ?></td><td><?= e($history['title']) ?></td><td><?= e($history['reflection'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
      <p class="module-note">Progress dicatat secara eksplisit oleh pengguna, maksimal satu kali per quest per hari. Tidak ada badge yang diberikan otomatis.</p>
    <?php elseif ($experience === 'library'): ?>
      <?php if ($selectedArticle): ?><article class="panel article-detail"><a class="text-button" href="library.php">← Kembali ke library</a><span class="eyebrow"><?= e($selectedArticle['published_at'] ? date('d M Y',strtotime($selectedArticle['published_at'])) : 'Education') ?></span><h2><?= e($selectedArticle['title']) ?></h2><p class="article-summary"><?= e($selectedArticle['summary']) ?></p><div class="article-content"><?= nl2br(e($selectedArticle['content'])) ?></div><div class="progress-track"><span data-reading-progress="article-<?= (int)$selectedArticle['id'] ?>"></span></div><small class="form-hint">Reading progress tersimpan hanya di browser ini.</small></article>
      <?php else: ?>
        <form method="get" class="library-filter"><label class="sr-only" for="article-search">Cari artikel</label><input id="article-search" name="q" value="<?= e((string)($_GET['q'] ?? '')) ?>" placeholder="Cari topik wellness"><label class="sr-only" for="article-category">Kategori</label><select id="article-category" name="category"><option value="">Semua kategori</option><?php foreach ($articleCategories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($_GET['category'] ?? 0)===(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select><button class="button button-small" type="submit">Cari</button></form>
        <?php if (!$articleRows): ?><div class="empty-state"><div><span class="empty-icon" aria-hidden="true">⌕</span>Belum ada artikel yang cocok. Admin dapat menerbitkan artikel di Wellness Library.</div></div><?php else: ?><section class="library-grid"><?php foreach ($articleRows as $article): ?><a class="library-card" href="library.php?article=<?= (int)$article['id'] ?>"><span class="library-category"><?= e($article['category'] ?? 'Wellness') ?></span><h2><?= e($article['title']) ?></h2><p><?= e($article['summary']) ?></p><span class="library-open">Baca artikel →</span></a><?php endforeach; ?></section><?php endif; ?>
      <?php endif; ?>
    <?php else: ?>
      <section class="panel">
        <div class="panel-heading-row"><div><h2>Tren komunitas agregat</h2><p class="form-hint">Grup dengan responden kurang dari lima tidak ditampilkan.</p></div><form method="get" class="inline-filter"><label for="community-period">Rentang</label><select id="community-period" name="period" onchange="this.form.submit()"><option value="week" <?= $period==='week'?'selected':'' ?>>7 hari</option><option value="month" <?= $period==='month'?'selected':'' ?>>30 hari</option></select><label class="sr-only" for="community-province">Filter provinsi</label><select id="community-province" name="province" onchange="this.form.submit()"><option value="">Semua provinsi</option><?php foreach($communityProvinces as $province):?><option value="<?=e($province)?>" <?=$selectedProvince===$province?'selected':''?>><?=e($province)?></option><?php endforeach;?></select></form></div>
        <?php if (!$communityReady): ?><div class="empty-state"><div><span class="empty-icon" aria-hidden="true">◌</span>Statistik komunitas belum tersedia. Belum ada grup universitas dengan minimal lima mahasiswa unik yang memiliki check-in pada periode ini.</div></div>
        <?php else: ?><?php $maxCommunityCheckins=max(array_map(static fn(array $row):int=>(int)$row['checkins'],$communityRows)); ?><p class="form-hint">Perbandingan jumlah check-in tercatat pada rentang terpilih; bukan perbandingan kesehatan atau diagnosis.</p><div class="community-bars"><?php foreach ($communityRows as $row): ?><div class="community-bar-row"><div><strong><?=e($row['university'])?></strong><small><?=e($row['province'])?> · <?= (int)$row['respondents']?> responden layak</small></div><div class="community-bar-track" role="meter" aria-label="Jumlah check-in <?=e($row['university'])?>" aria-valuemin="0" aria-valuemax="<?=$maxCommunityCheckins?>" aria-valuenow="<?=(int)$row['checkins']?>"><span style="width:<?= (int)round((int)$row['checkins']/$maxCommunityCheckins*100) ?>%"></span></div><strong><?=(int)$row['checkins']?></strong></div><?php endforeach;?></div><?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
</div>
<?php if (in_array($experience, ['twin', 'planet'], true)): ?><script type="module" src="../assets/js/wellness-3d.js"></script><?php endif; ?>
</body>
</html>
