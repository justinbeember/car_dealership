<?php
declare(strict_types=1);

/**
 * Manual/CLI initializer for the dealership database.
 * The app also auto-initializes on first run via config/database.php.
 */
require_once __DIR__ . '/config/database.php';

$pdo = db();
$journal = $pdo->query('PRAGMA journal_mode;')->fetchColumn();
$fk = $pdo->query('PRAGMA foreign_keys;')->fetchColumn();
$users = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$vehicles = (int)$pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn();
$images = (int)$pdo->query('SELECT COUNT(*) FROM vehicle_images')->fetchColumn();
$leads = (int)$pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn();

$message = "Database initialized successfully." . PHP_EOL
    . "Path: " . DB_PATH . PHP_EOL
    . "Journal mode: " . $journal . PHP_EOL
    . "Foreign keys: " . $fk . PHP_EOL
    . "Users: {$users}, Vehicles: {$vehicles}, Images: {$images}, Leads: {$leads}" . PHP_EOL;

if (PHP_SAPI === 'cli') {
    echo $message;
    exit(0);
}

header('Content-Type: text/plain; charset=utf-8');
echo $message;
