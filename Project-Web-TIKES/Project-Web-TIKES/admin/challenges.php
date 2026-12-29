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
        $action = (string) ($_POST['action'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if ($action === 'delete' && $id && $id > 0) {
                $statement = $pdo->prepare('DELETE FROM challenges WHERE id=?');
                $statement->execute([$id]);
                $message = $statement->rowCount() ? 'Quest dihapus.' : 'Quest tidak ditemukan.';
            } else {
                $title = trim((string) ($_POST['title'] ?? ''));
                $description = trim((string) ($_POST['description'] ?? ''));
                $category = trim((string) ($_POST['category'] ?? ''));
                $duration = filter_var($_POST['duration_days'] ?? null, FILTER_VALIDATE_INT);
                $points = filter_var($_POST['points'] ?? null, FILTER_VALIDATE_INT);
                $status = (string) ($_POST['status'] ?? '');
                if (!in_array($action, ['create','update'], true) || strlen($title) < 3 || strlen($title) > 150 || strlen($description) < 10 || strlen($category) < 2 || $duration === false || $duration < 1 || $duration > 365 || $points === false || $points < 0 || $points > 10000 || !in_array($status, ['draft','active','archived'], true)) {
                    $error = 'Periksa judul, deskripsi, durasi, poin, dan status quest.';
                } elseif ($action === 'create') {
                    $statement = $pdo->prepare('INSERT INTO challenges (title,description,category,duration_days,points,status) VALUES (?,?,?,?,?,?)');
                    $statement->execute([$title,$description,$category,$duration,$points,$status]);
                    log_activity($pdo, 'create_challenge', 'challenge', (int)$pdo->lastInsertId());
                    $message = 'Quest tersimpan.';
                } elseif ($id && $id > 0) {
                    $statement = $pdo->prepare('UPDATE challenges SET title=?,description=?,category=?,duration_days=?,points=?,status=?,updated_at=CURRENT_TIMESTAMP WHERE id=?');
                    $statement->execute([$title,$description,$category,$duration,$points,$status,$id]);
                    log_activity($pdo, 'update_challenge', 'challenge', $id);
                    $message = 'Quest diperbarui.';
                } else {
                    $error = 'Quest yang dipilih tidak valid.';
                }
            }
        } catch (PDOException $exception) {
            $error = 'Quest gagal disimpan.';
        }
    }
}
$challenges = $pdo ? $pdo->query('SELECT c.*,(SELECT COUNT(*) FROM challenge_participants cp WHERE cp.challenge_id=c.id) AS participants FROM challenges c ORDER BY c.created_at DESC')->fetchAll() : [];
$dashboardRole = 'admin';
$activePage = 'challenges';
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Quest Studio | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body><div class="dashboard-shell"><?php require dirname(__DIR__) . '/includes/dashboard-sidebar.php'; ?><main class="dashboard-main">
<header class="dashboard-head"><div><span class="eyebrow">Admin Studio</span><h1>Wellness Quest</h1></div></header><?php if($message):?><div class="form-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="form-alert"><?=e($error)?></div><?php endif;?>
<section class="panel-grid"><article class="panel"><h2>Buat quest</h2><form method="post" class="auth-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><label>Nama quest<input name="title" maxlength="150" required></label><label>Deskripsi<textarea name="description" rows="3" minlength="10" required></textarea></label><div class="form-grid-two"><label>Kategori<input name="category" maxlength="80" required></label><label>Durasi (hari)<input type="number" name="duration_days" min="1" max="365" value="7" required></label></div><div class="form-grid-two"><label>Poin<input type="number" name="points" min="0" max="10000" value="100" required></label><label>Status<select name="status"><option value="active">Aktif</option><option value="draft">Draft</option><option value="archived">Arsip</option></select></label></div><button class="button" type="submit">Simpan quest</button></form></article>
<article class="panel"><h2>Quest tersedia</h2><?php if(!$challenges):?><div class="empty-state">Belum ada quest.</div><?php else:?><div class="table-scroll"><table class="data-table"><thead><tr><th>Quest</th><th>Durasi</th><th>Partisipan</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($challenges as $challenge):?><tr><td><?=e($challenge['title'])?></td><td><?= (int)$challenge['duration_days']?> hari</td><td><?= (int)$challenge['participants']?></td><td><?=e($challenge['status'])?></td><td><details><summary class="text-button">Edit</summary><form method="post" class="auth-form compact-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$challenge['id']?>"><label>Judul<input name="title" value="<?=e($challenge['title'])?>" required></label><label>Deskripsi<textarea name="description" rows="3" required><?=e($challenge['description'])?></textarea></label><div class="form-grid-two"><label>Kategori<input name="category" value="<?=e($challenge['category'])?>" required></label><label>Hari<input type="number" name="duration_days" value="<?= (int)$challenge['duration_days']?>" min="1" max="365" required></label></div><div class="form-grid-two"><label>Poin<input type="number" name="points" value="<?= (int)$challenge['points']?>" min="0" max="10000" required></label><label>Status<select name="status"><?php foreach(['active','draft','archived'] as $status):?><option value="<?=$status?>" <?=$challenge['status']===$status?'selected':''?>><?=$status?></option><?php endforeach;?></select></label></div><button class="button button-small" type="submit">Simpan</button></form><form method="post" class="delete-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$challenge['id']?>"><button class="text-button danger-text" type="submit" data-confirm="Hapus quest dan seluruh data partisipasinya?">Hapus quest</button></form></details></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></article></section>
</main></div></body></html>
