<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['admin', 'sales']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

validate_csrf_or_fail();
$pdo = db();
$vehicleId = sanitize_int($_POST['vehicle_id'] ?? null, 1);
if (!$vehicleId) {
    json_response(['ok' => false, 'error' => 'Invalid vehicle ID.'], 422);
}

// Fetch images to delete files
$imgStmt = $pdo->prepare('SELECT file_path FROM vehicle_images WHERE vehicle_id = ?');
$imgStmt->execute([$vehicleId]);
$images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->prepare('DELETE FROM vehicles WHERE id = ?');
$stmt->execute([$vehicleId]);

if ($stmt->rowCount() < 1) {
    json_response(['ok' => false, 'error' => 'Vehicle not found.'], 404);
}

foreach ($images as $path) {
    if (is_string($path) && str_starts_with($path, '/uploads/vehicles/')) {
        $full = BASE_PATH . $path;
        $real = realpath($full);
        $uploadsReal = realpath(UPLOAD_VEHICLE_DIR);
        if ($real && $uploadsReal && str_starts_with(strtolower($real), strtolower($uploadsReal))) {
            @unlink($real);
        }
    }
}

json_response(['ok' => true, 'message' => 'Vehicle deleted.']);
