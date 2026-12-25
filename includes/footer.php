    </main>

    <footer class="site-footer" id="contact">
        <div class="footer-inner">
            <div class="footer-brand-col">
                <div class="footer-brand">
                    <span class="brand-mark small" aria-hidden="true">
                        <svg viewBox="0 0 32 32" width="28" height="28" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="2" y="2" width="28" height="28" rx="9" fill="currentColor" class="brand-mark-bg"/>
                            <path d="M8 20.5L13.2 10h1.8l5.2 10.5h-2.2l-1.1-2.3h-5.6L10.2 20.5H8zm4.1-4h3.8L14 12.4 12.1 16.5z" fill="var(--md-sys-color-on-primary)"/>
                        </svg>
                    </span>
                    <span class="brand-name">Apex Auto</span>
                </div>
                <p class="footer-about">A trusted car dealership in Sri Lanka for quality new, reconditioned, and used vehicles. Transparent pricing, verified condition reports, and support from inquiry to delivery.</p>
                <div class="footer-badges">
                    <span class="trust-pill">Verified CR Status</span>
                    <span class="trust-pill">Trade-Ins Welcome</span>
                    <span class="trust-pill">Lease Assistance</span>
                </div>
            </div>
            <div class="footer-col">
                <h3 class="footer-heading">Explore</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(u('/inventory.php')) ?>">Browse Inventory</a></li>
                    <li><a href="<?= e(u('/inventory.php?condition=Brand+New')) ?>">Brand New</a></li>
                    <li><a href="<?= e(u('/inventory.php?condition=Reconditioned')) ?>">Reconditioned</a></li>
                    <li><a href="<?= e(u('/trade-in.php')) ?>">Trade-In Valuation</a></li>
                    <li><a href="<?= e(u('/service.php')) ?>">Service Booking</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3 class="footer-heading">Visit / Contact</h3>
                <ul class="footer-contact">
                    <li><span class="footer-label">Showroom</span><span>123 Baseline Road, Colombo 05, Sri Lanka</span></li>
                    <li><span class="footer-label">Phone</span><a href="tel:+94112345678">+94 11 234 5678</a></li>
                    <li><span class="footer-label">WhatsApp</span><a href="https://wa.me/94771234567" target="_blank" rel="noopener">+94 77 123 4567</a></li>
                    <li><span class="footer-label">Email</span><a href="mailto:sales@apexauto.lk">sales@apexauto.lk</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3 class="footer-heading">Hours</h3>
                <ul class="footer-contact">
                    <li><span class="footer-label">Mon - Sat</span><span>8:30 AM - 6:00 PM</span></li>
                    <li><span class="footer-label">Sunday</span><span>By appointment</span></li>
                </ul>
                <p class="footer-note">Prices shown in LKR. Vehicle availability subject to prior sale.</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</p>
            <p class="footer-bottom-links">
                <a href="<?= e(u('/admin/login.php')) ?>">Dealer Portal</a>
                <span aria-hidden="true">•</span>
                <span>Built with PHP, SQLite &amp; M3-style design</span>
            </p>
        </div>
    </footer>
</div>

<div id="snackbar" class="snackbar" role="status" aria-live="polite" aria-atomic="true"></div>
<script src="<?= e(u('/assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $script): ?>
        <script src="<?= e(str_starts_with($script, 'http') ? $script : u($script)) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
