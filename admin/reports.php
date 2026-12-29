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
        $reportId = filter_var($_POST['report_id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? '');
        $note = trim((string) ($_POST['note'] ?? ''));
        if (!$reportId || $reportId < 1 || strlen($note) > 2000 || !in_array($status, ['pending','in_review','in_progress','resolved'], true)) {
            $error = 'Status laporan atau catatan tidak valid.';
        } else {
            try {
                $pdo->beginTransaction();
                $statement = $pdo->prepare('UPDATE health_reports SET status=?,updated_at=CURRENT_TIMESTAMP WHERE id=?');
                $statement->execute([$status,$reportId]);
                if (!$statement->rowCount()) {
                    $check = $pdo->prepare('SELECT id FROM health_reports WHERE id=?');
                    $check->execute([$reportId]);
                    if (!$check->fetchColumn()) {
                        throw new InvalidArgumentException('Laporan tidak ditemukan.');
                    }
                }
                $pdo->prepare('INSERT INTO report_updates (report_id,admin_id,status,note) VALUES (?,?,?,?)')->execute([$reportId,(int)current_user()['id'],$status,$note ?: null]);
                $pdo->commit();
                log_activity($pdo,'update_health_report','health_report',$reportId);
                $message = 'Status laporan diperbarui.';
            } catch (InvalidArgumentException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Status laporan gagal diperbarui.';
            }
        }
    }
}
$reports = $pdo ? $pdo->query('SELECT id,category,description,photo_path,location_description,latitude,longitude,report_date,status FROM health_reports ORDER BY created_at DESC')->fetchAll() : [];
$dashboardRole='admin';
$activePage='reports';
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pelaporan | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body><div class="dashboard-shell"><?php require dirname(__DIR__).'/includes/dashboard-sidebar.php';?><main class="dashboard-main">
<header class="dashboard-head"><div><span class="eyebrow">Admin Studio · Campus Health Radar</span><h1>Health Reports</h1><p class="form-hint">Verifikasi laporan lingkungan. Halaman ini tidak mengakses mood atau jurnal personal.</p></div></header>
<?php if($message):?><div class="form-success" role="status"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="form-alert" role="alert"><?=e($error)?></div><?php endif;?>
<?php if(!$reports):?><section class="panel"><div class="empty-state">Belum ada laporan lingkungan.</div></section><?php else:?><section class="panel"><div class="table-scroll"><table class="data-table"><thead><tr><th>Kategori & detail</th><th>Lokasi</th><th>Tanggal</th><th>Status</th><th>Tindakan</th></tr></thead><tbody><?php foreach($reports as $report):?><tr><td><strong><?=e($report['category'])?></strong><details><summary class="text-button">Lihat detail</summary><p class="report-description"><?=e($report['description'])?></p><?php if($report['photo_path']):?><a class="text-button" href="../student/report-photo.php?id=<?= (int)$report['id']?>" target="_blank" rel="noopener">Buka foto laporan</a><?php endif;?></details></td><td><?=e($report['location_description']?:'-')?><?php if($report['latitude']!==null&&$report['longitude']!==null):?><br><small><?=e($report['latitude'])?>, <?=e($report['longitude'])?></small><?php endif;?></td><td><?=e($report['report_date'])?></td><td><span class="status-pill <?=e($report['status'])?>"><?=e(str_replace('_',' ',$report['status']))?></span></td><td><form method="post" class="report-form-grid"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="report_id" value="<?= (int)$report['id']?>"><select name="status" aria-label="Status laporan"><option value="pending" <?=$report['status']==='pending'?'selected':''?>>Pending</option><option value="in_review" <?=$report['status']==='in_review'?'selected':''?>>In Review</option><option value="in_progress" <?=$report['status']==='in_progress'?'selected':''?>>In Progress</option><option value="resolved" <?=$report['status']==='resolved'?'selected':''?>>Resolved</option></select><input name="note" maxlength="2000" placeholder="Catatan tindak lanjut"><button class="button button-small" type="submit">Update</button></form></td></tr><?php endforeach;?></tbody></table></div></section><?php endif;?>
</main></div></body></html>
