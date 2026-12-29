<?php

declare(strict_types=1);

function current_user(): array|null
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect('../login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== $role) {
        http_response_code(403);
        $currentRole = (string) (current_user()['role'] ?? '');
        $currentRoleLabel = $currentRole === 'admin' ? 'administrator' : 'mahasiswa';
        $requiredRoleLabel = $role === 'admin' ? 'administrator' : 'mahasiswa';
        $dashboard = $currentRole === 'admin' ? '../admin/dashboard.php' : '../student/dashboard.php';

        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Akses tidak sesuai | CampusWell</title><link rel="stylesheet" href="../assets/css/app.css"></head>';
        echo '<body class="access-denied-page"><main class="access-denied-card"><span class="eyebrow">CampusWell · ruang personal</span><div class="access-denied-icon" aria-hidden="true">↗</div><h1>Halaman ini untuk ' . e($requiredRoleLabel) . '</h1><p>Anda masuk sebagai ' . e($currentRoleLabel) . '. Akun dan data Anda tetap aman; buka dashboard yang sesuai dengan peran ini.</p><a class="button" href="' . e($dashboard) . '">Kembali ke dashboard</a><a class="access-denied-signout" href="../logout.php">Keluar dan ganti akun</a></main></body></html>';
        exit;
    }
}

function log_activity(PDO|null $pdo, string $action, string|null $entityType = null, int|null $entityId = null): void
{
    if (!$pdo) {
        return;
    }
    $user = current_user();
    $statement = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, ip_address) VALUES (?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $user['id'] ?? null,
        $action,
        $entityType,
        $entityId,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}
