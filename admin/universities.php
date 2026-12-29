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
        $name = trim((string) ($_POST['name'] ?? ''));
        $city = trim((string) ($_POST['city'] ?? ''));
        $province = trim((string) ($_POST['province'] ?? ''));
        $regionId = filter_var($_POST['region_id'] ?? null, FILTER_VALIDATE_INT);

        try {
            if ($action === 'delete' && $id && $id > 0) {
                $statement = $pdo->prepare('DELETE FROM universities WHERE id=?');
                $statement->execute([$id]);
                $message = $statement->rowCount() ? 'Universitas dihapus; profil pengguna tetap tersimpan.' : 'Universitas tidak ditemukan.';
            } elseif (in_array($action, ['create', 'update'], true) && strlen($name) >= 3 && strlen($city) >= 2 && strlen($province) >= 2) {
                if ($action === 'create') {
                    $statement = $pdo->prepare('INSERT INTO universities (region_id,name,city,province) VALUES (?,?,?,?)');
                    $statement->execute([$regionId ?: null, $name, $city, $province]);
                    log_activity($pdo, 'create_university', 'university', (int)$pdo->lastInsertId());
                } elseif ($id && $id > 0) {
                    $statement = $pdo->prepare('UPDATE universities SET region_id=?,name=?,city=?,province=?,updated_at=CURRENT_TIMESTAMP WHERE id=?');
                    $statement->execute([$regionId ?: null, $name, $city, $province, $id]);
                    log_activity($pdo, 'update_university', 'university', $id);
                } else {
                    throw new InvalidArgumentException('Universitas yang dipilih tidak valid.');
                }
                $message = 'Data universitas tersimpan.';
            } else {
                $error = 'Isi nama, kota, dan provinsi dengan benar.';
            }
        } catch (PDOException $exception) {
            $error = 'Data universitas gagal disimpan. Nama mungkin sudah digunakan.';
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        }
    }
}
$regions = $pdo ? $pdo->query('SELECT id,name,province FROM regions ORDER BY province,name')->fetchAll() : [];
$universities = $pdo ? $pdo->query('SELECT un.*,r.name AS region_name,(SELECT COUNT(*) FROM users u WHERE u.university_id=un.id) AS student_count FROM universities un LEFT JOIN regions r ON r.id=un.region_id ORDER BY un.province,un.name')->fetchAll() : [];
$dashboardRole = 'admin';
$activePage = 'universities';
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Universitas | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body><div class="dashboard-shell"><?php require dirname(__DIR__) . '/includes/dashboard-sidebar.php'; ?><main class="dashboard-main">
<header class="dashboard-head"><div><span class="eyebrow">Admin Studio</span><h1>Universitas & Wilayah</h1><p class="form-hint">Daftar institusi dipakai untuk profil dan statistik agregat.</p></div></header>
<?php if($message):?><div class="form-success" role="status"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="form-alert" role="alert"><?=e($error)?></div><?php endif;?>
<section class="panel-grid">
<article class="panel"><h2>Tambah universitas</h2><form method="post" class="auth-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><label>Nama universitas<input name="name" maxlength="150" required></label><label>Kota<input name="city" maxlength="100" required></label><label>Provinsi<input name="province" maxlength="100" required></label><label>Wilayah<select name="region_id"><option value="">Tanpa wilayah</option><?php foreach($regions as $region):?><option value="<?= (int)$region['id']?>"><?=e($region['name'].' · '.$region['province'])?></option><?php endforeach;?></select></label><button class="button" type="submit">Tambah universitas</button></form></article>
<article class="panel"><h2>Direktori universitas</h2><?php if(!$universities):?><div class="empty-state">Belum ada universitas.</div><?php else:?><div class="table-scroll"><table class="data-table"><thead><tr><th>Institusi</th><th>Kota / provinsi</th><th>Pengguna</th><th>Perubahan</th></tr></thead><tbody><?php foreach($universities as $university):?><tr><td><?=e($university['name'])?></td><td><?=e($university['city'].' · '.$university['province'])?></td><td><?= (int)$university['student_count']?></td><td><details><summary class="text-button">Edit</summary><form method="post" class="auth-form compact-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$university['id']?>"><label>Nama<input name="name" value="<?=e($university['name'])?>" required></label><label>Kota<input name="city" value="<?=e($university['city'])?>" required></label><label>Provinsi<input name="province" value="<?=e($university['province'])?>" required></label><button class="button button-small" type="submit">Simpan</button></form><form method="post" class="delete-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$university['id']?>"><button type="submit" class="text-button danger-text" data-confirm="Hapus universitas ini? Profil mahasiswa tetap ada, tetapi afiliasinya dikosongkan.">Hapus</button></form></details></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></article>
</section></main></div></body></html>
