<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/utils.php';
$pdo = db();

$pageTitle = 'Trade-In Valuation | ' . APP_NAME;
$pageDescription = 'Get a trade-in valuation for your current vehicle in Sri Lanka. Submit your details and our team will respond with an estimate.';
$activeNav = 'trade-in';
$extraScripts = ['/assets/js/forms.js'];
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(u('/index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Trade-In</span>
        </nav>
        <p class="section-kicker">Upgrade your drive</p>
        <h1 class="page-title">Trade in your vehicle</h1>
        <p class="page-lead">Share your current vehicle details and we'll get back to you with a fair valuation. Use it toward your next car from Apex Auto.</p>
    </div>
</section>

<section class="container">
    <div class="form-layout">
        <div class="card info-panel">
            <p class="section-kicker">How it works</p>
            <h2>A simple path to your next vehicle</h2>
            <p>Trading in can reduce the amount you need to finance and make upgrading easier. Our team reviews your details and contacts you with a valuation.</p>
            <div class="info-list">
                <div class="info-item">
                    <div class="info-item-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm1 7V3.5L18.5 9H15zM8 13h8v2H8v-2zm0 4h8v2H8v-2zm0-8h3v2H8V9z"/></svg>
                    </div>
                    <div>
                        <h3>1. Share your vehicle details</h3>
                        <p>Tell us the make, model, year, mileage, and condition. A photo helps us estimate more accurately.</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-item-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 100 20 10 10 0 000-20zm1 10.59 3.29 3.3-1.42 1.41L11 13.41V7h2v5.59z"/></svg>
                    </div>
                    <div>
                        <h3>2. Get a valuation response</h3>
                        <p>Our team reviews your submission and contacts you with an estimate and next steps.</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-item-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M12 2 4 5v6c0 5.55 3.84 10.74 8 12 4.16-1.26 8-6.45 8-12V5l-8-3zm-2 16-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>
                    </div>
                    <div>
                        <h3>3. Upgrade with confidence</h3>
                        <p>Apply your trade-in value toward a vehicle from our inventory and drive away with a better fit.</p>
                    </div>
                </div>
            </div>
            <div style="margin-top:24px; padding:18px; border-radius:18px; background:var(--md-sys-color-surface-container-low); border:1px solid var(--md-sys-color-outline-variant);">
                <p class="small muted" style="margin:0;"><strong style="color:var(--md-sys-color-on-surface);">Tip:</strong> Include service records and CR/ownership details in the notes to help us provide a faster, more accurate estimate.</p>
            </div>
        </div>

        <div class="card form-card">
            <p class="section-kicker">Valuation request</p>
            <h2>Tell us about your vehicle</h2>
            <p class="form-intro">Fields marked * are required. We'll only use your details to respond to this request.</p>

            <form id="tradeInForm" novalidate enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="Trade-In">

                <div class="form-grid">
                    <div class="field">
                        <label class="field-label" for="tradeName">Your full name *</label>
                        <input class="field-input" id="tradeName" name="customer_name" type="text" required autocomplete="name" placeholder="Your name">
                        <div class="field-error" data-error-for="customer_name"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="tradePhone">Phone number *</label>
                        <input class="field-input" id="tradePhone" name="phone" type="tel" required autocomplete="tel" placeholder="+94 77 123 4567">
                        <div class="field-error" data-error-for="phone"></div>
                    </div>
                    <div class="field full">
                        <label class="field-label" for="tradeEmail">Email (optional)</label>
                        <input class="field-input" id="tradeEmail" name="email" type="email" autocomplete="email" placeholder="you@example.com">
                        <div class="field-error" data-error-for="email"></div>
                    </div>

                    <div class="field">
                        <label class="field-label" for="tradeMake">Vehicle make *</label>
                        <input class="field-input" id="tradeMake" name="trade_make" type="text" required placeholder="e.g. Toyota">
                        <div class="field-error" data-error-for="trade_make"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="tradeModel">Vehicle model *</label>
                        <input class="field-input" id="tradeModel" name="trade_model" type="text" required placeholder="e.g. Aqua">
                        <div class="field-error" data-error-for="trade_model"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="tradeYear">Year of manufacture *</label>
                        <input class="field-input" id="tradeYear" name="trade_year" type="number" required min="1980" max="<?= e((string)((int)date('Y') + 1)) ?>" placeholder="e.g. 2018">
                        <div class="field-error" data-error-for="trade_year"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="tradeMileage">Mileage (km)</label>
                        <input class="field-input" id="tradeMileage" name="trade_mileage_km" type="number" min="0" step="1" placeholder="e.g. 85000">
                        <div class="field-error" data-error-for="trade_mileage_km"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="tradeCondition">Condition</label>
                        <select class="field-select" id="tradeCondition" name="trade_condition">
                            <option value="">Select condition</option>
                            <option value="Excellent">Excellent</option>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                            <option value="Needs work">Needs work</option>
                        </select>
                        <div class="field-error" data-error-for="trade_condition"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="tradeOwnership">Ownership / CR status</label>
                        <input class="field-input" id="tradeOwnership" name="trade_ownership" type="text" placeholder="e.g. First owner, CR ready">
                        <div class="field-error" data-error-for="trade_ownership"></div>
                    </div>

                    <div class="field full">
                        <label class="field-label" for="tradeInDetails">Additional details</label>
                        <textarea class="field-textarea" id="tradeInDetails" name="trade_in_details" placeholder="Service history, accidents (if any), modifications, expected price, etc."></textarea>
                        <div class="field-error" data-error-for="trade_in_details"></div>
                    </div>

                    <div class="field full">
                        <label class="field-label" for="tradePhoto">Vehicle photo (optional)</label>
                        <input class="file-input" id="tradePhoto" name="trade_in_photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                        <p class="field-hint">JPG, PNG, WEBP or GIF. Max 5MB. A clear exterior photo is helpful.</p>
                        <div class="field-error" data-error-for="trade_in_photo"></div>
                        <div class="upload-preview" id="tradePhotoPreview" aria-live="polite"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Request valuation</button>
                    <span class="small muted">We usually respond within one business day.</span>
                </div>
            </form>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
