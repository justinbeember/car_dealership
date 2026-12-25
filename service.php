<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/utils.php';
$pdo = db();

$pageTitle = 'Service Booking | ' . APP_NAME;
$pageDescription = 'Book a vehicle service or maintenance appointment at Apex Auto Sri Lanka.';
$activeNav = 'service';
$extraScripts = ['/assets/js/forms.js'];
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(u('/index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Service Booking</span>
        </nav>
        <p class="section-kicker">After-sales care</p>
        <h1 class="page-title">Book a service appointment</h1>
        <p class="page-lead">Keep your vehicle running at its best. Request a service slot and our team will confirm your appointment.</p>
    </div>
</section>

<section class="container">
    <div class="form-layout">
        <div class="card info-panel">
            <p class="section-kicker">Service &amp; maintenance</p>
            <h2>Care you can count on</h2>
            <p>From routine maintenance to diagnostics, our service team helps you protect your vehicle's performance, safety, and value.</p>
            <div class="info-list">
                <div class="info-item">
                    <div class="info-item-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/></svg>
                    </div>
                    <div>
                        <h3>Routine servicing</h3>
                        <p>Oil changes, filters, fluids, brakes, and scheduled maintenance to manufacturer recommendations.</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-item-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M7 2v11h3v9l7-12h-4l4-8z"/></svg>
                    </div>
                    <div>
                        <h3>Hybrid &amp; EV checks</h3>
                        <p>Battery health checks, diagnostics, and maintenance support for hybrid and electric vehicles.</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-item-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M19 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V5a2 2 0 00-2-2zm-7 14-5-5 1.41-1.41L12 14.17l7.59-7.59L21 8l-9 9z"/></svg>
                    </div>
                    <div>
                        <h3>Pre-purchase inspections</h3>
                        <p>Considering a vehicle? We can help assess condition and key mechanical points before you decide.</p>
                    </div>
                </div>
            </div>
            <div style="margin-top:24px; padding:18px; border-radius:18px; background:var(--md-sys-color-surface-container-low); border:1px solid var(--md-sys-color-outline-variant);">
                <p class="small muted" style="margin:0;"><strong style="color:var(--md-sys-color-on-surface);">Workshop hours:</strong> Mon–Sat, 8:30 AM – 5:30 PM. For urgent support, call <a href="tel:+94112345678">+94 11 234 5678</a>.</p>
            </div>
        </div>

        <div class="card form-card">
            <p class="section-kicker">Appointment request</p>
            <h2>Service details</h2>
            <p class="form-intro">Fill in your details and preferred date. We'll confirm the booking by phone or email.</p>

            <form id="serviceForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="Service">

                <div class="form-grid">
                    <div class="field">
                        <label class="field-label" for="svcName">Your full name *</label>
                        <input class="field-input" id="svcName" name="customer_name" type="text" required autocomplete="name" placeholder="Your name">
                        <div class="field-error" data-error-for="customer_name"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="svcPhone">Phone number *</label>
                        <input class="field-input" id="svcPhone" name="phone" type="tel" required autocomplete="tel" placeholder="+94 77 123 4567">
                        <div class="field-error" data-error-for="phone"></div>
                    </div>
                    <div class="field full">
                        <label class="field-label" for="svcEmail">Email (optional)</label>
                        <input class="field-input" id="svcEmail" name="email" type="email" autocomplete="email" placeholder="you@example.com">
                        <div class="field-error" data-error-for="email"></div>
                    </div>

                    <div class="field">
                        <label class="field-label" for="svcVehicle">Vehicle (make/model/year) *</label>
                        <input class="field-input" id="svcVehicle" name="vehicle_details" type="text" required placeholder="e.g. Toyota Aqua 2018">
                        <div class="field-error" data-error-for="vehicle_details"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="svcMileage">Current mileage (km)</label>
                        <input class="field-input" id="svcMileage" name="mileage_km" type="number" min="0" step="1" placeholder="e.g. 85000">
                        <div class="field-error" data-error-for="mileage_km"></div>
                    </div>

                    <div class="field">
                        <label class="field-label" for="svcType">Service type *</label>
                        <select class="field-select" id="svcType" name="service_type" required>
                            <option value="">Select a service</option>
                            <option value="General Service">General Service</option>
                            <option value="Oil & Filter Change">Oil &amp; Filter Change</option>
                            <option value="Brake Service">Brake Service</option>
                            <option value="Battery / Hybrid Check">Battery / Hybrid Check</option>
                            <option value="Diagnostic / Scan">Diagnostic / Scan</option>
                            <option value="AC Service">AC Service</option>
                            <option value="Detailing / Cleaning">Detailing / Cleaning</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="field-error" data-error-for="service_type"></div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="svcDate">Preferred date *</label>
                        <input class="field-input" id="svcDate" name="preferred_date" type="date" required min="<?= e(date('Y-m-d')) ?>">
                        <div class="field-error" data-error-for="preferred_date"></div>
                    </div>

                    <div class="field full">
                        <label class="field-label" for="svcMessage">Notes (optional)</label>
                        <textarea class="field-textarea" id="svcMessage" name="message" placeholder="Describe any issues, noises, warning lights, or requests..."></textarea>
                        <div class="field-error" data-error-for="message"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Request appointment</button>
                    <span class="small muted">We'll confirm availability before booking.</span>
                </div>
            </form>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
