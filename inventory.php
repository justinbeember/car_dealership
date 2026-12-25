<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/utils.php';
$pdo = db();

$initialQ = trim((string)($_GET['q'] ?? ''));
$initialMake = trim((string)($_GET['make'] ?? ''));
$initialModel = trim((string)($_GET['model'] ?? ''));
$initialBody = trim((string)($_GET['body_type'] ?? ''));
$initialCondition = trim((string)($_GET['condition'] ?? ''));
$initialFuel = trim((string)($_GET['fuel_type'] ?? ''));
$initialTransmission = trim((string)($_GET['transmission'] ?? ''));
$initialStatus = trim((string)($_GET['status'] ?? ''));
$initialSort = trim((string)($_GET['sort'] ?? 'newest'));
$initialMinYear = trim((string)($_GET['min_year'] ?? ''));
$initialMaxYear = trim((string)($_GET['max_year'] ?? ''));
$initialMaxPrice = trim((string)($_GET['max_price'] ?? ''));
$initialSaved = trim((string)($_GET['saved'] ?? '')) === '1';

$makes = $pdo->query("SELECT DISTINCT make FROM vehicles ORDER BY make ASC")->fetchAll(PDO::FETCH_COLUMN);
$models = $pdo->query("SELECT DISTINCT model FROM vehicles ORDER BY model ASC")->fetchAll(PDO::FETCH_COLUMN);
$bodyTypes = $pdo->query("SELECT DISTINCT body_type FROM vehicles ORDER BY body_type ASC")->fetchAll(PDO::FETCH_COLUMN);
$fuelTypes = $pdo->query("SELECT DISTINCT fuel_type FROM vehicles ORDER BY fuel_type ASC")->fetchAll(PDO::FETCH_COLUMN);
$transmissions = $pdo->query("SELECT DISTINCT transmission FROM vehicles ORDER BY transmission ASC")->fetchAll(PDO::FETCH_COLUMN);
$conditions = $pdo->query("SELECT DISTINCT condition FROM vehicles ORDER BY condition ASC")->fetchAll(PDO::FETCH_COLUMN);
$yearMin = (int)($pdo->query("SELECT MIN(manufacture_year) FROM vehicles")->fetchColumn() ?: 2010);
$yearMax = (int)($pdo->query("SELECT MAX(manufacture_year) FROM vehicles")->fetchColumn() ?: (int)date('Y'));
$priceMaxDb = (int)($pdo->query("SELECT MAX(price_lkr) FROM vehicles")->fetchColumn() ?: 30000000);
$priceMaxUi = max(1000000, (int)(ceil($priceMaxDb / 500000) * 500000));

$pageTitle = 'Vehicle Inventory | ' . APP_NAME;
$pageDescription = 'Browse available vehicles in Sri Lanka. Filter by make, model, price, year, fuel type, and more.';
$activeNav = 'inventory';
$extraScripts = ['/assets/js/inventory.js'];
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <div class="page-hero-inner">
            <div>
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e(u('/index.php')) ?>">Home</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Inventory</span>
                </nav>
                <p class="section-kicker">Browse our stock</p>
                <h1 class="page-title">Find your next vehicle</h1>
                <p class="page-lead">Filter by the details that matter. Every listing includes transparent LKR pricing and key vehicle information.</p>
            </div>
        </div>
    </div>
</section>

<section class="container">
    <div class="inventory-layout" id="inventoryApp"
         data-saved-mode="<?= $initialSaved ? '1' : '0' ?>"
         data-max-price="<?= e((string)$priceMaxUi) ?>">
        <aside class="filters-panel card collapsible" id="filtersPanel" aria-label="Filters">
            <div class="filters-header">
                <h2>Filters</h2>
                <button type="button" class="btn-text btn-small" id="clearFiltersBtn">Clear all</button>
            </div>
            <button type="button" class="btn-outlined btn-small mobile-filter-toggle" id="mobileFilterToggle" aria-expanded="false" aria-controls="filtersBody">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M3 5h18v2H3V5zm4 6h10v2H7v-2zm3 6h4v2h-4v-2z"/></svg>
                Show filters
            </button>
            <div class="filters-body" id="filtersBody">
                <div class="filters-group">
                    <label class="filters-group-title" for="filterQ">Search</label>
                    <div class="input-with-icon">
                        <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M10 4a6 6 0 104.472 10.03l4.249 4.248 1.414-1.414-4.248-4.249A6 6 0 0010 4zm0 2a4 4 0 110 8 4 4 0 010-8z"/></svg></span>
                        <input class="field-input" type="search" id="filterQ" name="q" placeholder="Make, model, keyword..." value="<?= e($initialQ) ?>">
                    </div>
                </div>

                <div class="filters-group">
                    <div class="field">
                        <label class="filters-group-title" for="filterMake">Make</label>
                        <select class="field-select" id="filterMake" name="make">
                            <option value="">All makes</option>
                            <?php foreach ($makes as $m): ?>
                                <option value="<?= e((string)$m) ?>" <?= $initialMake === (string)$m ? 'selected' : '' ?>><?= e((string)$m) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="filters-group">
                    <div class="field">
                        <label class="filters-group-title" for="filterModel">Model</label>
                        <select class="field-select" id="filterModel" name="model">
                            <option value="">All models</option>
                            <?php foreach ($models as $m): ?>
                                <option value="<?= e((string)$m) ?>" <?= $initialModel === (string)$m ? 'selected' : '' ?>><?= e((string)$m) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="filters-group">
                    <div class="field">
                        <label class="filters-group-title" for="filterBodyType">Body type</label>
                        <select class="field-select" id="filterBodyType" name="body_type">
                            <option value="">All body types</option>
                            <?php foreach ($bodyTypes as $t): ?>
                                <option value="<?= e((string)$t) ?>" <?= $initialBody === (string)$t ? 'selected' : '' ?>><?= e((string)$t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="filters-group">
                    <div class="field">
                        <label class="filters-group-title" for="filterCondition">Condition</label>
                        <select class="field-select" id="filterCondition" name="condition">
                            <option value="">Any condition</option>
                            <?php foreach ($conditions as $c): ?>
                                <option value="<?= e((string)$c) ?>" <?= $initialCondition === (string)$c ? 'selected' : '' ?>><?= e((string)$c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="filters-group">
                    <div class="field">
                        <label class="filters-group-title" for="filterFuel">Fuel type</label>
                        <select class="field-select" id="filterFuel" name="fuel_type">
                            <option value="">Any fuel type</option>
                            <?php foreach ($fuelTypes as $f): ?>
                                <option value="<?= e((string)$f) ?>" <?= $initialFuel === (string)$f ? 'selected' : '' ?>><?= e((string)$f) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="filters-group">
                    <div class="field">
                        <label class="filters-group-title" for="filterTransmission">Transmission</label>
                        <select class="field-select" id="filterTransmission" name="transmission">
                            <option value="">Any transmission</option>
                            <?php foreach ($transmissions as $t): ?>
                                <option value="<?= e((string)$t) ?>" <?= $initialTransmission === (string)$t ? 'selected' : '' ?>><?= e((string)$t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="filters-group">
                    <span class="filters-group-title">Manufacture year</span>
                    <div class="range-pair">
                        <div class="field">
                            <label class="field-label sr-only" for="filterMinYear">Min year</label>
                            <input class="field-input" type="number" id="filterMinYear" name="min_year" placeholder="Min" min="<?= e((string)$yearMin) ?>" max="<?= e((string)$yearMax) ?>" value="<?= e($initialMinYear) ?>">
                        </div>
                        <div class="field">
                            <label class="field-label sr-only" for="filterMaxYear">Max year</label>
                            <input class="field-input" type="number" id="filterMaxYear" name="max_year" placeholder="Max" min="<?= e((string)$yearMin) ?>" max="<?= e((string)$yearMax) ?>" value="<?= e($initialMaxYear) ?>">
                        </div>
                    </div>
                </div>

                <div class="filters-group">
                    <div class="field-label-row">
                        <label class="filters-group-title" for="filterMaxPrice" style="margin-bottom:0;">Max price (LKR)</label>
                        <span class="range-value" id="maxPriceValue"></span>
                    </div>
                    <div class="price-range-wrap">
                        <input class="price-range-input" type="range" id="filterMaxPrice" name="max_price" min="0" max="<?= e((string)$priceMaxUi) ?>" step="500000" value="<?= e($initialMaxPrice !== '' ? $initialMaxPrice : (string)$priceMaxUi) ?>">
                        <div class="range-scale">
                            <span>LKR 0</span>
                            <span><?= e(format_lkr($priceMaxUi)) ?></span>
                        </div>
                    </div>
                </div>

                <div class="filters-group">
                    <div class="field">
                        <label class="filters-group-title" for="filterStatus">Availability</label>
                        <select class="field-select" id="filterStatus" name="status">
                            <option value="" <?= $initialStatus === '' ? 'selected' : '' ?>>All statuses</option>
                            <option value="Available" <?= $initialStatus === 'Available' ? 'selected' : '' ?>>Available</option>
                            <option value="Reserved" <?= $initialStatus === 'Reserved' ? 'selected' : '' ?>>Reserved</option>
                            <option value="Sold" <?= $initialStatus === 'Sold' ? 'selected' : '' ?>>Sold</option>
                        </select>
                    </div>
                </div>
            </div>
        </aside>

        <div class="inventory-results">
            <div class="results-bar">
                <div>
                    <p class="results-count" id="resultsCount"><span>0</span> vehicles found</p>
                    <p class="results-meta" id="resultsMeta">Showing the latest listings.</p>
                </div>
                <div class="results-controls">
                    <div class="field sort-select">
                        <label class="sr-only" for="sortSelect">Sort vehicles</label>
                        <select class="field-select" id="sortSelect" name="sort">
                            <option value="newest" <?= $initialSort === 'newest' ? 'selected' : '' ?>>Sort: Newest</option>
                            <option value="price_low" <?= $initialSort === 'price_low' ? 'selected' : '' ?>>Sort: Price Low–High</option>
                            <option value="price_high" <?= $initialSort === 'price_high' ? 'selected' : '' ?>>Sort: Price High–Low</option>
                            <option value="mileage_low" <?= $initialSort === 'mileage_low' ? 'selected' : '' ?>>Sort: Lowest Mileage</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="active-filters" id="activeFilters" aria-live="polite"></div>

            <div id="inventoryLoading" class="loading-state" style="display:none;">
                <div class="spinner" aria-hidden="true"></div>
                <p>Loading vehicles...</p>
            </div>

            <div id="inventoryGrid" class="inventory-grid" aria-live="polite"></div>

            <div id="inventoryEmpty" class="empty-state" style="display:none;">
                <h3>No vehicles match your filters</h3>
                <p>Try adjusting your filters or clear them to see all available vehicles.</p>
                <button type="button" class="btn-tonal" id="emptyClearBtn">Clear filters</button>
            </div>

            <div class="results-pagination" id="paginationWrap"></div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
