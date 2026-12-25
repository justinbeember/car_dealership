<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $isNew = !file_exists(DB_PATH);
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA journal_mode=WAL;');
    $pdo->exec('PRAGMA foreign_keys=ON;');
    $pdo->exec('PRAGMA busy_timeout=5000;');

    initializeDatabase($pdo);
    if ($isNew || isDatabaseEmpty($pdo)) {
        seedDatabase($pdo);
    }

    return $pdo;
}

function initializeDatabase(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL CHECK(role IN ("admin","sales")),
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS vehicles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL,
            make TEXT NOT NULL,
            model TEXT NOT NULL,
            manufacture_year INTEGER NOT NULL,
            registration_year INTEGER,
            condition TEXT NOT NULL CHECK(condition IN ("Brand New","Reconditioned","Used")),
            body_type TEXT NOT NULL,
            fuel_type TEXT NOT NULL,
            transmission TEXT NOT NULL,
            engine_cc INTEGER,
            mileage_km INTEGER NOT NULL DEFAULT 0,
            price_lkr INTEGER NOT NULL,
            status TEXT NOT NULL DEFAULT "Available" CHECK(status IN ("Available","Reserved","Sold")),
            cr_status TEXT,
            features_json TEXT NOT NULL DEFAULT "[]",
            description TEXT NOT NULL DEFAULT "",
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS vehicle_images (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            vehicle_id INTEGER NOT NULL,
            file_path TEXT NOT NULL,
            is_primary INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS leads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            vehicle_id INTEGER,
            type TEXT NOT NULL CHECK(type IN ("Inquiry","Test Drive","Trade-In","Service")),
            customer_name TEXT NOT NULL,
            phone TEXT NOT NULL,
            email TEXT,
            preferred_date TEXT,
            trade_in_details TEXT,
            message TEXT,
            status TEXT NOT NULL DEFAULT "New" CHECK(status IN ("New","Contacted","Test Drive Booked","Closed")),
            notes TEXT NOT NULL DEFAULT "",
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
        )'
    );

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_vehicles_filters ON vehicles(status, make, body_type, price_lkr, created_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_vehicles_model ON vehicles(model)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_vehicle_images_vehicle ON vehicle_images(vehicle_id, is_primary, sort_order)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_status_type ON leads(status, type, created_at)');
}

function isDatabaseEmpty(PDO $pdo): bool
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $vehicles = (int)$pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn();
    return $count === 0 && $vehicles === 0;
}

function seedDatabase(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT OR IGNORE INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            'System Admin',
            'admin@dealer.local',
            password_hash('Admin@1234', PASSWORD_DEFAULT),
            'admin',
        ]);
        $stmt->execute([
            'Sales Desk',
            'sales@dealer.local',
            password_hash('Sales@1234', PASSWORD_DEFAULT),
            'sales',
        ]);

        $vehicles = seedVehicles();
        $vStmt = $pdo->prepare('INSERT INTO vehicles (slug, title, make, model, manufacture_year, registration_year, condition, body_type, fuel_type, transmission, engine_cc, mileage_km, price_lkr, status, cr_status, features_json, description, created_at)
            VALUES (:slug,:title,:make,:model,:manufacture_year,:registration_year,:condition,:body_type,:fuel_type,:transmission,:engine_cc,:mileage_km,:price_lkr,:status,:cr_status,:features_json,:description,:created_at)');
        $imgStmt = $pdo->prepare('INSERT INTO vehicle_images (vehicle_id, file_path, is_primary, sort_order) VALUES (?, ?, ?, ?)');

        foreach ($vehicles as $v) {
            $images = $v['images'];
            unset($v['images']);
            $vStmt->execute($v);
            $vehicleId = (int)$pdo->lastInsertId();
            foreach ($images as $i => $path) {
                $imgStmt->execute([$vehicleId, $path, $i === 0 ? 1 : 0, $i]);
            }
        }

        // Sample leads for dashboard realism.
        $leadStmt = $pdo->prepare('INSERT INTO leads (vehicle_id, type, customer_name, phone, email, preferred_date, trade_in_details, message, status, notes, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $leadStmt->execute([1, 'Inquiry', 'Nimal Perera', '+94 77 123 4567', 'nimal@example.com', null, null, 'Is this unit still available? Can I get a leasing quote?', 'New', '', date('Y-m-d H:i:s', strtotime('-1 day'))]);
        $leadStmt->execute([2, 'Test Drive', 'Shanika Fernando', '+94 71 555 3344', 'shanika@example.com', date('Y-m-d', strtotime('+2 day')), null, 'Would like a morning test drive.', 'Test Drive Booked', 'Confirmed for 10:00 AM', date('Y-m-d H:i:s', strtotime('-2 day'))]);
        $leadStmt->execute([null, 'Service', 'Kasun Jayawardena', '+94 76 222 8899', 'kasun@example.com', date('Y-m-d', strtotime('+5 day')), null, 'Full service and hybrid battery check.', 'Contacted', 'Waiting for bay confirmation', date('Y-m-d H:i:s', strtotime('-3 day'))]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function seedVehicles(): array
{
    $now = date('Y-m-d H:i:s');
    return [
        [
            'slug' => 'toyota-raize-z-2022',
            'title' => 'Toyota Raize Z 2022',
            'make' => 'Toyota', 'model' => 'Raize', 'manufacture_year' => 2022, 'registration_year' => 2023,
            'condition' => 'Reconditioned', 'body_type' => 'SUV', 'fuel_type' => 'Petrol', 'transmission' => 'Automatic',
            'engine_cc' => 1000, 'mileage_km' => 28500, 'price_lkr' => 12900000, 'status' => 'Available', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['Adaptive Cruise', '360 Camera', 'Safety Sense', 'LED Headlamps', 'Push Start']),
            'description' => 'A compact SUV with Toyota Safety Sense, ideal for Colombo city driving and weekend getaways. Clean interior and verified auction grade.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
            'images' => svgSeedImages('Toyota Raize Z', '#1a4f7a', '#d7e8f7')
        ],
        [
            'slug' => 'honda-vezel-rs-2019',
            'title' => 'Honda Vezel RS 2019',
            'make' => 'Honda', 'model' => 'Vezel', 'manufacture_year' => 2019, 'registration_year' => 2020,
            'condition' => 'Used', 'body_type' => 'SUV', 'fuel_type' => 'Hybrid', 'transmission' => 'Automatic',
            'engine_cc' => 1500, 'mileage_km' => 67200, 'price_lkr' => 15800000, 'status' => 'Available', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['RS Trim', 'Honda Sensing', 'Half Leather', 'Paddle Shift', 'Reverse Camera']),
            'description' => 'Popular hybrid crossover with strong fuel economy and RS styling. Fully serviced with maintenance records.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-5 days')),
            'images' => svgSeedImages('Honda Vezel RS', '#3f2d5c', '#e7dcf5')
        ],
        [
            'slug' => 'suzuki-wagon-r-fx-2021',
            'title' => 'Suzuki Wagon R FX 2021',
            'make' => 'Suzuki', 'model' => 'Wagon R', 'manufacture_year' => 2021, 'registration_year' => 2022,
            'condition' => 'Reconditioned', 'body_type' => 'Kei/Mini', 'fuel_type' => 'Hybrid', 'transmission' => 'Automatic',
            'engine_cc' => 660, 'mileage_km' => 41200, 'price_lkr' => 7350000, 'status' => 'Available', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['Hybrid', 'Auto Brake', 'Keyless Entry', 'Eco Idle', 'Compact & Practical']),
            'description' => 'Sri Lanka\'s favourite kei hybrid. Excellent economy, easy to park, and low running costs.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 days')),
            'images' => svgSeedImages('Suzuki Wagon R FX', '#5b4a1f', '#f6edd3')
        ],
        [
            'slug' => 'toyota-aqua-g-2018',
            'title' => 'Toyota Aqua G 2018',
            'make' => 'Toyota', 'model' => 'Aqua', 'manufacture_year' => 2018, 'registration_year' => 2019,
            'condition' => 'Used', 'body_type' => 'Hatchback', 'fuel_type' => 'Hybrid', 'transmission' => 'Automatic',
            'engine_cc' => 1500, 'mileage_km' => 89500, 'price_lkr' => 9450000, 'status' => 'Reserved', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['Safety Sense C', 'Push Start', 'Reverse Camera', 'Original Hybrid Battery', 'Service Records']),
            'description' => 'Reliable hybrid hatchback with proven fuel savings. A practical daily driver with solid resale value.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-8 days')),
            'images' => svgSeedImages('Toyota Aqua G', '#1f5a43', '#d9efe6')
        ],
        [
            'slug' => 'byd-atto-3-extended-2024',
            'title' => 'BYD Atto 3 Extended Range 2024',
            'make' => 'BYD', 'model' => 'Atto 3', 'manufacture_year' => 2024, 'registration_year' => 2024,
            'condition' => 'Brand New', 'body_type' => 'SUV', 'fuel_type' => 'Electric', 'transmission' => 'Automatic',
            'engine_cc' => null, 'mileage_km' => 1200, 'price_lkr' => 18900000, 'status' => 'Available', 'cr_status' => 'Brand New',
            'features_json' => json_encode(['Extended Range', 'Rotating Touchscreen', 'ADAS', 'Panoramic Roof', 'Fast Charging']),
            'description' => 'Modern electric SUV with impressive range and tech. Brand-new condition with manufacturer warranty support.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-3 days')),
            'images' => svgSeedImages('BYD Atto 3', '#0f4f5c', '#d8eef2')
        ],
        [
            'slug' => 'toyota-hilux-rocco-2023',
            'title' => 'Toyota Hilux Revo Rocco 2023',
            'make' => 'Toyota', 'model' => 'Hilux', 'manufacture_year' => 2023, 'registration_year' => 2023,
            'condition' => 'Used', 'body_type' => 'Pickup', 'fuel_type' => 'Diesel', 'transmission' => 'Automatic',
            'engine_cc' => 2800, 'mileage_km' => 35500, 'price_lkr' => 24500000, 'status' => 'Available', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['4x4', 'Rocco Kit', 'Leather Seats', 'Reverse Camera', 'Bed Liner']),
            'description' => 'Tough and premium double cab built for work and lifestyle. Clean ownership and off-road ready.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-6 days')),
            'images' => svgSeedImages('Toyota Hilux Rocco', '#4a3a2a', '#efe4d8')
        ],
        [
            'slug' => 'kia-sportage-gt-line-2022',
            'title' => 'Kia Sportage GT Line 2022',
            'make' => 'Kia', 'model' => 'Sportage', 'manufacture_year' => 2022, 'registration_year' => 2023,
            'condition' => 'Reconditioned', 'body_type' => 'SUV', 'fuel_type' => 'Petrol', 'transmission' => 'Automatic',
            'engine_cc' => 1600, 'mileage_km' => 24800, 'price_lkr' => 21900000, 'status' => 'Available', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['GT Line', 'Panoramic Display', 'Smart Tailgate', 'Lane Assist', 'Wireless Charging']),
            'description' => 'A bold, modern SUV with premium cabin tech and a comfortable ride for family use.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-4 days')),
            'images' => svgSeedImages('Kia Sportage GT Line', '#5a2d2d', '#f2dfdf')
        ],
        [
            'slug' => 'nissan-leaf-x-2019',
            'title' => 'Nissan Leaf X 2019',
            'make' => 'Nissan', 'model' => 'Leaf', 'manufacture_year' => 2019, 'registration_year' => 2020,
            'condition' => 'Used', 'body_type' => 'Hatchback', 'fuel_type' => 'Electric', 'transmission' => 'Automatic',
            'engine_cc' => null, 'mileage_km' => 52300, 'price_lkr' => 8600000, 'status' => 'Available', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['40kWh Battery', 'ProPILOT', '360 Camera', 'Eco Mode', 'Quick Charge']),
            'description' => 'Affordable EV entry point with smooth drive and low running costs. Battery health report available.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-10 days')),
            'images' => svgSeedImages('Nissan Leaf X', '#2f4a6a', '#deebf7')
        ],
        [
            'slug' => 'toyota-premio-f-ex-2017',
            'title' => 'Toyota Premio F EX 2017',
            'make' => 'Toyota', 'model' => 'Premio', 'manufacture_year' => 2017, 'registration_year' => 2018,
            'condition' => 'Used', 'body_type' => 'Sedan', 'fuel_type' => 'Petrol', 'transmission' => 'Automatic',
            'engine_cc' => 1500, 'mileage_km' => 103000, 'price_lkr' => 13900000, 'status' => 'Sold', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['Toyota Safety Sense', 'Beige Interior', 'Reverse Camera', 'Alloy Wheels', 'Fog Lamps']),
            'description' => 'Comfortable family sedan with a refined ride and Toyota reliability. Recently sold example for catalog depth.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-20 days')),
            'images' => svgSeedImages('Toyota Premio F EX', '#6a5a3a', '#f3ecdf')
        ],
        [
            'slug' => 'honda-fit-gp5-2016',
            'title' => 'Honda Fit GP5 Hybrid 2016',
            'make' => 'Honda', 'model' => 'Fit', 'manufacture_year' => 2016, 'registration_year' => 2017,
            'condition' => 'Used', 'body_type' => 'Hatchback', 'fuel_type' => 'Hybrid', 'transmission' => 'Automatic',
            'engine_cc' => 1500, 'mileage_km' => 118500, 'price_lkr' => 8250000, 'status' => 'Available', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['Magic Seats', 'Hybrid', 'Reverse Camera', 'Eco Mode', 'Spacious Cabin']),
            'description' => 'Versatile hatchback with Honda\'s Magic Seat system and excellent economy for daily commuting.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-12 days')),
            'images' => svgSeedImages('Honda Fit GP5', '#2f5b5a', '#ddefee')
        ],
        [
            'slug' => 'suzuki-swift-rs-2020',
            'title' => 'Suzuki Swift RS 2020',
            'make' => 'Suzuki', 'model' => 'Swift', 'manufacture_year' => 2020, 'registration_year' => 2021,
            'condition' => 'Used', 'body_type' => 'Hatchback', 'fuel_type' => 'Hybrid', 'transmission' => 'Automatic',
            'engine_cc' => 1200, 'mileage_km' => 54000, 'price_lkr' => 9850000, 'status' => 'Available', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['RS Styling', 'Mild Hybrid', 'Paddle Shift', 'Cruise Control', '6 Airbags']),
            'description' => 'Sporty and efficient hatchback with RS trim and a fun driving feel. Great city car.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-7 days')),
            'images' => svgSeedImages('Suzuki Swift RS', '#7a2f3a', '#f5dde1')
        ],
        [
            'slug' => 'mitsubishi-outlander-phev-2018',
            'title' => 'Mitsubishi Outlander PHEV 2018',
            'make' => 'Mitsubishi', 'model' => 'Outlander', 'manufacture_year' => 2018, 'registration_year' => 2019,
            'condition' => 'Used', 'body_type' => 'SUV', 'fuel_type' => 'Plug-in Hybrid', 'transmission' => 'Automatic',
            'engine_cc' => 2400, 'mileage_km' => 76200, 'price_lkr' => 17200000, 'status' => 'Reserved', 'cr_status' => 'CR Ready',
            'features_json' => json_encode(['PHEV AWD', 'Leather Interior', '360 Camera', 'Power Tailgate', 'Dual Motor AWD']),
            'description' => 'Spacious plug-in hybrid SUV with AWD confidence and the option to drive on electric power for daily trips.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-9 days')),
            'images' => svgSeedImages('Mitsubishi Outlander PHEV', '#3f4f3a', '#e5efe2')
        ],
    ];
}

function svgSeedImages(string $label, string $bg, string $accent): array
{
    $safeDir = BASE_PATH . '/assets/images/seed';
    if (!is_dir($safeDir)) {
        mkdir($safeDir, 0777, true);
    }
    $files = [];
    $variants = [
        ['sub' => 'Front View', 'accent' => $accent],
        ['sub' => 'Interior / Detail', 'accent' => '#ffffff'],
    ];
    foreach ($variants as $i => $v) {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $label));
        $name = $slug . '-' . ($i + 1) . '.svg';
        $path = $safeDir . '/' . $name;
        if (!file_exists($path)) {
            $svg = seedSvg($label, $v['sub'], $bg, $v['accent']);
            file_put_contents($path, $svg);
        }
        $files[] = '/assets/images/seed/' . $name;
    }
    return $files;
}

function seedSvg(string $title, string $subtitle, string $bg, string $accent): string
{
    $titleEsc = htmlspecialchars($title, ENT_XML1, 'UTF-8');
    $subEsc = htmlspecialchars($subtitle, ENT_XML1, 'UTF-8');
    $bg2 = adjustColor($bg, 25);
    $accent2 = adjustColor($accent, -20);
    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="800" viewBox="0 0 1200 800" role="img" aria-label="{$titleEsc}">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$bg}"/>
      <stop offset="100%" stop-color="{$bg2}"/>
    </linearGradient>
    <linearGradient id="shine" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" stop-color="#ffffff" stop-opacity="0.18"/>
      <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
    </linearGradient>
  </defs>
  <rect width="1200" height="800" fill="url(#g)"/>
  <circle cx="980" cy="120" r="260" fill="{$accent}" fill-opacity="0.10"/>
  <circle cx="160" cy="700" r="320" fill="{$accent}" fill-opacity="0.08"/>
  <rect x="80" y="520" rx="28" width="1040" height="170" fill="#0b1220" fill-opacity="0.22"/>
  <rect x="80" y="520" rx="28" width="1040" height="170" fill="url(#shine)"/>
  <!-- stylized car silhouette -->
  <g transform="translate(150 260)" fill="{$accent}" fill-opacity="0.92">
    <path d="M120 170 L210 90 L430 70 L560 20 L760 30 L860 110 L930 130 L960 180 L960 235 L900 235 A60 60 0 0 1 780 235 L320 235 A60 60 0 0 1 200 235 L120 235 Z"/>
    <rect x="250" y="95" width="170" height="70" rx="10" fill="{$bg2}" fill-opacity="0.9"/>
    <rect x="440" y="60" width="150" height="100" rx="10" fill="{$bg2}" fill-opacity="0.9"/>
    <rect x="610" y="60" width="130" height="100" rx="10" fill="{$bg2}" fill-opacity="0.9"/>
    <circle cx="260" cy="235" r="52" fill="#111827"/>
    <circle cx="260" cy="235" r="28" fill="#d1d5db"/>
    <circle cx="840" cy="235" r="52" fill="#111827"/>
    <circle cx="840" cy="235" r="28" fill="#d1d5db"/>
    <rect x="900" y="165" width="45" height="28" rx="8" fill="{$accent2}"/>
  </g>
  <text x="100" y="610" font-family="Arial, Helvetica, sans-serif" font-size="56" font-weight="700" fill="#f8fafc">{$titleEsc}</text>
  <text x="100" y="655" font-family="Arial, Helvetica, sans-serif" font-size="28" fill="#e5e7eb">{$subEsc} • Apex Auto Sri Lanka</text>
  <text x="100" y="110" font-family="Arial, Helvetica, sans-serif" font-size="24" fill="#e5e7eb" letter-spacing="6">APEX AUTO</text>
</svg>
SVG;
}

function adjustColor(string $hex, int $percent): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    $r = max(0, min(255, hexdec(substr($hex, 0, 2)) + $percent));
    $g = max(0, min(255, hexdec(substr($hex, 2, 2)) + $percent));
    $b = max(0, min(255, hexdec(substr($hex, 4, 2)) + $percent));
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}
