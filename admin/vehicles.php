<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'sales']);
$pdo = db();

$errors = [];
$saveSuccess = null;
$importReport = $_SESSION['csv_import_report'] ?? null;
unset($_SESSION['csv_import_report']);

function vehicle_form_defaults(): array {
    return [
        'id' => '',
        'title' => '',
        'make' => '',
        'model' => '',
        'manufacture_year' => '',
        'registration_year' => '',
        'condition' => 'Used',
        'body_type' => 'Sedan',
        'fuel_type' => 'Petrol',
        'transmission' => 'Automatic',
        'engine_cc' => '',
        'mileage_km' => '',
        'price_lkr' => '',
        'status' => 'Available',
        'cr_status' => '',
        'features_text' => '',
        'description' => '',
    ];
}

function normalize_vehicle_payload(array $src): array {
    $v = vehicle_form_defaults();
    foreach ($v as $k => $_) {
        if (isset($src[$k])) $v[$k] = is_string($src[$k]) ? trim($src[$k]) : $src[$k];
    }
    $v['id'] = $v['id'] !== '' ? (string)(int)$v['id'] : '';
    return $v;
}

function validate_vehicle_payload(array $v, PDO $pdo): array {
    $errors = [];
    $allowedCondition = ['Brand New','Reconditioned','Used'];
    $allowedBody = ['SUV','Sedan','Hatchback','Hybrid','Kei/Mini','Pickup','Van','Coupe','Wagon'];
    $allowedFuel = ['Petrol','Diesel','Hybrid','Plug-in Hybrid','Electric'];
    $allowedTrans = ['Automatic','Manual','Tiptronic','CVT'];
    $allowedStatus = ['Available','Reserved','Sold'];

    if ($v['title'] === '' || mb_strlen($v['title']) < 3) $errors['title'] = 'Title is required (min 3 characters).';
    if ($v['make'] === '') $errors['make'] = 'Make is required.';
    if ($v['model'] === '') $errors['model'] = 'Model is required.';
    $year = (int)$v['manufacture_year'];
    $curMax = (int)date('Y') + 1;
    if ($v['manufacture_year'] === '' || !ctype_digit((string)$v['manufacture_year']) || $year < 1980 || $year > $curMax) $errors['manufacture_year'] = 'Enter a valid manufacture year.';
    if ($v['registration_year'] !== '') {
        $ry = (int)$v['registration_year'];
        if (!ctype_digit((string)$v['registration_year']) || $ry < 1980 || $ry > $curMax + 1) $errors['registration_year'] = 'Enter a valid registration year.';
    }
    if (!in_array($v['condition'], $allowedCondition, true)) $errors['condition'] = 'Invalid condition.';
    if ($v['body_type'] === '') $errors['body_type'] = 'Body type is required.';
    if (!in_array($v['fuel_type'], $allowedFuel, true)) $errors['fuel_type'] = 'Invalid fuel type.';
    if (!in_array($v['transmission'], $allowedTrans, true)) $errors['transmission'] = 'Invalid transmission.';
    if ($v['mileage_km'] === '' || !is_numeric($v['mileage_km']) || (int)$v['mileage_km'] < 0) $errors['mileage_km'] = 'Enter a valid mileage (km).';
    if ($v['price_lkr'] === '' || !is_numeric($v['price_lkr']) || (int)$v['price_lkr'] <= 0) $errors['price_lkr'] = 'Enter a valid price in LKR.';
    if (!in_array($v['status'], $allowedStatus, true)) $errors['status'] = 'Invalid status.';
    if ($v['engine_cc'] !== '' && (!is_numeric($v['engine_cc']) || (int)$v['engine_cc'] < 0)) $errors['engine_cc'] = 'Enter a valid engine capacity.';
    if (mb_strlen($v['description']) > 5000) $errors['description'] = 'Description is too long.';

    // slug uniqueness check based on title
    $baseSlug = slugify($v['title']);
    $slug = $baseSlug;
    $id = $v['id'] !== '' ? (int)$v['id'] : 0;
    $n = 2;
    while (true) {
        $stmt = $pdo->prepare('SELECT id FROM vehicles WHERE slug = ? AND id != ? LIMIT 1');
        $stmt->execute([$slug, $id]);
        if (!$stmt->fetch()) break;
        $slug = $baseSlug . '-' . $n;
        $n++;
        if ($n > 100) { $slug = $baseSlug . '-' . bin2hex(random_bytes(2)); break; }
    }
    $v['_slug'] = $slug;
    return [$errors, $v];
}

function save_vehicle(PDO $pdo, array $v): int {
    $features = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|,/', (string)$v['features_text'])), fn($x) => $x !== ''));
    $payload = [
        ':slug' => $v['_slug'],
        ':title' => $v['title'],
        ':make' => $v['make'],
        ':model' => $v['model'],
        ':manufacture_year' => (int)$v['manufacture_year'],
        ':registration_year' => $v['registration_year'] !== '' ? (int)$v['registration_year'] : null,
        ':condition' => $v['condition'],
        ':body_type' => $v['body_type'],
        ':fuel_type' => $v['fuel_type'],
        ':transmission' => $v['transmission'],
        ':engine_cc' => $v['engine_cc'] !== '' ? (int)$v['engine_cc'] : null,
        ':mileage_km' => (int)$v['mileage_km'],
        ':price_lkr' => (int)$v['price_lkr'],
        ':status' => $v['status'],
        ':cr_status' => $v['cr_status'] !== '' ? $v['cr_status'] : null,
        ':features_json' => json_encode($features, JSON_UNESCAPED_UNICODE),
        ':description' => $v['description'],
    ];

    if ($v['id'] !== '') {
        $payload[':id'] = (int)$v['id'];
        $sql = 'UPDATE vehicles SET slug=:slug,title=:title,make=:make,model=:model,manufacture_year=:manufacture_year,registration_year=:registration_year,condition=:condition,body_type=:body_type,fuel_type=:fuel_type,transmission=:transmission,engine_cc=:engine_cc,mileage_km=:mileage_km,price_lkr=:price_lkr,status=:status,cr_status=:cr_status,features_json=:features_json,description=:description WHERE id=:id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($payload);
        return (int)$v['id'];
    }

    $sql = 'INSERT INTO vehicles (slug,title,make,model,manufacture_year,registration_year,condition,body_type,fuel_type,transmission,engine_cc,mileage_km,price_lkr,status,cr_status,features_json,description,created_at)
            VALUES (:slug,:title,:make,:model,:manufacture_year,:registration_year,:condition,:body_type,:fuel_type,:transmission,:engine_cc,:mileage_km,:price_lkr,:status,:cr_status,:features_json,:description,:created_at)';
    $payload[':created_at'] = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($payload);
    return (int)$pdo->lastInsertId();
}

// Handle create/update
if (is_post() && (($_POST['action'] ?? '') === 'save_vehicle')) {
    validate_csrf_or_fail();
    $form = normalize_vehicle_payload($_POST);
    [$errors, $validated] = validate_vehicle_payload($form, $pdo);
    if (empty($errors)) {
        $savedId = save_vehicle($pdo, $validated);

        // Optional image uploads on save
        if (!empty($_FILES['new_images']) && is_array($_FILES['new_images']['name'])) {
            $count = count($_FILES['new_images']['name']);
            // determine starting sort order
            $sortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM vehicle_images WHERE vehicle_id = ?');
            $sortStmt->execute([$savedId]);
            $sort = (int)$sortStmt->fetchColumn() + 1;
            $hasPrimaryStmt = $pdo->prepare('SELECT COUNT(*) FROM vehicle_images WHERE vehicle_id = ? AND is_primary = 1');
            $hasPrimaryStmt->execute([$savedId]);
            $hasPrimary = (int)$hasPrimaryStmt->fetchColumn() > 0;
            for ($i = 0; $i < $count; $i++) {
                if (($_FILES['new_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $file = [
                    'name' => $_FILES['new_images']['name'][$i],
                    'type' => $_FILES['new_images']['type'][$i],
                    'tmp_name' => $_FILES['new_images']['tmp_name'][$i],
                    'error' => $_FILES['new_images']['error'][$i],
                    'size' => $_FILES['new_images']['size'][$i],
                ];
                $upload = store_uploaded_image($file);
                if ($upload['ok']) {
                    $ins = $pdo->prepare('INSERT INTO vehicle_images (vehicle_id, file_path, is_primary, sort_order, created_at) VALUES (?, ?, ?, ?, ?)');
                    $ins->execute([$savedId, $upload['path'], (!$hasPrimary && $i === 0) ? 1 : 0, $sort++ , date('Y-m-d H:i:s')]);
                    $hasPrimary = $hasPrimary || $i === 0;
                } else {
                    $errors['new_images'] = ($errors['new_images'] ?? '') . ($upload['error'] . ' ');
                }
            }
        }

        if (empty($errors)) {
            set_flash('success', $form['id'] !== '' ? 'Vehicle updated successfully.' : 'Vehicle created successfully.');
            redirect(u('/admin/vehicles.php?edit=' . $savedId));
        }
        // If image upload errors occurred after save, fall through to show form with errors
        $editId = $savedId;
    }
}

// Handle image actions (set primary / delete)
if (is_post() && (($_POST['action'] ?? '') === 'image_action')) {
    validate_csrf_or_fail();
    $imageId = sanitize_int($_POST['image_id'] ?? null, 1);
    $vehicleId = sanitize_int($_POST['vehicle_id'] ?? null, 1);
    $op = (string)($_POST['op'] ?? '');
    if ($imageId && $vehicleId) {
        $imgStmt = $pdo->prepare('SELECT * FROM vehicle_images WHERE id = ? AND vehicle_id = ?');
        $imgStmt->execute([$imageId, $vehicleId]);
        $img = $imgStmt->fetch();
        if ($img) {
            if ($op === 'make_primary') {
                $pdo->prepare('UPDATE vehicle_images SET is_primary = 0 WHERE vehicle_id = ?')->execute([$vehicleId]);
                $pdo->prepare('UPDATE vehicle_images SET is_primary = 1 WHERE id = ? AND vehicle_id = ?')->execute([$imageId, $vehicleId]);
                set_flash('success', 'Primary image updated.');
            } elseif ($op === 'delete') {
                $pdo->prepare('DELETE FROM vehicle_images WHERE id = ? AND vehicle_id = ?')->execute([$imageId, $vehicleId]);
                if (is_string($img['file_path']) && str_starts_with($img['file_path'], '/uploads/vehicles/')) {
                    $full = BASE_PATH . $img['file_path'];
                    $real = realpath($full);
                    $uploadsReal = realpath(UPLOAD_VEHICLE_DIR);
                    if ($real && $uploadsReal && str_starts_with(strtolower($real), strtolower($uploadsReal))) {
                        @unlink($real);
                    }
                }
                // ensure one primary remains
                $hasPrimary = (int)$pdo->query("SELECT COUNT(*) FROM vehicle_images WHERE vehicle_id = " . (int)$vehicleId . " AND is_primary = 1")->fetchColumn();
                if ($hasPrimary === 0) {
                    $pdo->prepare('UPDATE vehicle_images SET is_primary = 1 WHERE id = (SELECT id FROM vehicle_images WHERE vehicle_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1)')->execute([$vehicleId]);
                }
                set_flash('success', 'Image deleted.');
            } elseif ($op === 'move_up' || $op === 'move_down') {
                $siblings = $pdo->prepare('SELECT id, sort_order FROM vehicle_images WHERE vehicle_id = ? ORDER BY sort_order ASC, id ASC');
                $siblings->execute([$vehicleId]);
                $list = $siblings->fetchAll();
                $idx = -1;
                foreach ($list as $i => $row) { if ((int)$row['id'] === $imageId) { $idx = $i; break; } }
                $swapWith = $op === 'move_up' ? $idx - 1 : $idx + 1;
                if ($idx >= 0 && isset($list[$swapWith])) {
                    $a = $list[$idx]; $b = $list[$swapWith];
                    $pdo->prepare('UPDATE vehicle_images SET sort_order = ? WHERE id = ?')->execute([(int)$b['sort_order'], (int)$a['id']]);
                    $pdo->prepare('UPDATE vehicle_images SET sort_order = ? WHERE id = ?')->execute([(int)$a['sort_order'], (int)$b['id']]);
                    set_flash('success', 'Image order updated.');
                }
            }
        }
    }
    redirect(u('/admin/vehicles.php?edit=' . (int)$vehicleId));
}

// Handle delete vehicle (POST)
if (is_post() && (($_POST['action'] ?? '') === 'delete_vehicle')) {
    validate_csrf_or_fail();
    $vehicleId = sanitize_int($_POST['vehicle_id'] ?? null, 1);
    if ($vehicleId) {
        $imgStmt = $pdo->prepare('SELECT file_path FROM vehicle_images WHERE vehicle_id = ?');
        $imgStmt->execute([$vehicleId]);
        $imgs = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM vehicles WHERE id = ?')->execute([$vehicleId]);
        foreach ($imgs as $path) {
            if (is_string($path) && str_starts_with($path, '/uploads/vehicles/')) {
                $full = BASE_PATH . $path;
                $real = realpath($full);
                $uploadsReal = realpath(UPLOAD_VEHICLE_DIR);
                if ($real && $uploadsReal && str_starts_with(strtolower($real), strtolower($uploadsReal))) @unlink($real);
            }
        }
        set_flash('success', 'Vehicle deleted.');
    }
    redirect(u('/admin/vehicles.php'));
}

// Handle CSV import
if (is_post() && (($_POST['action'] ?? '') === 'csv_import')) {
    validate_csrf_or_fail();
    $report = ['total' => 0, 'imported' => 0, 'failed' => 0, 'errors' => [], 'rows' => []];
    if (!isset($_FILES['csv_file']) || ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $report['errors'][] = 'Please choose a CSV file to upload.';
    } else {
        $file = $_FILES['csv_file'];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $report['errors'][] = 'CSV upload failed.';
        } else {
            $tmp = (string)$file['tmp_name'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmp) ?: '';
            $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
            $allowedMimes = ['text/plain','text/csv','application/vnd.ms-excel','application/csv','text/comma-separated-values','application/octet-stream'];
            if ($ext !== 'csv' && !in_array($mime, $allowedMimes, true)) {
                $report['errors'][] = 'Invalid file type. Please upload a .csv file.';
            } else {
                $handle = fopen($tmp, 'r');
                if ($handle === false) {
                    $report['errors'][] = 'Could not read the uploaded CSV file.';
                } else {
                    $header = fgetcsv($handle);
                    if ($header === false) {
                        $report['errors'][] = 'CSV file is empty.';
                    } else {
                        $header = array_map(fn($h) => strtolower(trim((string)$h)), $header);
                        $required = ['title','make','model','manufacture_year','condition','body_type','fuel_type','transmission','mileage_km','price_lkr','status'];
                        $missing = array_values(array_diff($required, $header));
                        if (!empty($missing)) {
                            $report['errors'][] = 'Missing required columns: ' . implode(', ', $missing);
                        } else {
                            $line = 1;
                            while (($row = fgetcsv($handle)) !== false) {
                                $line++;
                                if (count(array_filter($row, fn($c) => trim((string)$c) !== '')) === 0) continue;
                                $report['total']++;
                                $assoc = [];
                                foreach ($header as $i => $col) { $assoc[$col] = isset($row[$i]) ? trim((string)$row[$i]) : ''; }
                                $payload = normalize_vehicle_payload([
                                    'title' => $assoc['title'] ?? '',
                                    'make' => $assoc['make'] ?? '',
                                    'model' => $assoc['model'] ?? '',
                                    'manufacture_year' => $assoc['manufacture_year'] ?? '',
                                    'registration_year' => $assoc['registration_year'] ?? '',
                                    'condition' => $assoc['condition'] ?? 'Used',
                                    'body_type' => $assoc['body_type'] ?? '',
                                    'fuel_type' => $assoc['fuel_type'] ?? '',
                                    'transmission' => $assoc['transmission'] ?? '',
                                    'engine_cc' => $assoc['engine_cc'] ?? '',
                                    'mileage_km' => $assoc['mileage_km'] ?? '',
                                    'price_lkr' => $assoc['price_lkr'] ?? '',
                                    'status' => $assoc['status'] ?? 'Available',
                                    'cr_status' => $assoc['cr_status'] ?? '',
                                    'features_text' => $assoc['features'] ?? ($assoc['features_text'] ?? ''),
                                    'description' => $assoc['description'] ?? '',
                                ]);
                                [$rowErrors, $validated] = validate_vehicle_payload($payload, $pdo);
                                if (!empty($rowErrors)) {
                                    $report['failed']++;
                                    $report['rows'][] = ['line' => $line, 'status' => 'failed', 'title' => $payload['title'] ?: '(no title)', 'message' => implode(' ', $rowErrors)];
                                } else {
                                    try {
                                        save_vehicle($pdo, $validated);
                                        $report['imported']++;
                                        $report['rows'][] = ['line' => $line, 'status' => 'imported', 'title' => $payload['title'], 'message' => 'Imported successfully.'];
                                    } catch (Throwable $e) {
                                        $report['failed']++;
                                        $report['rows'][] = ['line' => $line, 'status' => 'failed', 'title' => $payload['title'], 'message' => 'Database error while importing row.'];
                                    }
                                }
                            }
                        }
                    }
                    fclose($handle);
                }
            }
        }
    }
    $_SESSION['csv_import_report'] = $report;
    redirect(u('/admin/vehicles.php#import'));
}

$editId = sanitize_int($_GET['edit'] ?? null, 1);
$editing = null;
$editImages = [];
$form = vehicle_form_defaults();
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
    if ($editing) {
        $form = normalize_vehicle_payload([
            'id' => $editing['id'],
            'title' => $editing['title'],
            'make' => $editing['make'],
            'model' => $editing['model'],
            'manufacture_year' => (string)$editing['manufacture_year'],
            'registration_year' => $editing['registration_year'] !== null ? (string)$editing['registration_year'] : '',
            'condition' => $editing['condition'],
            'body_type' => $editing['body_type'],
            'fuel_type' => $editing['fuel_type'],
            'transmission' => $editing['transmission'],
            'engine_cc' => $editing['engine_cc'] !== null ? (string)$editing['engine_cc'] : '',
            'mileage_km' => (string)$editing['mileage_km'],
            'price_lkr' => (string)$editing['price_lkr'],
            'status' => $editing['status'],
            'cr_status' => $editing['cr_status'] ?? '',
            'features_text' => implode("\n", json_decode((string)$editing['features_json'], true) ?: []),
            'description' => $editing['description'] ?? '',
        ]);
        $editImages = get_vehicle_images($pdo, (int)$editing['id']);
    } else {
        set_flash('error', 'Vehicle not found.');
        redirect(u('/admin/vehicles.php'));
    }
}

// If POST save failed validation, keep submitted values
if (is_post() && (($_POST['action'] ?? '') === 'save_vehicle') && !empty($errors)) {
    $form = normalize_vehicle_payload($_POST);
    if ($form['id'] !== '') {
        $editId = (int)$form['id'];
        $stmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ?');
        $stmt->execute([$editId]);
        $editing = $stmt->fetch() ?: null;
        $editImages = $editing ? get_vehicle_images($pdo, $editId) : [];
    }
}

$vehicles = $pdo->query(
    "SELECT v.*, (SELECT COUNT(*) FROM vehicle_images vi WHERE vi.vehicle_id = v.id) AS image_count,
            (SELECT file_path FROM vehicle_images vi WHERE vi.vehicle_id = v.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS image_path
     FROM vehicles v ORDER BY v.created_at DESC, v.id DESC"
)->fetchAll();

$pageTitle = 'Inventory Manager | ' . APP_NAME;
$activeNav = '';
$adminActive = 'vehicles';
$adminTitle = 'Inventory Manager';
$adminSubtitle = 'Create, edit, and manage vehicle listings, images, and stock status.';
$extraScripts = ['/assets/js/admin.js'];
include __DIR__ . '/../includes/header.php';
?>
<section class="admin-shell">
    <div class="container">
        <?php include __DIR__ . '/../includes/admin_nav.php'; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <strong>Please fix the following:</strong>
                <ul style="margin:8px 0 0; padding-left:18px;">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card admin-form-card" id="vehicleFormCard">
            <div class="table-card-header" style="padding:0 0 20px; margin-bottom:20px; border-bottom:1px solid var(--md-sys-color-outline-variant);">
                <div>
                    <p class="section-kicker"><?= $editing ? 'Edit listing' : 'Add new listing' ?></p>
                    <h2 style="font:700 1.4rem/1.2 var(--md-ref-typeface-brand);"><?= $editing ? 'Edit vehicle' : 'Add a vehicle' ?></h2>
                </div>
                <?php if ($editing): ?>
                    <a class="btn-outlined btn-small" href="<?= e(u('/admin/vehicles.php')) ?>">+ New vehicle</a>
                <?php endif; ?>
            </div>

            <form method="post" action="<?= e(u('/admin/vehicles.php' . ($editing ? '?edit=' . (int)$editing['id'] : ''))) ?>" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_vehicle">
                <input type="hidden" name="id" value="<?= e($form['id']) ?>">

                <div class="admin-form-grid">
                    <div class="field span-2">
                        <label class="field-label" for="vTitle">Listing title *</label>
                        <input class="field-input" id="vTitle" name="title" required value="<?= e($form['title']) ?>" placeholder="e.g. Toyota Raize Z 2022">
                    </div>
                    <div class="field">
                        <label class="field-label" for="vMake">Make *</label>
                        <input class="field-input" id="vMake" name="make" required value="<?= e($form['make']) ?>" placeholder="Toyota">
                    </div>
                    <div class="field">
                        <label class="field-label" for="vModel">Model *</label>
                        <input class="field-input" id="vModel" name="model" required value="<?= e($form['model']) ?>" placeholder="Raize">
                    </div>

                    <div class="field">
                        <label class="field-label" for="vManYear">Manufacture year *</label>
                        <input class="field-input" id="vManYear" name="manufacture_year" type="number" min="1980" max="<?= e((string)((int)date('Y')+1)) ?>" required value="<?= e($form['manufacture_year']) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="vRegYear">Registration year</label>
                        <input class="field-input" id="vRegYear" name="registration_year" type="number" min="1980" max="<?= e((string)((int)date('Y')+1)) ?>" value="<?= e($form['registration_year']) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="vCondition">Condition *</label>
                        <select class="field-select" id="vCondition" name="condition">
                            <?php foreach (['Brand New','Reconditioned','Used'] as $opt): ?>
                                <option value="<?= e($opt) ?>" <?= $form['condition']===$opt?'selected':'' ?>><?= e($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="field-label" for="vStatus">Status *</label>
                        <select class="field-select" id="vStatus" name="status">
                            <?php foreach (['Available','Reserved','Sold'] as $opt): ?>
                                <option value="<?= e($opt) ?>" <?= $form['status']===$opt?'selected':'' ?>><?= e($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label class="field-label" for="vBody">Body type *</label>
                        <input class="field-input" id="vBody" name="body_type" required value="<?= e($form['body_type']) ?>" placeholder="SUV / Sedan / Hatchback..." list="bodyTypeList">
                        <datalist id="bodyTypeList">
                            <option value="SUV"><option value="Sedan"><option value="Hatchback"><option value="Kei/Mini"><option value="Pickup"><option value="Van"><option value="Wagon"><option value="Coupe">
                        </datalist>
                    </div>
                    <div class="field">
                        <label class="field-label" for="vFuel">Fuel type *</label>
                        <select class="field-select" id="vFuel" name="fuel_type">
                            <?php foreach (['Petrol','Diesel','Hybrid','Plug-in Hybrid','Electric'] as $opt): ?>
                                <option value="<?= e($opt) ?>" <?= $form['fuel_type']===$opt?'selected':'' ?>><?= e($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="field-label" for="vTrans">Transmission *</label>
                        <select class="field-select" id="vTrans" name="transmission">
                            <?php foreach (['Automatic','Manual','Tiptronic','CVT'] as $opt): ?>
                                <option value="<?= e($opt) ?>" <?= $form['transmission']===$opt?'selected':'' ?>><?= e($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="field-label" for="vEngine">Engine (cc)</label>
                        <input class="field-input" id="vEngine" name="engine_cc" type="number" min="0" step="1" value="<?= e($form['engine_cc']) ?>" placeholder="e.g. 1500 (blank for EV)">
                    </div>

                    <div class="field">
                        <label class="field-label" for="vMileage">Mileage (km) *</label>
                        <input class="field-input" id="vMileage" name="mileage_km" type="number" min="0" step="1" required value="<?= e($form['mileage_km']) ?>">
                    </div>
                    <div class="field">
                        <label class="field-label" for="vPrice">Price (LKR) *</label>
                        <input class="field-input" id="vPrice" name="price_lkr" type="number" min="0" step="1" required value="<?= e($form['price_lkr']) ?>">
                    </div>
                    <div class="field span-2">
                        <label class="field-label" for="vCr">CR / Ownership status</label>
                        <input class="field-input" id="vCr" name="cr_status" value="<?= e($form['cr_status']) ?>" placeholder="e.g. CR Ready / Brand New">
                    </div>

                    <div class="field span-2">
                        <label class="field-label" for="vFeatures">Features (one per line or comma-separated)</label>
                        <textarea class="field-textarea" id="vFeatures" name="features_text" rows="5" placeholder="Adaptive Cruise&#10;360 Camera&#10;Push Start"><?= e($form['features_text']) ?></textarea>
                    </div>
                    <div class="field span-2">
                        <label class="field-label" for="vDesc">Description</label>
                        <textarea class="field-textarea" id="vDesc" name="description" rows="5" placeholder="Describe the vehicle, condition, and highlights..."><?= e($form['description']) ?></textarea>
                    </div>

                    <div class="field span-4">
                        <label class="field-label" for="vImages">Upload images (multiple)</label>
                        <div class="drop-zone" id="imageDropZone">
                            <p style="font-weight:600; margin-bottom:4px;">Drag & drop images here, or click to select</p>
                            <p class="small muted">JPG, PNG, WEBP, GIF. Max 5MB each. <?= $editing ? 'New images will be added to this vehicle.' : 'Images will be attached after the vehicle is created.' ?></p>
                            <input class="file-input mt-4" id="vImages" name="new_images[]" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                        </div>
                        <div class="upload-preview" id="newImagesPreview" aria-live="polite"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary"><?= $editing ? 'Save changes' : 'Create vehicle' ?></button>
                    <?php if ($editing): ?>
                        <a class="btn-outlined" href="<?= e(u('/vehicle.php?slug=' . urlencode($editing['slug']))) ?>" target="_blank" rel="noopener">View listing</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($editing): ?>
                <div class="detail-section">
                    <div style="display:flex; justify-content:space-between; gap:16px; align-items:center; flex-wrap:wrap; margin-bottom:12px;">
                        <h2 style="margin:0;">Vehicle images</h2>
                        <span class="small muted"><?= count($editImages) ?> image(s). The primary image is used in listings.</span>
                    </div>
                    <?php if (empty($editImages)): ?>
                        <p class="muted small">No images uploaded yet.</p>
                    <?php else: ?>
                        <div class="image-manager">
                            <?php foreach ($editImages as $img): ?>
                                <div class="image-manager-item">
                                    <img src="<?= e(image_url($img['file_path'])) ?>" alt="Vehicle image" loading="lazy">
                                    <div style="padding:8px 10px 0;">
                                        <?php if ((int)$img['is_primary'] === 1): ?>
                                            <span class="status-badge badge-available" style="position:static;">Primary</span>
                                        <?php else: ?>
                                            <span class="small muted">Sort: <?= e((string)$img['sort_order']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="image-manager-actions">
                                        <?php if ((int)$img['is_primary'] !== 1): ?>
                                        <form method="post" action="<?= e(u('/admin/vehicles.php?edit=' . (int)$editing['id'])) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="image_action">
                                            <input type="hidden" name="op" value="make_primary">
                                            <input type="hidden" name="vehicle_id" value="<?= e((string)$editing['id']) ?>">
                                            <input type="hidden" name="image_id" value="<?= e((string)$img['id']) ?>">
                                            <button type="submit" class="mini-btn primary">Make primary</button>
                                        </form>
                                        <?php endif; ?>
                                        <form method="post" action="<?= e(u('/admin/vehicles.php?edit=' . (int)$editing['id'])) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="image_action">
                                            <input type="hidden" name="op" value="move_up">
                                            <input type="hidden" name="vehicle_id" value="<?= e((string)$editing['id']) ?>">
                                            <input type="hidden" name="image_id" value="<?= e((string)$img['id']) ?>">
                                            <button type="submit" class="mini-btn" aria-label="Move up">↑</button>
                                        </form>
                                        <form method="post" action="<?= e(u('/admin/vehicles.php?edit=' . (int)$editing['id'])) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="image_action">
                                            <input type="hidden" name="op" value="move_down">
                                            <input type="hidden" name="vehicle_id" value="<?= e((string)$editing['id']) ?>">
                                            <input type="hidden" name="image_id" value="<?= e((string)$img['id']) ?>">
                                            <button type="submit" class="mini-btn" aria-label="Move down">↓</button>
                                        </form>
                                        <form method="post" action="<?= e(u('/admin/vehicles.php?edit=' . (int)$editing['id'])) ?>" onsubmit="return confirm('Delete this image?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="image_action">
                                            <input type="hidden" name="op" value="delete">
                                            <input type="hidden" name="vehicle_id" value="<?= e((string)$editing['id']) ?>">
                                            <input type="hidden" name="image_id" value="<?= e((string)$img['id']) ?>">
                                            <button type="submit" class="mini-btn danger">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card table-card" style="margin-bottom:24px;">
            <div class="table-card-header">
                <div>
                    <h2>All vehicles</h2>
                    <p class="small muted">Manage listings, toggle status, and edit details.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table" id="vehiclesTable">
                    <thead>
                        <tr>
                            <th>Vehicle</th>
                            <th>Condition</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Images</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($vehicles as $v): ?>
                        <tr data-vehicle-row="<?= e((string)$v['id']) ?>">
                            <td>
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <div style="width:64px;height:48px;border-radius:10px;overflow:hidden;background:var(--md-sys-color-surface-container-high);flex-shrink:0;">
                                        <?php if (!empty($v['image_path'])): ?>
                                            <img src="<?= e(image_url($v['image_path'])) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div style="font-weight:600; color:var(--md-sys-color-on-surface);"><?= e($v['title']) ?></div>
                                        <div class="small muted"><?= e($v['make']) ?> • <?= e($v['model']) ?> • <?= e((string)$v['manufacture_year']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($v['condition']) ?></td>
                            <td class="nowrap"><?= e(format_lkr((int)$v['price_lkr'])) ?></td>
                            <td>
                                <select class="status-select js-vehicle-status" data-vehicle-id="<?= e((string)$v['id']) ?>" aria-label="Status for <?= e($v['title']) ?>">
                                    <?php foreach (['Available','Reserved','Sold'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $v['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><?= e((string)$v['image_count']) ?></td>
                            <td class="nowrap"><?= e(date('Y-m-d', strtotime((string)$v['created_at']))) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn-tonal btn-small" href="<?= e(u('/admin/vehicles.php?edit=' . (int)$v['id'])) ?>">Edit</a>
                                    <a class="btn-outlined btn-small" href="<?= e(u('/vehicle.php?slug=' . urlencode($v['slug']))) ?>" target="_blank" rel="noopener">View</a>
                                    <form method="post" action="<?= e(u('/admin/vehicles.php')) ?>" onsubmit="return confirm('Delete this vehicle? This cannot be undone.');" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_vehicle">
                                        <input type="hidden" name="vehicle_id" value="<?= e((string)$v['id']) ?>">
                                        <button type="submit" class="btn-text btn-small" style="color:var(--md-sys-color-error);">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($vehicles)): ?>
                        <tr><td colspan="7" class="muted">No vehicles found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card admin-form-card" id="import">
            <p class="section-kicker">Bulk import</p>
            <h2 style="font:700 1.35rem/1.2 var(--md-ref-typeface-brand); margin-bottom:8px;">CSV import</h2>
            <p class="small muted" style="margin-bottom:16px;">Upload a CSV with headers. Required columns: <code>title, make, model, manufacture_year, condition, body_type, fuel_type, transmission, mileage_km, price_lkr, status</code>. Optional: <code>registration_year, engine_cc, cr_status, features, description</code>.</p>
            <form method="post" action="<?= e(u('/admin/vehicles.php#import')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="csv_import">
                <div class="field" style="max-width:520px;">
                    <label class="field-label" for="csvFile">CSV file</label>
                    <input class="file-input" type="file" id="csvFile" name="csv_file" accept=".csv,text/csv" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Import CSV</button>
                </div>
            </form>

            <?php if ($importReport): ?>
                <div class="import-result" aria-live="polite">
                    <p style="font-weight:700; margin-bottom:6px;">Import result</p>
                    <p class="small muted">Rows processed: <?= e((string)$importReport['total']) ?> • Imported: <?= e((string)$importReport['imported']) ?> • Failed: <?= e((string)$importReport['failed']) ?></p>
                    <?php if (!empty($importReport['errors'])): ?>
                        <div class="alert alert-error mt-4" style="margin-bottom:0;">
                            <?php foreach ($importReport['errors'] as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($importReport['rows'])): ?>
                        <ul>
                            <?php foreach ($importReport['rows'] as $row): ?>
                                <li>
                                    <strong>Line <?= e((string)$row['line']) ?>:</strong>
                                    <?= e($row['title']) ?> —
                                    <span style="color:<?= $row['status'] === 'imported' ? 'var(--md-sys-color-success)' : 'var(--md-sys-color-error)' ?>; font-weight:600;"><?= e(ucfirst($row['status'])) ?></span>
                                    <?= $row['message'] ? ' — ' . e($row['message']) : '' ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
