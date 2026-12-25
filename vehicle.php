<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/utils.php';
$pdo = db();

$slug = trim((string)($_GET['slug'] ?? ''));
if ($slug === '') {
    http_response_code(404);
    $pageTitle = 'Vehicle not found | ' . APP_NAME;
    $activeNav = 'inventory';
    include __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty-state"><h3>Vehicle not found</h3><p>The vehicle you are looking for does not exist.</p><a class="btn-primary" href="' . e(u('/inventory.php')) . '">Back to inventory</a></div></div></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE slug = ? LIMIT 1");
$stmt->execute([$slug]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    http_response_code(404);
    $pageTitle = 'Vehicle not found | ' . APP_NAME;
    $activeNav = 'inventory';
    include __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty-state"><h3>Vehicle not found</h3><p>This listing may have been removed or the link is incorrect.</p><a class="btn-primary" href="' . e(u('/inventory.php')) . '">Browse inventory</a></div></div></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$images = get_vehicle_images($pdo, (int)$vehicle['id']);
$features = json_decode((string)($vehicle['features_json'] ?? '[]'), true);
if (!is_array($features)) $features = [];

$similarStmt = $pdo->prepare(
    "SELECT v.*, (SELECT file_path FROM vehicle_images vi WHERE vi.vehicle_id = v.id ORDER BY vi.is_primary DESC, vi.sort_order ASC, vi.id ASC LIMIT 1) AS image_path
     FROM vehicles v
     WHERE v.id != ? AND (v.body_type = ? OR v.make = ?)
     ORDER BY CASE WHEN v.status = 'Available' THEN 0 ELSE 1 END, v.created_at DESC
     LIMIT 4"
);
$similarStmt->execute([(int)$vehicle['id'], $vehicle['body_type'], $vehicle['make']]);
$similarVehicles = $similarStmt->fetchAll();

$pageTitle = $vehicle['title'] . ' | ' . APP_NAME;
$pageDescription = $vehicle['title'] . ' for sale in Sri Lanka. ' . format_lkr((int)$vehicle['price_lkr']) . ', ' . format_km((int)$vehicle['mileage_km']) . ', ' . $vehicle['transmission'] . '.';
$activeNav = 'inventory';
$extraScripts = ['/assets/js/vehicle.js'];
include __DIR__ . '/includes/header.php';

$mainImage = $images[0]['file_path'] ?? '';
$statusClass = vehicle_status_badge_class($vehicle['status']);
?>
<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(u('/index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <a href="<?= e(u('/inventory.php')) ?>">Inventory</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= e($vehicle['title']) ?></span>
        </nav>
    </div>
</section>

<section class="container">
    <div class="detail-layout">
        <div class="stack-6">
            <div class="card gallery-card" id="vehicleGallery" data-vehicle-title="<?= e($vehicle['title']) ?>">
                <div class="gallery-main" id="galleryMain">
                    <?php if ($mainImage): ?>
                        <img id="galleryMainImage" src="<?= e(image_url($mainImage)) ?>" alt="<?= e($vehicle['title']) ?> main photo" loading="eager">
                    <?php else: ?>
                        <div style="width:100%;height:100%;display:grid;place-items:center;color:var(--md-sys-color-on-surface-variant);">No image available</div>
                    <?php endif; ?>
                    <?php if (count($images) > 1): ?>
                        <button type="button" class="gallery-nav-btn prev" id="galleryPrev" aria-label="Previous image">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
                        </button>
                        <button type="button" class="gallery-nav-btn next" id="galleryNext" aria-label="Next image">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="m10 6 1.41 1.41L6.83 12l4.58 4.59L10 18l6-6z"/></svg>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="gallery-main-btn" id="galleryOpenLightbox" aria-label="Open image gallery lightbox"></button>
                    <div class="gallery-counter" id="galleryCounter">1 / <?= max(1, count($images)) ?></div>
                </div>
                <?php if (count($images) > 1): ?>
                    <div class="gallery-thumbs" id="galleryThumbs" aria-label="Vehicle images">
                        <?php foreach ($images as $i => $img): ?>
                            <button type="button" class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" data-image="<?= e(image_url($img['file_path'])) ?>" aria-label="Show image <?= $i + 1 ?>">
                                <img src="<?= e(image_url($img['file_path'])) ?>" alt="<?= e($vehicle['title']) ?> thumbnail <?= $i + 1 ?>" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card card-pad">
                <div class="detail-section" style="margin-top:0;padding-top:0;border-top:0;">
                    <p class="section-kicker">Vehicle overview</p>
                    <h2 style="font:700 1.5rem/1.25 var(--md-ref-typeface-brand); margin-bottom:12px;">About this <?= e($vehicle['make'] . ' ' . $vehicle['model']) ?></h2>
                    <p class="muted" style="line-height:1.8;"><?= nl2br(e((string)$vehicle['description'])) ?></p>
                </div>

                <?php if (!empty($features)): ?>
                <div class="detail-section">
                    <h2>Key features</h2>
                    <div class="feature-list">
                        <?php foreach ($features as $feature): ?>
                            <span class="feature-tag"><?= e((string)$feature) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="stack-6">
            <div class="card detail-summary">
                <div class="detail-top">
                    <div>
                        <p class="card-make"><?= e($vehicle['make']) ?> • <?= e($vehicle['body_type']) ?></p>
                        <h1 class="page-title" style="font-size:clamp(1.8rem,3vw,2.6rem);"><?= e($vehicle['title']) ?></h1>
                    </div>
                    <span class="status-badge <?= e($statusClass) ?>" style="position:static;backdrop-filter:none;"><?= e($vehicle['status']) ?></span>
                </div>

                <p class="detail-price"><?= e(format_lkr((int)$vehicle['price_lkr'])) ?></p>
                <p class="detail-price-note">Price shown in LKR. Financing/leasing available subject to approval.</p>

                <div class="detail-badge-row">
                    <span class="pill"><strong><?= e((string)$vehicle['manufacture_year']) ?></strong> Year</span>
                    <span class="pill"><strong><?= e(format_km((int)$vehicle['mileage_km'])) ?></strong></span>
                    <span class="pill"><?= e($vehicle['fuel_type']) ?></span>
                    <span class="pill"><?= e($vehicle['transmission']) ?></span>
                    <span class="pill"><?= e($vehicle['condition']) ?></span>
                </div>

                <div class="detail-actions">
                    <button type="button" class="btn-primary" id="openTestDriveBtn" data-dialog-target="testDriveDialog" <?= $vehicle['status'] === 'Sold' ? 'disabled' : '' ?>>
                        Book Test Drive
                    </button>
                    <a class="btn-outlined" href="#inquiryForm">Send Inquiry</a>
                </div>

                <div class="icon-action-row">
                    <button type="button" class="icon-action" data-save-vehicle="<?= e((string)$vehicle['id']) ?>" aria-pressed="false">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
                        <span data-save-label>Save</span>
                    </button>
                    <button type="button" class="icon-action" id="shareVehicleBtn"
                            data-title="<?= e($vehicle['title']) ?>"
                            data-url="<?= e(u('/vehicle.php?slug=' . urlencode($vehicle['slug']))) ?>">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M18 16.08a2.91 2.91 0 00-1.96.77L8.91 12.7a3.27 3.27 0 000-1.39l7.02-4.11A2.99 2.99 0 0018 7.91a3 3 0 10-3-3c0 .23.03.45.08.66L8.06 9.68A2.99 2.99 0 006 8.91a3 3 0 100 6.18c.79 0 1.5-.31 2.06-.82l7.12 4.16c-.05.2-.08.41-.08.63A2.91 2.91 0 1018 16.08z"/></svg>
                        <span>Share</span>
                    </button>
                    <a class="icon-action" href="tel:+94112345678">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1C10.07 21 3 13.93 3 5c0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
                        <span>Call</span>
                    </a>
                </div>

                <div class="spec-table-wrap">
                    <table class="spec-table" aria-label="Vehicle specifications">
                        <tbody>
                            <tr><th>Make</th><td><?= e($vehicle['make']) ?></td></tr>
                            <tr><th>Model</th><td><?= e($vehicle['model']) ?></td></tr>
                            <tr><th>Manufacture Year</th><td><?= e((string)$vehicle['manufacture_year']) ?></td></tr>
                            <tr><th>Registration Year</th><td><?= e($vehicle['registration_year'] ? (string)$vehicle['registration_year'] : 'N/A') ?></td></tr>
                            <tr><th>Condition</th><td><?= e($vehicle['condition']) ?></td></tr>
                            <tr><th>Body Type</th><td><?= e($vehicle['body_type']) ?></td></tr>
                            <tr><th>Fuel Type</th><td><?= e($vehicle['fuel_type']) ?></td></tr>
                            <tr><th>Transmission</th><td><?= e($vehicle['transmission']) ?></td></tr>
                            <tr><th>Engine Capacity</th><td><?= e($vehicle['engine_cc'] ? number_format((int)$vehicle['engine_cc']) . ' cc' : 'N/A (Electric)') ?></td></tr>
                            <tr><th>Mileage</th><td><?= e(format_km((int)$vehicle['mileage_km'])) ?></td></tr>
                            <tr><th>CR / Ownership</th><td><?= e($vehicle['cr_status'] ?: 'Available on request') ?></td></tr>
                            <tr><th>Availability</th><td><?= e($vehicle['status']) ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card card-pad" id="inquiryFormWrap">
                <p class="section-kicker">Interested in this vehicle?</p>
                <h2 style="font:700 1.4rem/1.25 var(--md-ref-typeface-brand); margin-bottom:8px;">Send an inquiry</h2>
                <p class="form-intro" style="margin-bottom:18px;">Ask about availability, price, or paperwork. We'll get back to you soon.</p>
                <form id="inquiryForm" class="stack-4" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="type" value="Inquiry">
                    <input type="hidden" name="vehicle_id" value="<?= e((string)$vehicle['id']) ?>">
                    <div class="field">
                        <label class="field-label" for="inqName">Full name *</label>
                        <input class="field-input" id="inqName" name="customer_name" type="text" required autocomplete="name" placeholder="Your name">
                        <div class="field-error" data-error-for="customer_name"></div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label class="field-label" for="inqPhone">Phone number *</label>
                            <input class="field-input" id="inqPhone" name="phone" type="tel" required autocomplete="tel" placeholder="+94 77 123 4567">
                            <div class="field-error" data-error-for="phone"></div>
                        </div>
                        <div class="field">
                            <label class="field-label" for="inqEmail">Email (optional)</label>
                            <input class="field-input" id="inqEmail" name="email" type="email" autocomplete="email" placeholder="you@example.com">
                            <div class="field-error" data-error-for="email"></div>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="inqMessage">Message *</label>
                        <textarea class="field-textarea" id="inqMessage" name="message" required placeholder="I'm interested in this <?= e($vehicle['title']) ?>. Please share more details.">I'm interested in this <?= e($vehicle['title']) ?>. Please share more details.</textarea>
                        <div class="field-error" data-error-for="message"></div>
                    </div>
                    <button type="submit" class="btn-primary">Send inquiry</button>
                    <p class="form-note">By submitting, you agree to be contacted by Apex Auto regarding this inquiry.</p>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="section section-surface">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-kicker">Plan your purchase</p>
                <h2 class="section-title">Lease / finance calculator</h2>
                <p class="section-subtitle">Estimate your monthly installment in LKR. Adjust the down payment, term, and interest rate to match your plan.</p>
            </div>
        </div>

        <div class="card calculator-card">
            <div class="calculator-grid">
                <div class="calc-inputs">
                    <div class="field">
                        <label class="field-label" for="calcPrice">Vehicle price (LKR)</label>
                        <input class="field-input" type="number" id="calcPrice" min="0" step="10000" value="<?= e((string)$vehicle['price_lkr']) ?>">
                    </div>

                    <div class="field">
                        <div class="field-label-row">
                            <label class="field-label" for="calcDownPayment">Down payment</label>
                            <div class="segmented" role="radiogroup" aria-label="Down payment mode">
                                <button type="button" class="segmented-btn active" id="dpModeLkr" data-dp-mode="lkr" aria-pressed="true">LKR</button>
                                <button type="button" class="segmented-btn" id="dpModePct" data-dp-mode="percent" aria-pressed="false">%</button>
                            </div>
                        </div>
                        <input class="field-input" type="number" id="calcDownPayment" min="0" step="10000" value="<?= e((string)max(0, (int)round($vehicle['price_lkr'] * 0.3))) ?>">
                        <p class="field-hint" id="calcDownPaymentHint">Equivalent to 30% of vehicle price.</p>
                    </div>

                    <div class="field">
                        <div class="field-label-row">
                            <label class="field-label" for="calcTerm">Lease / loan term</label>
                            <span class="range-value" id="calcTermValue">60 months</span>
                        </div>
                        <div class="range-input-wrap">
                            <input type="range" class="price-range-input" id="calcTerm" min="12" max="84" step="12" value="60" style="--range-pct:66.67%;">
                            <input type="number" class="field-input range-number" id="calcTermNumber" min="12" max="84" step="1" value="60" aria-label="Term in months">
                        </div>
                        <p class="field-hint">12 to 84 months</p>
                    </div>

                    <div class="field">
                        <label class="field-label" for="calcRate">Annual interest rate (%)</label>
                        <input class="field-input" type="number" id="calcRate" min="0" max="40" step="0.1" value="14.5">
                        <p class="field-hint">Typical vehicle lease rates vary by bank and applicant profile.</p>
                    </div>
                </div>

                <div class="calc-result-panel" aria-live="polite">
                    <p class="calc-result-label">Estimated monthly installment</p>
                    <p class="calc-monthly" id="calcMonthly">LKR 0</p>
                    <p class="calc-monthly-note">Per month for <span id="calcMonthsLabel">60</span> months</p>

                    <div class="calc-breakdown">
                        <div class="calc-row"><span>Vehicle price</span><strong id="calcOutPrice">LKR 0</strong></div>
                        <div class="calc-row"><span>Down payment</span><strong id="calcOutDown">LKR 0</strong></div>
                        <div class="calc-row"><span>Amount to finance</span><strong id="calcOutFinance">LKR 0</strong></div>
                        <div class="calc-row"><span>Total interest (estimate)</span><strong id="calcOutInterest">LKR 0</strong></div>
                        <div class="calc-row"><span>Total payable (estimate)</span><strong id="calcOutTotal">LKR 0</strong></div>
                    </div>

                    <p class="calc-disclaimer"><strong>Estimate only.</strong> Actual monthly installment, interest rate, and approval are subject to bank/leasing company terms, documentation, and credit assessment.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($similarVehicles)): ?>
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-kicker">You may also like</p>
                <h2 class="section-title">Similar vehicles</h2>
            </div>
            <a class="btn-tonal" href="<?= e(u('/inventory.php')) ?>">View all inventory</a>
        </div>
        <div class="vehicle-grid">
            <?php foreach ($similarVehicles as $v): $img = $v['image_path'] ? image_url($v['image_path']) : ''; $detailUrl = u('/vehicle.php?slug=' . urlencode($v['slug'])); ?>
                <article class="card vehicle-card">
                    <div class="vehicle-card-media">
                        <a href="<?= e($detailUrl) ?>">
                            <?php if ($img): ?><img src="<?= e($img) ?>" alt="<?= e($v['title']) ?>" loading="lazy"><?php endif; ?>
                        </a>
                        <div class="card-badges">
                            <span class="status-badge <?= e(vehicle_status_badge_class($v['status'])) ?>"><?= e($v['status']) ?></span>
                        </div>
                        <button class="card-save-btn" data-save-vehicle="<?= e((string)$v['id']) ?>" aria-label="Save vehicle" aria-pressed="false">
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
                            <span class="card-spec"><?= e((string)$v['manufacture_year']) ?></span>
                            <span class="card-spec"><?= e(format_km((int)$v['mileage_km'])) ?></span>
                            <span class="card-spec"><?= e($v['fuel_type']) ?></span>
                        </div>
                        <div class="card-divider"></div>
                        <div class="card-footer">
                            <span class="card-location"><?= e($v['transmission']) ?></span>
                            <a class="card-link" href="<?= e($detailUrl) ?>">View details</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Test Drive Booking Dialog -->
<div class="dialog-backdrop" id="testDriveDialog" aria-hidden="true">
    <div class="dialog" role="dialog" aria-modal="true" aria-labelledby="testDriveDialogTitle">
        <div class="dialog-header">
            <div>
                <h2 id="testDriveDialogTitle">Book a test drive</h2>
            </div>
            <button type="button" class="icon-btn" data-dialog-close aria-label="Close dialog">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.29 19.71 2.88 18.29 9.17 12 2.88 5.71 4.29 4.29l6.3 6.3 6.29-6.3z"/></svg>
            </button>
        </div>
        <p class="dialog-sub">Reserve a time to experience the <strong><?= e($vehicle['title']) ?></strong>. We'll confirm availability by phone or email.</p>
        <div class="dialog-body">
            <form id="testDriveForm" class="stack-4" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="Test Drive">
                <input type="hidden" name="vehicle_id" value="<?= e((string)$vehicle['id']) ?>">
                <div class="field">
                    <label class="field-label" for="tdName">Full name *</label>
                    <input class="field-input" id="tdName" name="customer_name" type="text" required autocomplete="name">
                    <div class="field-error" data-error-for="customer_name"></div>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label class="field-label" for="tdPhone">Phone number *</label>
                        <input class="field-input" id="tdPhone" name="phone" type="tel" required autocomplete="tel" placeholder="+94 77 123 4567">
                        <div class="field-error" data-error-for="phone"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="tdEmail">Email (optional)</label>
                        <input class="field-input" id="tdEmail" name="email" type="email" autocomplete="email" placeholder="you@example.com">
                        <div class="field-error" data-error-for="email"></div>
                    </div>
                </div>
                <div class="field">
                    <label class="field-label" for="tdDate">Preferred date *</label>
                    <input class="field-input" id="tdDate" name="preferred_date" type="date" required min="<?= e(date('Y-m-d')) ?>">
                    <div class="field-error" data-error-for="preferred_date"></div>
                </div>
                <div class="field">
                    <label class="field-label" for="tdMessage">Message (optional)</label>
                    <textarea class="field-textarea" id="tdMessage" name="message" rows="3" placeholder="Preferred time, questions, etc."></textarea>
                    <div class="field-error" data-error-for="message"></div>
                </div>
                <div class="dialog-actions" style="padding:0; margin-top:8px;">
                    <button type="button" class="btn-text" data-dialog-close>Cancel</button>
                    <button type="submit" class="btn-primary">Request test drive</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Lightbox -->
<div class="lightbox" id="galleryLightbox" aria-hidden="true" role="dialog" aria-label="Image gallery">
    <div class="lightbox-inner">
        <button type="button" class="icon-btn lightbox-close" id="lightboxClose" aria-label="Close gallery">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.29 19.71 2.88 18.29 9.17 12 2.88 5.71 4.29 4.29l6.3 6.3 6.29-6.3z"/></svg>
        </button>
        <button type="button" class="icon-btn lightbox-nav prev" id="lightboxPrev" aria-label="Previous image">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
        </button>
        <img id="lightboxImage" src="" alt="">
        <button type="button" class="icon-btn lightbox-nav next" id="lightboxNext" aria-label="Next image">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="m10 6 1.41 1.41L6.83 12l4.58 4.59L10 18l6-6z"/></svg>
        </button>
        <p class="lightbox-caption" id="lightboxCaption"></p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>