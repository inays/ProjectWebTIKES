<?php

declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_login();

$reportId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$reportId || $reportId < 1 || !$pdo) {
    http_response_code(404);
    exit;
}
$query = current_user()['role'] === 'admin'
    ? 'SELECT photo_path FROM health_reports WHERE id=?'
    : 'SELECT photo_path FROM health_reports WHERE id=? AND user_id=?';
$statement = $pdo->prepare($query);
$statement->execute(current_user()['role'] === 'admin' ? [$reportId] : [$reportId, (int)current_user()['id']]);
$fileName = $statement->fetchColumn();
if (!$fileName || !preg_match('/\A[a-f0-9]{48}\.(?:jpg|png|webp)\z/', $fileName)) {
    http_response_code(404);
    exit;
}
$path = dirname(__DIR__) . '/storage/app/private/reports/' . $fileName;
if (!is_file($path)) {
    http_response_code(404);
    exit;
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(415);
    exit;
}
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
header('Content-Length: ' . filesize($path));
readfile($path);
