<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/utils.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

try {
    $pdo = db();

    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrf_validate(is_string($token) ? $token : null)) {
        json_response(['ok' => false, 'error' => 'Security check failed. Please refresh the page and try again.'], 419);
    }

    $type = trim((string)($_POST['type'] ?? 'Inquiry'));
    $allowedTypes = ['Inquiry', 'Test Drive', 'Trade-In', 'Service'];
    if (!in_array($type, $allowedTypes, true)) {
        json_response(['ok' => false, 'error' => 'Invalid request type.'], 422);
    }

    $vehicleId = sanitize_int($_POST['vehicle_id'] ?? null, 1);
    $customerName = trim((string)($_POST['customer_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $preferredDate = normalize_date($_POST['preferred_date'] ?? null);
    $message = trim((string)($_POST['message'] ?? ''));
    $tradeInDetails = trim((string)($_POST['trade_in_details'] ?? ''));

    $errors = [];
    if ($customerName === '' || mb_strlen($customerName) < 2) $errors['customer_name'] = 'Please enter your full name.';
    if ($phone === '' || !is_valid_phone($phone)) $errors['phone'] = 'Please enter a valid phone number.';
    if ($email !== '' && !is_valid_email($email)) $errors['email'] = 'Please enter a valid email address.';
    if (mb_strlen($message) > 2000) $errors['message'] = 'Message is too long.';
    if (mb_strlen($tradeInDetails) > 4000) $errors['trade_in_details'] = 'Trade-in details are too long.';

    if ($type === 'Test Drive') {
        if ($preferredDate === null) $errors['preferred_date'] = 'Please select a preferred test drive date.';
        if ($vehicleId === null) $errors['vehicle_id'] = 'A vehicle is required for a test drive booking.';
    }
    if ($type === 'Service') {
        if ($preferredDate === null) $errors['preferred_date'] = 'Please select a preferred service date.';
        $serviceType = trim((string)($_POST['service_type'] ?? ''));
        $vehicleDetails = trim((string)($_POST['vehicle_details'] ?? ''));
        $mileage = trim((string)($_POST['mileage_km'] ?? ''));
        $parts = [];
        if ($serviceType !== '') $parts[] = 'Service type: ' . $serviceType;
        if ($vehicleDetails !== '') $parts[] = 'Vehicle: ' . $vehicleDetails;
        if ($mileage !== '') $parts[] = 'Mileage: ' . $mileage . ' km';
        if ($message !== '') $parts[] = 'Notes: ' . $message;
        $message = implode("\n", $parts);
        if ($serviceType === '') $errors['service_type'] = 'Please select a service type.';
        if ($vehicleDetails === '') $errors['vehicle_details'] = 'Please enter your vehicle details.';
    }
    if ($type === 'Trade-In') {
        $tradeMake = trim((string)($_POST['trade_make'] ?? ''));
        $tradeModel = trim((string)($_POST['trade_model'] ?? ''));
        $tradeYear = trim((string)($_POST['trade_year'] ?? ''));
        $tradeMileage = trim((string)($_POST['trade_mileage_km'] ?? ''));
        $tradeCondition = trim((string)($_POST['trade_condition'] ?? ''));
        $tradeOwnership = trim((string)($_POST['trade_ownership'] ?? ''));
        $parts = [];
        if ($tradeMake !== '') $parts[] = 'Make: ' . $tradeMake;
        if ($tradeModel !== '') $parts[] = 'Model: ' . $tradeModel;
        if ($tradeYear !== '') $parts[] = 'Year: ' . $tradeYear;
        if ($tradeMileage !== '') $parts[] = 'Mileage: ' . $tradeMileage . ' km';
        if ($tradeCondition !== '') $parts[] = 'Condition: ' . $tradeCondition;
        if ($tradeOwnership !== '') $parts[] = 'Ownership/CR: ' . $tradeOwnership;
        if ($tradeInDetails !== '') $parts[] = 'Notes: ' . $tradeInDetails;
        $tradeInDetails = implode("\n", $parts);
        if ($tradeMake === '') $errors['trade_make'] = 'Please enter the make.';
        if ($tradeModel === '') $errors['trade_model'] = 'Please enter the model.';
        if ($tradeYear === '' || !ctype_digit($tradeYear) || (int)$tradeYear < 1980 || (int)$tradeYear > ((int)date('Y') + 1)) {
            $errors['trade_year'] = 'Please enter a valid year.';
        }
    }
    if ($type === 'Inquiry' && $message === '') {
        $errors['message'] = 'Please enter your message.';
    }

    // Validate vehicle exists if provided
    if ($vehicleId !== null) {
        $vStmt = $pdo->prepare('SELECT id FROM vehicles WHERE id = ?');
        $vStmt->execute([$vehicleId]);
        if (!$vStmt->fetch()) {
            $vehicleId = null;
            if ($type === 'Test Drive') $errors['vehicle_id'] = 'Selected vehicle was not found.';
        }
    }

    // Trade-in photo upload (optional)
    $uploadedPath = null;
    if ($type === 'Trade-In' && isset($_FILES['trade_in_photo']) && is_array($_FILES['trade_in_photo']) && (int)$_FILES['trade_in_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = store_uploaded_image($_FILES['trade_in_photo']);
        if (!$upload['ok']) {
            $errors['trade_in_photo'] = $upload['error'];
        } else {
            $uploadedPath = $upload['path'];
            $tradeInDetails .= ($tradeInDetails !== '' ? "\n" : '') . 'Photo: ' . $uploadedPath;
        }
    }

    if (!empty($errors)) {
        json_response(['ok' => false, 'error' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);
    }

    $stmt = $pdo->prepare('INSERT INTO leads (vehicle_id, type, customer_name, phone, email, preferred_date, trade_in_details, message, status, notes, created_at)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $vehicleId,
        $type,
        $customerName,
        $phone,
        $email !== '' ? $email : null,
        $preferredDate,
        $tradeInDetails !== '' ? $tradeInDetails : null,
        $message !== '' ? $message : null,
        $type === 'Test Drive' ? 'New' : 'New',
        '',
        date('Y-m-d H:i:s'),
    ]);

    $leadId = (int)$pdo->lastInsertId();
    $successMessages = [
        'Inquiry' => 'Your inquiry has been sent. Our team will contact you soon.',
        'Test Drive' => 'Your test drive request has been received. We will confirm your booking shortly.',
        'Trade-In' => 'Your trade-in valuation request has been submitted. We will get back to you with an estimate.',
        'Service' => 'Your service booking request has been received. We will confirm the appointment soon.',
    ];

    json_response([
        'ok' => true,
        'message' => $successMessages[$type] ?? 'Request submitted successfully.',
        'lead_id' => $leadId,
    ]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Could not submit your request right now. Please try again.'], 500);
}
