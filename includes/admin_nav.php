<?php
require_once __DIR__ . '/auth.php';
$currentAdmin = current_user();
$adminActive = $adminActive ?? '';
?>
<div class="admin-page-header">
    <div>
        <p class="section-kicker">Dealer portal</p>
        <h1><?= e($adminTitle ?? 'Dashboard') ?></h1>
        <p><?= e($adminSubtitle ?? 'Manage inventory, leads, and day-to-day dealership activity.') ?></p>
    </div>
    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <span class="meta-pill" style="background:var(--md-sys-color-surface-container-high);">
            Signed in as <?= e($currentAdmin['name'] ?? 'User') ?> (<?= e($currentAdmin['role'] ?? '') ?>)
        </span>
        <form method="post" action="<?= e(u('/admin/logout.php')) ?>" style="margin:0;">
            <?= csrf_field() ?>
            <button type="submit" class="btn-outlined btn-small">Sign out</button>
        </form>
    </div>
</div>

<nav class="admin-nav" aria-label="Admin navigation">
    <a class="admin-nav-link <?= $adminActive === 'dashboard' ? 'active' : '' ?>" href="<?= e(u('/admin/index.php')) ?>">Dashboard</a>
    <a class="admin-nav-link <?= $adminActive === 'vehicles' ? 'active' : '' ?>" href="<?= e(u('/admin/vehicles.php')) ?>">Inventory Manager</a>
    <a class="admin-nav-link <?= $adminActive === 'leads' ? 'active' : '' ?>" href="<?= e(u('/admin/leads.php')) ?>">Lead Inbox</a>
    <a class="admin-nav-link" href="<?= e(u('/index.php')) ?>" target="_blank" rel="noopener">View Website</a>
</nav>
