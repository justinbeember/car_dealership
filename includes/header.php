<?php
require_once __DIR__ . '/auth.php';
$pdo = db();
$currentUser = current_user();
$flash = get_flash();
$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'Find quality new, reconditioned, and used vehicles in Sri Lanka.';
$activeNav = $activeNav ?? '';
$bodyClass = $bodyClass ?? '';
$csrf = csrf_token();
$vehicleCount = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Available'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <meta name="app-base" content="<?= e(BASE_URL) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= e(u('/assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(u('/assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(u('/assets/css/styles.css')) ?>">
    <script>
      (function(){
        try {
          var t = localStorage.getItem('apex_theme');
          if (!t) { t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
          document.documentElement.setAttribute('data-theme', t);
        } catch(e) {}
      })();
    </script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<div class="app-shell">
    <header class="top-app-bar" id="topAppBar">
        <div class="top-app-bar-inner">
            <button class="icon-btn mobile-nav-toggle" id="mobileNavToggle" aria-label="Open menu" aria-controls="mobileDrawer" aria-expanded="false">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/></svg>
            </button>
            <a class="brand" href="<?= e(u('/index.php')) ?>" aria-label="<?= e(APP_NAME) ?> home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" width="32" height="32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="2" y="2" width="28" height="28" rx="9" fill="currentColor" class="brand-mark-bg"/>
                        <path d="M8 20.5L13.2 10h1.8l5.2 10.5h-2.2l-1.1-2.3h-5.6L10.2 20.5H8zm4.1-4h3.8L14 12.4 12.1 16.5z" fill="var(--md-sys-color-on-primary)"/>
                        <path d="M21 10h2l1.8 3.2L26.6 10h2l-2.8 4.8 2.9 5.2h-2l-1.9-3.4-1.9 3.4h-2l2.9-5.2L21 10z" fill="var(--md-sys-color-on-primary)" opacity=".9"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <span class="brand-name">Apex Auto</span>
                    <span class="brand-tag">Sri Lanka</span>
                </span>
            </a>

            <nav class="main-nav" aria-label="Primary navigation">
                <a class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= e(u('/index.php')) ?>">Home</a>
                <a class="nav-link <?= $activeNav === 'inventory' ? 'active' : '' ?>" href="<?= e(u('/inventory.php')) ?>">Inventory</a>
                <a class="nav-link <?= $activeNav === 'trade-in' ? 'active' : '' ?>" href="<?= e(u('/trade-in.php')) ?>">Trade-In</a>
                <a class="nav-link <?= $activeNav === 'service' ? 'active' : '' ?>" href="<?= e(u('/service.php')) ?>">Service</a>
                <a class="nav-link <?= $activeNav === 'contact' ? 'active' : '' ?>" href="<?= e(u('/index.php#contact')) ?>">Contact</a>
            </nav>

            <div class="topbar-actions">
                <form class="quick-search" action="<?= e(u('/inventory.php')) ?>" method="get" role="search">
                    <label class="sr-only" for="quickSearchInput">Quick search vehicles</label>
                    <span class="quick-search-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M10 4a6 6 0 104.472 10.03l4.249 4.248 1.414-1.414-4.248-4.249A6 6 0 0010 4zm0 2a4 4 0 110 8 4 4 0 010-8z"/></svg>
                    </span>
                    <input id="quickSearchInput" name="q" class="quick-search-input" type="search" placeholder="Search make or model..." autocomplete="off" value="<?= e((string)($_GET['q'] ?? '')) ?>">
                </form>

                <a class="icon-badge-btn" href="<?= e(u('/inventory.php?saved=1')) ?>" id="savedVehiclesBtn" aria-label="Saved vehicles">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    <span class="badge-count" id="savedCountBadge" aria-live="polite">0</span>
                </a>

                <button class="icon-btn theme-toggle" id="themeToggle" aria-label="Switch to dark mode" aria-pressed="false" title="Toggle dark mode">
                    <svg class="icon-sun" viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M6.76 4.84l-1.8-1.79-1.41 1.41 1.79 1.8 1.42-1.42zM1 13h3v-2H1v2zm10 10h2v-3h-2v3zm9.66-18.95l-1.41-1.41-1.8 1.79 1.42 1.42 1.79-1.8zM17.24 19.16l1.8 1.79 1.41-1.41-1.79-1.8-1.42 1.42zM20 11v2h3v-2h-3zM12 6a6 6 0 100 12A6 6 0 0012 6zm-1-5h2v3h-2V1zM3.55 18.54l1.41 1.41 1.8-1.79-1.42-1.42-1.79 1.8z"/></svg>
                    <svg class="icon-moon" viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M21 12.79A9 9 0 1111.21 3c.2 0 .4 0 .6.02A7 7 0 0021 12.17c0 .21 0 .41-.01.62z"/></svg>
                </button>

                <?php if ($currentUser): ?>
                    <a class="btn-tonal btn-small hide-mobile" href="<?= e(u('/admin/index.php')) ?>">Portal</a>
                <?php else: ?>
                    <a class="btn-tonal btn-small hide-mobile" href="<?= e(u('/admin/login.php')) ?>">Dealer Login</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="topbar-meta">
            <span class="meta-pill"><span class="meta-dot"></span><?= e((string)$vehicleCount) ?> vehicles available</span>
            <span class="meta-pill subtle">Trusted dealership in Sri Lanka</span>
        </div>
    </header>

    <div class="mobile-drawer" id="mobileDrawer" aria-hidden="true">
        <div class="mobile-drawer-scrim" id="mobileDrawerScrim" data-drawer-close></div>
        <aside class="mobile-drawer-panel" role="dialog" aria-modal="true" aria-label="Mobile navigation">
            <div class="drawer-header">
                <span class="brand-name">Apex Auto</span>
                <button class="icon-btn" data-drawer-close aria-label="Close menu">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.29 19.71 2.88 18.29 9.17 12 2.88 5.71 4.29 4.29l6.3 6.3 6.29-6.3z"/></svg>
                </button>
            </div>
            <nav class="drawer-nav" aria-label="Mobile navigation">
                <a class="drawer-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= e(u('/index.php')) ?>">Home</a>
                <a class="drawer-link <?= $activeNav === 'inventory' ? 'active' : '' ?>" href="<?= e(u('/inventory.php')) ?>">Inventory</a>
                <a class="drawer-link <?= $activeNav === 'trade-in' ? 'active' : '' ?>" href="<?= e(u('/trade-in.php')) ?>">Trade-In</a>
                <a class="drawer-link <?= $activeNav === 'service' ? 'active' : '' ?>" href="<?= e(u('/service.php')) ?>">Service &amp; Booking</a>
                <a class="drawer-link" href="<?= e(u('/inventory.php?saved=1')) ?>">Saved Vehicles</a>
                <a class="drawer-link" href="<?= e(u('/admin/login.php')) ?>">Dealer Portal</a>
            </nav>
            <div class="drawer-contact">
                <p class="drawer-contact-label">Talk to us</p>
                <a class="drawer-contact-link" href="tel:+94112345678">+94 11 234 5678</a>
                <a class="drawer-contact-link" href="mailto:sales@apexauto.lk">sales@apexauto.lk</a>
            </div>
        </aside>
    </div>

    <main id="main-content" class="main-content">
        <?php if ($flash): ?>
            <div class="page-flash page-flash-<?= e($flash['type']) ?>" role="status">
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endif; ?>
