<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$logs = $pdo ? $pdo->query('SELECT al.action,al.entity_type,al.entity_id,al.created_at,u.name AS actor FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id ORDER BY al.created_at DESC LIMIT 100')->fetchAll() : [];
$dashboardRole='admin';
$activePage='audit';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Audit Log | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head><body><div class="dashboard-shell"><?php require dirname(__DIR__).'/includes/dashboard-sidebar.php';?><main class="dashboard-main">
<header class="dashboard-head"><div><span class="eyebrow">Admin Studio · Activity</span><h1>Audit Log</h1><p class="form-hint">Catatan aktivitas sistem. Tidak mencatat isi jurnal atau detail mood.</p></div></header>
<section class="panel"><h2>Aktivitas terbaru</h2><?php if(!$logs):?><div class="empty-state">Belum ada aktivitas tercatat.</div><?php else:?><div class="table-scroll"><table class="data-table"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Referensi</th></tr></thead><tbody><?php foreach($logs as $log):?><tr><td><?=e($log['created_at'])?></td><td><?=e($log['actor']??'Sistem')?></td><td><?=e(str_replace('_',' ',$log['action']))?></td><td><?=e($log['entity_type']?($log['entity_type'].' #'.$log['entity_id']):'—')?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
</main></div></body></html>
