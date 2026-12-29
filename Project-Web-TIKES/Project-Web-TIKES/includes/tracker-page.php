<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require_role('student');

$trackerCatalog = [
    'sleep' => [
        'title' => 'Sleep Analytics',
        'subtitle' => 'Tidur dan bangun dengan ritme yang lebih sadar.',
        'table' => 'sleep_records',
        'date_column' => 'sleep_date',
        'fields' => ['sleep_date', 'bedtime', 'wake_time', 'sleep_quality'],
        'label' => 'Catatan tidur',
    ],
    'digital' => [
        'title' => 'Digital Balance',
        'subtitle' => 'Lihat keseimbangan screen time, belajar, dan hiburan.',
        'table' => 'digital_records',
        'date_column' => 'record_date',
        'fields' => ['record_date', 'screen_minutes', 'study_minutes', 'entertainment_minutes'],
        'label' => 'Catatan digital',
    ],
    'activity' => [
        'title' => 'Activity Tracker',
        'subtitle' => 'Catat gerak harian tanpa mengubahnya menjadi kompetisi.',
        'table' => 'activity_records',
        'date_column' => 'activity_date',
        'fields' => ['activity_date', 'activity_type', 'duration_minutes', 'intensity'],
        'label' => 'Aktivitas',
    ],
    'nutrition' => [
        'title' => 'NutriBudget',
        'subtitle' => 'Catat waktu makan dan pengeluaran berdasarkan catatanmu.',
        'table' => 'meal_records',
        'date_column' => 'meal_date',
        'fields' => ['meal_date', 'meal_type', 'food_description', 'estimated_cost'],
        'label' => 'Catatan makan',
    ],
];

$trackerType = $trackerType ?? (string) ($_GET['type'] ?? 'sleep');
if (!isset($trackerCatalog[$trackerType])) {
    http_response_code(404);
    exit('Modul tracker tidak ditemukan.');
}
$tracker = $trackerCatalog[$trackerType];
$userId = (int) current_user()['id'];
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!csrf_validate()) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $recordId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$recordId || $recordId < 1) {
            $error = 'Catatan yang dipilih tidak valid.';
        } else {
            $statement = $pdo->prepare("DELETE FROM {$tracker['table']} WHERE id=? AND user_id=?");
            $statement->execute([$recordId, $userId]);
            $message = $statement->rowCount() ? 'Catatan dihapus.' : 'Catatan tidak ditemukan.';
        }
    } else {
        $dateField = $tracker['date_column'];
        $date = (string) ($_POST[$dateField] ?? '');
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            $error = 'Tanggal tidak valid atau berada di masa depan.';
        } else {
            try {
                if ($trackerType === 'sleep') {
                    $bedtime = (string) ($_POST['bedtime'] ?? '');
                    $wakeTime = (string) ($_POST['wake_time'] ?? '');
                    $quality = filter_var($_POST['sleep_quality'] ?? null, FILTER_VALIDATE_INT);
                    $validTimes = preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $bedtime) === 1
                        && preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $wakeTime) === 1;
                    $bedAt = $validTimes ? DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $bedtime) : false;
                    $wakeDate = $wakeTime <= $bedtime ? $parsedDate->modify('+1 day')->format('Y-m-d') : $date;
                    $wakeAt = $validTimes ? DateTimeImmutable::createFromFormat('!Y-m-d H:i', $wakeDate . ' ' . $wakeTime) : false;
                    if (!$validTimes || !$bedAt || !$wakeAt || $bedAt->format('H:i') !== $bedtime || $wakeAt->format('H:i') !== $wakeTime || $wakeAt <= $bedAt || $wakeAt->getTimestamp() - $bedAt->getTimestamp() > 86400) {
                        $error = 'Jam tidur dan bangun harus membentuk durasi yang masuk akal.';
                    } elseif ($quality === false || $quality < 1 || $quality > 5) {
                        $error = 'Kualitas tidur harus antara 1 dan 5.';
                    } else {
                        $duration = (int) round(($wakeAt->getTimestamp() - $bedAt->getTimestamp()) / 60);
                        $statement = $pdo->prepare(
                            'INSERT INTO sleep_records (user_id,sleep_date,bedtime,wake_time,duration_minutes,sleep_quality)
                             VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE bedtime=VALUES(bedtime),wake_time=VALUES(wake_time),
                             duration_minutes=VALUES(duration_minutes),sleep_quality=VALUES(sleep_quality),updated_at=CURRENT_TIMESTAMP'
                        );
                        $statement->execute([$userId, $date, $bedAt->format('Y-m-d H:i:s'), $wakeAt->format('Y-m-d H:i:s'), $duration, $quality]);
                        $message = 'Catatan tidur tersimpan.';
                    }
                } elseif ($trackerType === 'digital') {
                    $screen = filter_var($_POST['screen_minutes'] ?? null, FILTER_VALIDATE_INT);
                    $study = filter_var($_POST['study_minutes'] ?? null, FILTER_VALIDATE_INT);
                    $entertainment = filter_var($_POST['entertainment_minutes'] ?? null, FILTER_VALIDATE_INT);
                    if ($screen === false || $study === false || $entertainment === false || min($screen, $study, $entertainment) < 0 || max($screen, $study, $entertainment) > 1440) {
                        $error = 'Durasi harus antara 0 dan 1.440 menit.';
                    } elseif ($study + $entertainment > $screen) {
                        $error = 'Durasi belajar dan hiburan tidak boleh melebihi total screen time.';
                    } else {
                        $statement = $pdo->prepare(
                            'INSERT INTO digital_records (user_id,record_date,screen_minutes,study_minutes,entertainment_minutes)
                             VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE screen_minutes=VALUES(screen_minutes),
                             study_minutes=VALUES(study_minutes),entertainment_minutes=VALUES(entertainment_minutes),updated_at=CURRENT_TIMESTAMP'
                        );
                        $statement->execute([$userId, $date, $screen, $study, $entertainment]);
                        $message = 'Catatan digital tersimpan.';
                    }
                } elseif ($trackerType === 'activity') {
                    $name = trim((string) ($_POST['activity_type'] ?? ''));
                    $duration = filter_var($_POST['duration_minutes'] ?? null, FILTER_VALIDATE_INT);
                    $intensity = (string) ($_POST['intensity'] ?? '');
                    if (strlen($name) < 2 || strlen($name) > 100 || $duration === false || $duration < 1 || $duration > 1440 || !in_array($intensity, ['light', 'moderate', 'vigorous'], true)) {
                        $error = 'Periksa jenis aktivitas, durasi, dan intensitas.';
                    } else {
                        $statement = $pdo->prepare('INSERT INTO activity_records (user_id,activity_date,activity_type,duration_minutes,intensity) VALUES (?,?,?,?,?)');
                        $statement->execute([$userId, $date, $name, $duration, $intensity]);
                        $message = 'Aktivitas tersimpan.';
                    }
                } else {
                    $mealType = (string) ($_POST['meal_type'] ?? '');
                    $description = trim((string) ($_POST['food_description'] ?? ''));
                    $rawCost = trim((string) ($_POST['estimated_cost'] ?? ''));
                    $cost = $rawCost === '' ? null : filter_var($rawCost, FILTER_VALIDATE_FLOAT);
                    if (!in_array($mealType, ['breakfast', 'lunch', 'dinner', 'snack'], true) || strlen($description) < 2 || strlen($description) > 255 || ($rawCost !== '' && ($cost === false || $cost < 0 || $cost > 99999999))) {
                        $error = 'Periksa jenis makan, deskripsi, dan estimasi biaya.';
                    } else {
                        $statement = $pdo->prepare('INSERT INTO meal_records (user_id,meal_date,meal_type,food_description,estimated_cost) VALUES (?,?,?,?,?)');
                        $statement->execute([$userId, $date, $mealType, $description, $cost]);
                        $message = 'Catatan makan tersimpan. Kandungan nutrisi tidak diasumsikan.';
                    }
                }
            } catch (PDOException $exception) {
                $error = 'Catatan gagal disimpan. Coba lagi setelah memeriksa input.';
            }
        }
    }
}

$records = [];
if ($pdo) {
    $statement = $pdo->prepare("SELECT * FROM {$tracker['table']} WHERE user_id=? ORDER BY {$tracker['date_column']} DESC,id DESC LIMIT 20");
    $statement->execute([$userId]);
    $records = $statement->fetchAll();
}

$dashboardRole = 'student';
$activePage = $trackerType === 'nutrition' ? 'nutrition' : ($trackerType === 'digital' ? 'digital' : $trackerType);
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($tracker['title']) ?> | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body>
<div class="dashboard-shell">
  <?php require __DIR__ . '/dashboard-sidebar.php'; ?>
  <main class="dashboard-main">
    <header class="dashboard-head"><div><span class="eyebrow">Personal wellness tracker</span><h1><?= e($tracker['title']) ?></h1><p class="form-hint"><?= e($tracker['subtitle']) ?></p></div></header>
    <?php if ($message): ?><div class="form-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
    <section class="panel-grid">
      <article class="panel">
        <h2><?= $trackerType === 'sleep' ? 'Tambah atau perbarui catatan tidur harian' : ($trackerType === 'digital' ? 'Tambah atau perbarui ringkasan harian' : 'Tambahkan catatan') ?></h2>
        <form method="post" class="auth-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label>Tanggal<input type="date" name="<?= e($tracker['date_column']) ?>" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></label>
          <?php if ($trackerType === 'sleep'): ?>
            <label>Waktu mulai tidur<input type="time" name="bedtime" required></label>
            <label>Waktu bangun<input type="time" name="wake_time" required></label>
            <label>Kualitas tidur<select name="sleep_quality"><?php for ($score=1;$score<=5;$score++): ?><option value="<?= $score ?>"><?= $score ?> / 5</option><?php endfor; ?></select></label>
            <p class="form-hint">Durasi dihitung dari waktu yang Anda masukkan. Catatan satu tanggal dapat diperbarui.</p>
          <?php elseif ($trackerType === 'digital'): ?>
            <label>Total screen time (menit)<input type="number" name="screen_minutes" min="0" max="1440" value="0" required></label>
            <label>Belajar (menit)<input type="number" name="study_minutes" min="0" max="1440" value="0" required></label>
            <label>Hiburan (menit)<input type="number" name="entertainment_minutes" min="0" max="1440" value="0" required></label>
            <p class="form-hint">Belajar dan hiburan dicatat sebagai bagian dari screen time.</p>
          <?php elseif ($trackerType === 'activity'): ?>
            <label>Jenis aktivitas<input type="text" name="activity_type" maxlength="100" placeholder="Contoh: jalan kaki" required></label>
            <label>Durasi (menit)<input type="number" name="duration_minutes" min="1" max="1440" required></label>
            <label>Intensitas<select name="intensity"><option value="light">Ringan</option><option value="moderate">Sedang</option><option value="vigorous">Tinggi</option></select></label>
          <?php else: ?>
            <label>Waktu makan<select name="meal_type"><option value="breakfast">Sarapan</option><option value="lunch">Makan siang</option><option value="dinner">Makan malam</option><option value="snack">Camilan</option></select></label>
            <label>Catatan makanan<input type="text" name="food_description" maxlength="255" required></label>
            <label>Estimasi pengeluaran (Rp)<input type="number" name="estimated_cost" min="0" step="1000"></label>
            <p class="form-hint">Informasi kandungan nutrisi tidak tersedia kecuali Anda memiliki sumber yang dapat dipercaya.</p>
          <?php endif; ?>
          <button class="button" type="submit">Simpan <?= e(strtolower($tracker['label'])) ?></button>
        </form>
      </article>
      <article class="panel">
        <h2>Riwayat <?= e(strtolower($tracker['label'])) ?></h2>
        <?php if (!$records): ?>
          <div class="empty-state"><div><span class="empty-icon" aria-hidden="true">◌</span>Belum ada data. Catatan Anda akan muncul di sini setelah disimpan.</div></div>
        <?php else: ?>
          <table class="data-table">
            <thead><tr><th>Tanggal</th><th>Ringkasan</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($records as $record): ?>
                <tr>
                  <td><?= e(date('d M Y', strtotime($record[$tracker['date_column']]))) ?></td>
                  <td>
                    <?php if ($trackerType === 'sleep'): ?>
                      <?= e(number_format((int)$record['duration_minutes']/60, 1)) ?> jam · kualitas <?= (int)$record['sleep_quality'] ?>/5
                    <?php elseif ($trackerType === 'digital'): ?>
                      <?= (int)$record['screen_minutes'] ?> menit screen · belajar <?= (int)$record['study_minutes'] ?> menit
                    <?php elseif ($trackerType === 'activity'): ?>
                      <?= e($record['activity_type']) ?> · <?= (int)$record['duration_minutes'] ?> menit
                    <?php else: ?>
                      <?= e(ucfirst($record['meal_type'])) ?> · <?= e($record['food_description']) ?>
                    <?php endif; ?>
                  </td>
                  <td><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$record['id'] ?>"><button class="text-button" type="submit" data-confirm="Hapus catatan ini?">Hapus</button></form></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </article>
    </section>
  </main>
</div>
</body>
</html>
