<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['admin', 'sales']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

validate_csrf_or_fail();
$pdo = db();

$leadId = sanitize_int($_POST['lead_id'] ?? null, 1);
$status = $_POST['status'] ?? null;
$notes = $_POST['notes'] ?? null;

if (!$leadId) {
    json_response(['ok' => false, 'error' => 'Invalid lead ID.'], 422);
}

$fields = [];
$params = [];

if ($status !== null) {
    $status = sanitize_enum((string)$status, ['New', 'Contacted', 'Test Drive Booked', 'Closed'], null);
    if ($status === null) {
        json_response(['ok' => false, 'error' => 'Invalid status.'], 422);
    }
    $fields[] = 'status = ?';
    $params[] = $status;
}

if ($notes !== null) {
    $notes = trim((string)$notes);
    if (mb_strlen($notes) > 5000) {
        json_response(['ok' => false, 'error' => 'Notes are too long.'], 422);
    }
    $fields[] = 'notes = ?';
    $params[] = $notes;
}

if (empty($fields)) {
    json_response(['ok' => false, 'error' => 'No changes provided.'], 422);
}

$params[] = $leadId;
$stmt = $pdo->prepare('UPDATE leads SET ' . implode(', ', $fields) . ' WHERE id = ?');
$stmt->execute($params);

$exists = $pdo->prepare('SELECT id, status, notes FROM leads WHERE id = ?');
$exists->execute([$leadId]);
$lead = $exists->fetch();
if (!$lead) {
    json_response(['ok' => false, 'error' => 'Lead not found.'], 404);
}

json_response(['ok' => true, 'message' => 'Lead updated.', 'lead' => $lead]);
