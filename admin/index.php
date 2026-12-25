<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'sales']);
$pdo = db();

$availableStock = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Available'")->fetchColumn();
$reservedUnits = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Reserved'")->fetchColumn();
$newLeadsMonth = (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'New' AND strftime('%Y-%m', created_at) = strftime('%Y-%m', 'now', 'localtime')")->fetchColumn();
$upcomingTestDrives = (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE type = 'Test Drive' AND status IN ('New','Test Drive Booked') AND (preferred_date IS NULL OR preferred_date >= date('now','localtime'))")->fetchColumn();

$recentLeads = $pdo->query(
    "SELECT l.*, v.title AS vehicle_title
     FROM leads l
     LEFT JOIN vehicles v ON v.id = l.vehicle_id
     ORDER BY l.created_at DESC
     LIMIT 8"
)->fetchAll();

$recentVehicles = $pdo->query(
    "SELECT id, title, status, price_lkr, created_at FROM vehicles ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Dashboard | ' . APP_NAME;
$activeNav = '';
$adminActive = 'dashboard';
$adminTitle = 'Dashboard';
$adminSubtitle = 'A quick overview of stock, leads, and upcoming activity.';
include __DIR__ . '/../includes/header.php';
?>
<section class="admin-shell">
    <div class="container">
        <?php include __DIR__ . '/../includes/admin_nav.php'; ?>

        <div class="kpi-grid">
            <div class="card kpi-card">
                <div class="kpi-icon">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                </div>
                <p class="kpi-label">Available Stock</p>
                <p class="kpi-value"><?= e((string)$availableStock) ?></p>
                <p class="kpi-meta">Vehicles currently listed as available</p>
            </div>
            <div class="card kpi-card">
                <div class="kpi-icon" style="background:var(--md-sys-color-tertiary-container);color:var(--md-sys-color-on-tertiary-container);">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M17 3H7a2 2 0 00-2 2v16l7-3 7 3V5a2 2 0 00-2-2z"/></svg>
                </div>
                <p class="kpi-label">Reserved Units</p>
                <p class="kpi-value"><?= e((string)$reservedUnits) ?></p>
                <p class="kpi-meta">Units on hold pending completion</p>
            </div>
            <div class="card kpi-card">
                <div class="kpi-icon" style="background:#dcefe4;color:#1e5b3d;">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M20 4H4a2 2 0 00-2 2v12c0 1.1.9 2 2 2h16a2 2 0 002-2V6a2 2 0 00-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg>
                </div>
                <p class="kpi-label">New Leads This Month</p>
                <p class="kpi-value"><?= e((string)$newLeadsMonth) ?></p>
                <p class="kpi-meta">New inquiries/bookings created this month</p>
            </div>
            <div class="card kpi-card">
                <div class="kpi-icon" style="background:var(--md-sys-color-secondary-container);color:var(--md-sys-color-on-secondary-container);">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2zm0 16H5V9h14v11zM7 11h5v5H7z"/></svg>
                </div>
                <p class="kpi-label">Upcoming Test Drives</p>
                <p class="kpi-value"><?= e((string)$upcomingTestDrives) ?></p>
                <p class="kpi-meta">New or booked test drives to follow up</p>
            </div>
        </div>

        <div class="stack-6">
            <div class="card table-card">
                <div class="table-card-header">
                    <div>
                        <h2>Recent leads</h2>
                        <p class="small muted">Latest customer inquiries and bookings.</p>
                    </div>
                    <a class="btn-tonal btn-small" href="<?= e(u('/admin/leads.php')) ?>">Open lead inbox</a>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Status</th>
                                <th>Preferred Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentLeads)): ?>
                            <tr><td colspan="6" class="muted">No leads yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentLeads as $lead): ?>
                                <tr>
                                    <td class="nowrap"><?= e(date('Y-m-d H:i', strtotime((string)$lead['created_at']))) ?></td>
                                    <td><?= e($lead['type']) ?></td>
                                    <td>
                                        <div style="font-weight:600;"><?= e($lead['customer_name']) ?></div>
                                        <div class="small muted"><?= e($lead['phone']) ?></div>
                                    </td>
                                    <td><?= e($lead['vehicle_title'] ?: '—') ?></td>
                                    <td><span class="status-badge <?= e(match($lead['status']) { 'New' => 'badge-reserved', 'Contacted' => 'badge-neutral', 'Test Drive Booked' => 'badge-available', 'Closed' => 'badge-sold', default => 'badge-neutral' }) ?>" style="position:static;"><?= e($lead['status']) ?></span></td>
                                    <td><?= e($lead['preferred_date'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card table-card">
                <div class="table-card-header">
                    <div>
                        <h2>Recently added vehicles</h2>
                        <p class="small muted">Quick access to the latest inventory entries.</p>
                    </div>
                    <a class="btn-tonal btn-small" href="<?= e(u('/admin/vehicles.php')) ?>">Manage inventory</a>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>Status</th>
                                <th>Price</th>
                                <th>Added</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentVehicles)): ?>
                            <tr><td colspan="5" class="muted">No vehicles yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentVehicles as $v): ?>
                                <tr>
                                    <td style="font-weight:600;"><?= e($v['title']) ?></td>
                                    <td><span class="status-badge <?= e(vehicle_status_badge_class($v['status'])) ?>" style="position:static;"><?= e($v['status']) ?></span></td>
                                    <td class="nowrap"><?= e(format_lkr((int)$v['price_lkr'])) ?></td>
                                    <td class="nowrap"><?= e(date('Y-m-d', strtotime((string)$v['created_at']))) ?></td>
                                    <td><a class="table-link" href="<?= e(u('/admin/vehicles.php?edit=' . (int)$v['id'])) ?>">Edit</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
