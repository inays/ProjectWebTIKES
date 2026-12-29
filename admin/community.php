<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$period = (string) ($_GET['period'] ?? 'week');
$days = $period === 'month' ? 30 : 7;
$province = trim((string) ($_GET['province'] ?? ''));
$universities = $pdo ? $pdo->query("SELECT DISTINCT province FROM universities ORDER BY province")->fetchAll(PDO::FETCH_COLUMN) : [];
$communityRows = [];
if ($pdo) {
    $sql = "SELECT un.name AS university,un.province,COUNT(DISTINCT wc.user_id) AS respondents,COUNT(wc.id) AS checkins,ROUND(AVG(wc.water_ml)) AS avg_water_ml
            FROM wellness_checkins wc JOIN users u ON u.id=wc.user_id AND u.role='student'
            JOIN universities un ON un.id=u.university_id
            WHERE wc.checkin_date>=DATE_SUB(CURDATE(),INTERVAL {$days} DAY)";
    $params = [];
    if ($province !== '' && in_array($province, $universities, true)) {
        $sql .= ' AND un.province=?';
        $params[] = $province;
    }
    $sql .= ' GROUP BY un.id,un.name,un.province HAVING COUNT(DISTINCT wc.user_id)>=5 ORDER BY checkins DESC';
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $communityRows = $statement->fetchAll();
}
$dashboardRole='admin';
$activePage='community';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Community Insights | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head><body><div class="dashboard-shell"><?php require dirname(__DIR__).'/includes/dashboard-sidebar.php';?><main class="dashboard-main">
<header class="dashboard-head"><div><span class="eyebrow">Admin Studio · Privacy-safe</span><h1>Community Insights</h1><p class="form-hint">Hanya statistik check-in agregat; jurnal dan mood detail tidak pernah ditampilkan.</p></div></header>
<form method="get" class="library-filter"><label class="sr-only" for="community-period">Periode</label><select name="period" id="community-period"><option value="week" <?=$period==='week'?'selected':''?>>7 hari terakhir</option><option value="month" <?=$period==='month'?'selected':''?>>30 hari terakhir</option></select><label class="sr-only" for="community-province">Provinsi</label><select name="province" id="community-province"><option value="">Semua provinsi</option><?php foreach($universities as $item):?><option value="<?=e($item)?>" <?=$province===$item?'selected':''?>><?=e($item)?></option><?php endforeach;?></select><button class="button button-small" type="submit">Terapkan filter</button></form>
<section class="panel"><h2>Ringkasan check-in per universitas</h2><?php if(!$communityRows):?><div class="empty-state"><div><span class="empty-icon" aria-hidden="true">◌</span>Belum ada kelompok yang memenuhi ambang privasi lima mahasiswa unik pada periode ini. Tidak ada statistik individual yang ditampilkan.</div></div><?php else:?><div class="table-scroll"><table class="data-table"><thead><tr><th>Universitas</th><th>Provinsi</th><th>Mahasiswa</th><th>Check-in</th><th>Rata-rata konsumsi air tercatat</th></tr></thead><tbody><?php foreach($communityRows as $row):?><tr><td><?=e($row['university'])?></td><td><?=e($row['province'])?></td><td><?= (int)$row['respondents']?></td><td><?= (int)$row['checkins']?></td><td><?= (int)$row['avg_water_ml']?> ml</td></tr><?php endforeach;?></tbody></table></div><p class="form-hint">Rata-rata hanya dihitung dari entri check-in di grup yang lolos ambang minimal lima responden.</p><?php endif;?></section>
</main></div></body></html>
