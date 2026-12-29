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
        $mood = max(1, min(5, (int) ($_POST['mood_score'] ?? 3)));
        $stress = max(1, min(5, (int) ($_POST['stress_level'] ?? 3)));
        $journal = trim((string) ($_POST['private_journal'] ?? ''));
        try {
            $statement = $pdo->prepare(
                'INSERT INTO mood_records (user_id, mood_date, mood_score, stress_level, private_journal)
                 VALUES (?, CURDATE(), ?, ?, ?)
                 ON DUPLICATE KEY UPDATE mood_score=VALUES(mood_score), stress_level=VALUES(stress_level),
                 private_journal=VALUES(private_journal), updated_at=CURRENT_TIMESTAMP'
            );
            $statement->execute([$userId, $mood, $stress, $journal]);
            $message = 'Mood check-in privat berhasil disimpan.';
        } catch (PDOException $exception) {
            $error = 'Mood check-in gagal disimpan.';
        }
    }
}
$record = null;
if ($pdo) {
    $statement = $pdo->prepare('SELECT * FROM mood_records WHERE user_id=? AND mood_date=CURDATE()');
    $statement->execute([$userId]);
    $record = $statement->fetch();
}
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>MindSpace | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body><div class="dashboard-shell">
<?php $dashboardRole = 'student'; $activePage = 'mindspace'; require dirname(__DIR__) . '/includes/dashboard-sidebar.php'; ?>
<main class="dashboard-main"><header class="dashboard-head"><div><span class="eyebrow">Private journal</span><h1>MindSpace</h1></div></header>
<?php if ($message): ?><div class="form-success"><?= e($message) ?></div><?php endif; ?><?php if ($error): ?><div class="form-alert"><?= e($error) ?></div><?php endif; ?>
<section class="panel-grid"><article class="panel"><h2>Bagaimana keadaanmu hari ini?</h2><form method="post" class="auth-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Skor mood<select name="mood_score"><?php for($i=1;$i<=5;$i++):?><option value="<?= $i ?>" <?= (int)($record['mood_score']??3)===$i?'selected':'' ?>><?= $i ?> / 5</option><?php endfor;?></select></label><label>Level stres<select name="stress_level"><?php for($i=1;$i<=5;$i++):?><option value="<?= $i ?>" <?= (int)($record['stress_level']??3)===$i?'selected':'' ?>><?= $i ?> / 5</option><?php endfor;?></select></label><label>Jurnal pribadi<textarea name="private_journal" rows="8"><?= e($record['private_journal']??'') ?></textarea></label><button class="button" type="submit">Simpan secara privat</button></form></article><article class="panel"><h2>Catatan penting</h2><p style="color:var(--muted);line-height:1.8">Mood tracker tidak memberikan diagnosis medis atau psikologis. Jurnal ini bersifat privat dan tidak dapat dibaca oleh administrator.</p></article></section>
</main></div></body></html>
