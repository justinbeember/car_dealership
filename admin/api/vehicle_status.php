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
$status = sanitize_enum($_POST['status'] ?? null, ['Available', 'Reserved', 'Sold'], null);

if (!$vehicleId || !$status) {
    json_response(['ok' => false, 'error' => 'Invalid vehicle or status.'], 422);
}

$stmt = $pdo->prepare('UPDATE vehicles SET status = ? WHERE id = ?');
$stmt->execute([$status, $vehicleId]);

if ($stmt->rowCount() < 1) {
    // Could be same status or not found; confirm existence
    $exists = $pdo->prepare('SELECT id FROM vehicles WHERE id = ?');
    $exists->execute([$vehicleId]);
    if (!$exists->fetch()) {
        json_response(['ok' => false, 'error' => 'Vehicle not found.'], 404);
    }
}

json_response(['ok' => true, 'message' => 'Vehicle status updated.', 'status' => $status]);
