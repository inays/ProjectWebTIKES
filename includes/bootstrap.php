<?php

declare(strict_types=1);

session_start();

$config = require dirname(__DIR__) . '/config/database.native.php';
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $config['host'],
    $config['port'],
    $config['name'],
    $config['charset']
);

try {
    $pdo = new PDO($dsn, $config['user'], $config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    $pdo = null;
    $databaseError = 'Database belum tersedia. Import database/campuswell_db.sql ke MySQL Laragon.';
}

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';
