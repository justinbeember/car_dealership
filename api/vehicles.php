<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/utils.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = db();

    $q = trim((string)($_GET['q'] ?? ''));
    $make = trim((string)($_GET['make'] ?? ''));
    $model = trim((string)($_GET['model'] ?? ''));
    $bodyType = trim((string)($_GET['body_type'] ?? ''));
    $condition = trim((string)($_GET['condition'] ?? ''));
    $fuelType = trim((string)($_GET['fuel_type'] ?? ''));
    $transmission = trim((string)($_GET['transmission'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));
    $sort = trim((string)($_GET['sort'] ?? 'newest'));
    $minYear = sanitize_int($_GET['min_year'] ?? null, 1980, (int)date('Y') + 1);
    $maxYear = sanitize_int($_GET['max_year'] ?? null, 1980, (int)date('Y') + 1);
    $minRegYear = sanitize_int($_GET['min_reg_year'] ?? null, 1980, (int)date('Y') + 1);
    $maxRegYear = sanitize_int($_GET['max_reg_year'] ?? null, 1980, (int)date('Y') + 1);
    $maxPrice = sanitize_int($_GET['max_price'] ?? null, 0, 200000000);
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(24, max(6, (int)($_GET['per_page'] ?? 12)));
    $offset = ($page - 1) * $perPage;

    $idsRaw = trim((string)($_GET['ids'] ?? ''));
    $ids = [];
    if ($idsRaw !== '') {
        foreach (explode(',', $idsRaw) as $idPart) {
            if (ctype_digit(trim($idPart))) {
                $ids[] = (int)$idPart;
            }
        }
        $ids = array_values(array_unique(array_filter($ids, fn($n) => $n > 0)));
    }

    $allowedSort = ['newest', 'price_low', 'price_high', 'mileage_low'];
    if (!in_array($sort, $allowedSort, true)) {
        $sort = 'newest';
    }

    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(v.make LIKE :q OR v.model LIKE :q OR v.title LIKE :q OR v.body_type LIKE :q OR v.fuel_type LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }
    if ($make !== '') {
        $where[] = 'v.make = :make';
        $params[':make'] = $make;
    }
    if ($model !== '') {
        $where[] = 'v.model = :model';
        $params[':model'] = $model;
    }
    if ($bodyType !== '') {
        $where[] = 'v.body_type = :body_type';
        $params[':body_type'] = $bodyType;
    }
    if ($condition !== '') {
        $where[] = 'v.condition = :condition';
        $params[':condition'] = $condition;
    }
    if ($fuelType !== '') {
        $where[] = 'v.fuel_type = :fuel_type';
        $params[':fuel_type'] = $fuelType;
    }
    if ($transmission !== '') {
        $where[] = 'v.transmission = :transmission';
        $params[':transmission'] = $transmission;
    }
    if ($status !== '') {
        $where[] = 'v.status = :status';
        $params[':status'] = $status;
    }
    if ($minYear !== null) {
        $where[] = 'v.manufacture_year >= :min_year';
        $params[':min_year'] = $minYear;
    }
    if ($maxYear !== null) {
        $where[] = 'v.manufacture_year <= :max_year';
        $params[':max_year'] = $maxYear;
    }
    if ($minRegYear !== null) {
        $where[] = 'v.registration_year >= :min_reg_year';
        $params[':min_reg_year'] = $minRegYear;
    }
    if ($maxRegYear !== null) {
        $where[] = 'v.registration_year <= :max_reg_year';
        $params[':max_reg_year'] = $maxRegYear;
    }
    if ($maxPrice !== null && $maxPrice > 0) {
        $where[] = 'v.price_lkr <= :max_price';
        $params[':max_price'] = $maxPrice;
    }
    if (!empty($ids)) {
        $placeholders = [];
        foreach ($ids as $i => $id) {
            $ph = ':id' . $i;
            $placeholders[] = $ph;
            $params[$ph] = $id;
        }
        $where[] = 'v.id IN (' . implode(',', $placeholders) . ')';
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $orderBy = match ($sort) {
        'price_low' => 'v.price_lkr ASC, v.created_at DESC',
        'price_high' => 'v.price_lkr DESC, v.created_at DESC',
        'mileage_low' => 'v.mileage_km ASC, v.created_at DESC',
        default => 'v.created_at DESC, v.id DESC',
    };

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM vehicles v {$whereSql}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "SELECT v.id, v.slug, v.title, v.make, v.model, v.manufacture_year, v.registration_year, v.condition,
                   v.body_type, v.fuel_type, v.transmission, v.engine_cc, v.mileage_km, v.price_lkr, v.status, v.cr_status,
                   (SELECT file_path FROM vehicle_images vi WHERE vi.vehicle_id = v.id ORDER BY vi.is_primary DESC, vi.sort_order ASC, vi.id ASC LIMIT 1) AS image_path
            FROM vehicles v
            {$whereSql}
            ORDER BY {$orderBy}
            LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $val) {
        $stmt->bindValue($k, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $items = array_map(function (array $v): array {
        return [
            'id' => (int)$v['id'],
            'slug' => $v['slug'],
            'title' => $v['title'],
            'make' => $v['make'],
            'model' => $v['model'],
            'manufacture_year' => (int)$v['manufacture_year'],
            'registration_year' => $v['registration_year'] !== null ? (int)$v['registration_year'] : null,
            'condition' => $v['condition'],
            'body_type' => $v['body_type'],
            'fuel_type' => $v['fuel_type'],
            'transmission' => $v['transmission'],
            'engine_cc' => $v['engine_cc'] !== null ? (int)$v['engine_cc'] : null,
            'mileage_km' => (int)$v['mileage_km'],
            'price_lkr' => (int)$v['price_lkr'],
            'status' => $v['status'],
            'cr_status' => $v['cr_status'],
            'image_url' => $v['image_path'] ? image_url($v['image_path']) : null,
            'detail_url' => u('/vehicle.php?slug=' . urlencode($v['slug'])),
            'price_label' => format_lkr((int)$v['price_lkr']),
            'mileage_label' => format_km((int)$v['mileage_km']),
        ];
    }, $rows);

    // Filter option facets for the UI
    $facets = [
        'makes' => $pdo->query("SELECT DISTINCT make FROM vehicles ORDER BY make ASC")->fetchAll(PDO::FETCH_COLUMN),
        'models' => $pdo->query("SELECT DISTINCT model FROM vehicles ORDER BY model ASC")->fetchAll(PDO::FETCH_COLUMN),
        'body_types' => $pdo->query("SELECT DISTINCT body_type FROM vehicles ORDER BY body_type ASC")->fetchAll(PDO::FETCH_COLUMN),
        'fuel_types' => $pdo->query("SELECT DISTINCT fuel_type FROM vehicles ORDER BY fuel_type ASC")->fetchAll(PDO::FETCH_COLUMN),
        'transmissions' => $pdo->query("SELECT DISTINCT transmission FROM vehicles ORDER BY transmission ASC")->fetchAll(PDO::FETCH_COLUMN),
        'conditions' => $pdo->query("SELECT DISTINCT condition FROM vehicles ORDER BY condition ASC")->fetchAll(PDO::FETCH_COLUMN),
        'statuses' => $pdo->query("SELECT DISTINCT status FROM vehicles ORDER BY status ASC")->fetchAll(PDO::FETCH_COLUMN),
        'year_min' => (int)($pdo->query("SELECT MIN(manufacture_year) FROM vehicles")->fetchColumn() ?: 2010),
        'year_max' => (int)($pdo->query("SELECT MAX(manufacture_year) FROM vehicles")->fetchColumn() ?: (int)date('Y')),
        'price_max' => (int)($pdo->query("SELECT MAX(price_lkr) FROM vehicles")->fetchColumn() ?: 30000000),
    ];

    json_response([
        'ok' => true,
        'data' => $items,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => max(1, (int)ceil($total / $perPage)),
        'facets' => $facets,
    ]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Could not load vehicles. Please try again.'], 500);
}
