<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/utils.php';
$pdo = db();

$featuredStmt = $pdo->query(
    "SELECT v.*, 
            (SELECT file_path FROM vehicle_images vi WHERE vi.vehicle_id = v.id ORDER BY vi.is_primary DESC, vi.sort_order ASC, vi.id ASC LIMIT 1) AS image_path
     FROM vehicles v
     WHERE v.status IN ('Available','Reserved')
     ORDER BY CASE v.status WHEN 'Available' THEN 0 ELSE 1 END, v.created_at DESC
     LIMIT 1"
);
$featured = $featuredStmt->fetch() ?: null;

$latestStmt = $pdo->query(
    "SELECT v.*, 
            (SELECT file_path FROM vehicle_images vi WHERE vi.vehicle_id = v.id ORDER BY vi.is_primary DESC, vi.sort_order ASC, vi.id ASC LIMIT 1) AS image_path
     FROM vehicles v
     ORDER BY v.created_at DESC
     LIMIT 4"
);
$latestVehicles = $latestStmt->fetchAll();

$totalAvailable = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Available'")->fetchColumn();
$totalBrands = (int)$pdo->query("SELECT COUNT(DISTINCT make) FROM vehicles")->fetchColumn();

$pageTitle = APP_NAME . ' | Quality Vehicles in Sri Lanka';
$pageDescription = 'Browse quality new, reconditioned, and used vehicles in Sri Lanka. Transparent LKR pricing, trade-ins, service booking, and lease estimates.';
$activeNav = 'home';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-inner">
        <div class="hero-copy">
            <p class="eyebrow"><span class="eyebrow-line" aria-hidden="true"></span>Colombo's trusted car dealership</p>
            <h1 class="hero-title">Find the right car. <span class="highlight">Drive with confidence.</span></h1>
            <p class="hero-lead">Explore quality brand-new, reconditioned, and used vehicles in Sri Lanka. Transparent LKR pricing, verified condition details, and a team that supports you from inquiry to handover.</p>
            <div class="hero-actions">
                <a class="btn-primary" href="<?= e(u('/inventory.php')) ?>">
                    <span>Browse Inventory</span>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                </a>
                <a class="btn-outlined" href="<?= e(u('/trade-in.php')) ?>">Get Trade-In Value</a>
            </div>
            <div class="hero-trust">
                <div class="hero-trust-item">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M12 1 3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>
                    <span>Verified CR &amp; ownership details</span>
                </div>
                <div class="hero-trust-item">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
                    <span>Clear LKR pricing &amp; lease estimates</span>
                </div>
                <div class="hero-trust-item">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/></svg>
                    <span>After-sales service support</span>
                </div>
            </div>
        </div>

        <div class="hero-visual" aria-label="Featured vehicle">
            <?php if ($featured && !empty($featured['image_path'])): ?>
                <img class="hero-visual-media" src="<?= e(image_url($featured['image_path'])) ?>" alt="<?= e($featured['title']) ?>" loading="eager">
            <?php else: ?>
                <div class="hero-visual-media" style="background: linear-gradient(135deg,#123a45,#0b5d6f);"></div>
            <?php endif; ?>
            <div class="hero-visual-overlay"></div>
            <div class="hero-visual-content">
                <div class="hero-badge">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M12 2l2.39 4.84L20 7.73l-4 3.9.94 5.49L12 14.77 7.06 17.12 8 11.63l-4-3.9 5.61-.89L12 2z"/></svg>
                    Featured pick
                </div>

                <?php if ($featured): ?>
                <div class="hero-feature-card">
                    <p class="hero-feature-label"><?= e($featured['condition']) ?> • <?= e($featured['body_type']) ?></p>
                    <h2 class="hero-feature-title"><?= e($featured['title']) ?></h2>
                    <p class="hero-feature-meta">
                        <?= e((string)$featured['manufacture_year']) ?> • <?= e($featured['fuel_type']) ?> • <?= e($featured['transmission']) ?> • <?= e(format_km((int)$featured['mileage_km'])) ?>
                    </p>
                    <div class="hero-feature-bottom">
                        <div class="hero-feature-price">
                            <span>Price</span>
                            <?= e(format_lkr((int)$featured['price_lkr'])) ?>
                        </div>
                        <a class="btn-on-dark" href="<?= e(u('/vehicle.php?slug=' . urlencode($featured['slug']))) ?>">
                            View details
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <div class="hero-stats" aria-label="Dealership highlights">
                    <div class="hero-stat">
                        <span class="hero-stat-value"><?= e((string)$totalAvailable) ?>+</span>
                        <span class="hero-stat-label">Available now</span>
                    </div>
                    <div class="hero-stat">
                        <span class="hero-stat-value"><?= e((string)$totalBrands) ?>+</span>
                        <span class="hero-stat-label">Top brands</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="quick-filter-bar">
    <div class="quick-filter-inner">
        <div>
            <p class="quick-filter-label">Find by body type</p>
            <p class="quick-filter-note">Jump straight to the style that fits your life.</p>
        </div>
        <div class="chip-row" aria-label="Quick body type filters">
            <a class="filter-chip" href="<?= e(u('/inventory.php?body_type=SUV')) ?>"><span class="chip-icon" aria-hidden="true">🚙</span>SUV</a>
            <a class="filter-chip" href="<?= e(u('/inventory.php?body_type=Sedan')) ?>"><span class="chip-icon" aria-hidden="true">🚗</span>Sedan</a>
            <a class="filter-chip" href="<?= e(u('/inventory.php?body_type=Hatchback')) ?>"><span class="chip-icon" aria-hidden="true">🚘</span>Hatchback</a>
            <a class="filter-chip" href="<?= e(u('/inventory.php?fuel_type=Hybrid')) ?>"><span class="chip-icon" aria-hidden="true">⚡</span>Hybrid</a>
            <a class="filter-chip" href="<?= e(u('/inventory.php?body_type=Kei%2FMini')) ?>"><span class="chip-icon" aria-hidden="true">🟢</span>Kei / Mini</a>
            <a class="filter-chip" href="<?= e(u('/inventory.php')) ?>">All vehicles</a>
        </div>
    </div>
</div>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-kicker">Latest arrivals</p>
                <h2 class="section-title">Fresh stock, ready for the road</h2>
                <p class="section-subtitle">Hand-picked vehicles with clear details, realistic pricing in LKR, and support for trade-ins and leasing.</p>
            </div>
            <a class="btn-tonal" href="<?= e(u('/inventory.php')) ?>">View all inventory</a>
        </div>

        <div class="vehicle-grid">
            <?php foreach ($latestVehicles as $v): ?>
                <?php
                    $img = $v['image_path'] ? image_url($v['image_path']) : '';
                    $detailUrl = u('/vehicle.php?slug=' . urlencode($v['slug']));
                ?>
                <article class="card vehicle-card" data-vehicle-id="<?= e((string)$v['id']) ?>">
                    <div class="vehicle-card-media">
                        <a href="<?= e($detailUrl) ?>" aria-label="View <?= e($v['title']) ?>">
                            <?php if ($img): ?>
                                <img src="<?= e($img) ?>" alt="<?= e($v['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div style="width:100%;height:100%;background:var(--md-sys-color-surface-container-high);"></div>
                            <?php endif; ?>
                        </a>
                        <div class="card-badges">
                            <span class="status-badge <?= e(vehicle_status_badge_class($v['status'])) ?>"><?= e($v['status']) ?></span>
                            <span class="condition-badge"><?= e($v['condition']) ?></span>
                        </div>
                        <button class="card-save-btn" data-save-vehicle="<?= e((string)$v['id']) ?>" aria-label="Save vehicle" aria-pressed="false" title="Save vehicle">
                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
                        </button>
                    </div>
                    <div class="vehicle-card-body">
                        <div class="card-topline">
                            <div>
                                <p class="card-make"><?= e($v['make']) ?></p>
                                <h3 class="card-title"><a href="<?= e($detailUrl) ?>"><?= e($v['title']) ?></a></h3>
                            </div>
                            <p class="card-price"><?= e(format_lkr((int)$v['price_lkr'])) ?></p>
                        </div>
                        <div class="card-specs">
                            <span class="card-spec">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 00-2 2v13a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2zm0 15H5V9h14v10z"/></svg>
                                <?= e((string)$v['manufacture_year']) ?>
                            </span>
                            <span class="card-spec">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 100 20 10 10 0 000-20zm1 10.59 3.29 3.3-1.42 1.41L11 13.41V7h2v5.59z"/></svg>
                                <?= e(format_km((int)$v['mileage_km'])) ?>
                            </span>
                            <span class="card-spec">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03L21 4H5.21l-.94-2H1v2h2l3.6 7.59-1.35 2.45A2 2 0 005 17h14v-2H7.42a.25.25 0 01-.25-.25z"/></svg>
                                <?= e($v['fuel_type']) ?>
                            </span>
                            <span class="card-spec">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2 4 5v6c0 5.55 3.84 10.74 8 12 4.16-1.26 8-6.45 8-12V5l-8-3z"/></svg>
                                <?= e($v['cr_status'] ?: 'CR details on request') ?>
                            </span>
                        </div>
                        <div class="card-divider"></div>
                        <div class="card-footer">
                            <span class="card-location"><?= e($v['transmission']) ?> • <?= e($v['body_type']) ?></span>
                            <a class="card-link" href="<?= e($detailUrl) ?>">
                                View details
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-surface">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-kicker">Why Apex Auto</p>
                <h2 class="section-title">A dealership built on trust</h2>
                <p class="section-subtitle">We make buying and owning a vehicle in Sri Lanka simpler, with clear information and real support.</p>
            </div>
        </div>
        <div class="trust-grid">
            <div class="trust-card">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                </div>
                <h3>Quality-checked vehicles</h3>
                <p>Every vehicle is inspected and listed with key details like mileage, registration year, and CR/ownership status.</p>
            </div>
            <div class="trust-card">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M20 4H4a2 2 0 00-2 2v12c0 1.1.9 2 2 2h16a2 2 0 002-2V6a2 2 0 00-2-2zm0 14H4V8h16v10zm-2-2H6v-2h12v2z"/></svg>
                </div>
                <h3>Transparent LKR pricing</h3>
                <p>No guesswork. Prices are shown clearly in Sri Lankan Rupees with tools to estimate monthly lease payments.</p>
            </div>
            <div class="trust-card">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M16 6l2.29 2.29-4.88 4.88-4-4L2 16.59 3.41 18l6-6 4 4 6.3-6.29L22 12V6z"/></svg>
                </div>
                <h3>Trade-in &amp; upgrades</h3>
                <p>Get a fair valuation for your current vehicle and upgrade smoothly to your next car.</p>
            </div>
            <div class="trust-card">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03L21 4H5.21l-.94-2H1v2h2l3.6 7.59-1.35 2.45A2 2 0 005 17h14v-2H7.42a.25.25 0 01-.25-.25z"/></svg>
                </div>
                <h3>After-sales &amp; service</h3>
                <p>Book maintenance with our service team and keep your vehicle running at its best.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Ready to find your next vehicle?</h2>
                <p>Browse our inventory, book a test drive, or ask for a trade-in valuation. Our team is here to help.</p>
            </div>
            <div class="cta-band-actions">
                <a class="btn-primary btn-on-primary" href="<?= e(u('/inventory.php')) ?>">Browse Inventory</a>
                <a class="btn-outlined btn-outline-light" href="<?= e(u('/service.php')) ?>">Book a Service</a>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
