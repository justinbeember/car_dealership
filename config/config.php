<?php
declare(strict_types=1);

define('APP_NAME', 'Apex Auto Sri Lanka');
define('BASE_PATH', dirname(__DIR__));
define('DB_PATH', BASE_PATH . '/config/database.sqlite');
define('UPLOAD_VEHICLE_DIR', BASE_PATH . '/uploads/vehicles');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
]);

// Detect base URL for subfolder (e.g. /car_dealership) or vhost-root deployments.
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$appRoot = str_replace('\\', '/', realpath(BASE_PATH) ?: '');
$baseUrl = '';
if ($docRoot !== '' && $appRoot !== '') {
    $docRootNorm = strtolower(rtrim($docRoot, '/'));
    $appRootNorm = strtolower($appRoot);
    if (str_starts_with($appRootNorm, $docRootNorm)) {
        $baseUrl = substr($appRoot, strlen(rtrim($docRoot, '/')));
    }
}
$baseUrl = '/' . trim(str_replace('\\', '/', (string)$baseUrl), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
define('BASE_URL', $baseUrl);
define('UPLOAD_VEHICLE_URL', BASE_URL . '/uploads/vehicles');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL !== '' ? BASE_URL : '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('apexauto_sid');
    session_start();
}

date_default_timezone_set('Asia/Colombo');
