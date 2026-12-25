<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'sales']);
$pdo = db();

$type = trim((string)($_GET['type'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));

$allowedTypes = ['Inquiry', 'Test Drive', 'Trade-In', 'Service'];
$allowedStatuses = ['New', 'Contacted', 'Test Drive Booked', 'Closed'];
if ($type !== '' && !in_array($type, $allowedTypes, true)) $type = '';
if ($status !== '' && !in_array($status, $allowedStatuses, true)) $status = '';

$where = [];
$params = [];
if ($type !== '') { $where[] = 'l.type = :type'; $params[':type'] = $type; }
if ($status !== '') { $where[] = 'l.status = :status'; $params[':status'] = $status; }
if ($q !== '') {
    $where[] = '(l.customer_name LIKE :q OR l.phone LIKE :q OR l.email LIKE :q OR l.message LIKE :q OR v.title LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare(
    "SELECT l.*, v.title AS vehicle_title, v.slug AS vehicle_slug
     FROM leads l
     LEFT JOIN vehicles v ON v.id = l.vehicle_id
     {$whereSql}
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT 200"
);
$stmt->execute($params);
$leads = $stmt->fetchAll();

$counts = [
    'total' => (int)$pdo->query("SELECT COUNT(*) FROM leads")->fetchColumn(),
    'new' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status = 'New'")->fetchColumn(),
    'test_drives' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE type = 'Test Drive' AND status IN ('New','Test Drive Booked')")->fetchColumn(),
];

$pageTitle = 'Lead Inbox | ' . APP_NAME;
$activeNav = '';
$adminActive = 'leads';
$adminTitle = 'Lead Inbox';
$adminSubtitle = 'Track inquiries, test drives, trade-ins, and service requests in one place.';
$extraScripts = ['/assets/js/admin.js'];
include __DIR__ . '/../includes/header.php';
?>
<section class="admin-shell">
    <div class="container">
        <?php include __DIR__ . '/../includes/admin_nav.php'; ?>

        <div class="kpi-grid" style="grid-template-columns: repeat(3, minmax(0,1fr)); margin-bottom:24px;">
            <div class="card kpi-card">
                <p class="kpi-label">Total Leads</p>
                <p class="kpi-value"><?= e((string)$counts['total']) ?></p>
                <p class="kpi-meta">All lead records</p>
            </div>
            <div class="card kpi-card">
                <p class="kpi-label">New Leads</p>
                <p class="kpi-value"><?= e((string)$counts['new']) ?></p>
                <p class="kpi-meta">Needs first response</p>
            </div>
            <div class="card kpi-card">
                <p class="kpi-label">Open Test Drives</p>
                <p class="kpi-value"><?= e((string)$counts['test_drives']) ?></p>
                <p class="kpi-meta">New or booked test drive requests</p>
            </div>
        </div>

        <div class="card admin-form-card" style="padding:20px;">
            <form method="get" action="<?= e(u('/admin/leads.php')) ?>" class="toolbar" style="margin-bottom:0;">
                <div class="field" style="min-width:220px; flex:1;">
                    <label class="sr-only" for="leadQ">Search leads</label>
                    <input class="field-input" id="leadQ" name="q" type="search" placeholder="Search name, phone, email, message..." value="<?= e($q) ?>">
                </div>
                <div class="field" style="min-width:180px;">
                    <label class="sr-only" for="leadType">Lead type</label>
                    <select class="field-select" id="leadType" name="type">
                        <option value="">All types</option>
                        <?php foreach ($allowedTypes as $t): ?>
                            <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="min-width:200px;">
                    <label class="sr-only" for="leadStatus">Lead status</label>
                    <select class="field-select" id="leadStatus" name="status">
                        <option value="">All statuses</option>
                        <?php foreach ($allowedStatuses as $s): ?>
                            <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-primary btn-small">Filter</button>
                <a class="btn-outlined btn-small" href="<?= e(u('/admin/leads.php')) ?>">Reset</a>
            </form>
        </div>

        <div class="card table-card">
            <div class="table-card-header">
                <div>
                    <h2>Leads</h2>
                    <p class="small muted"><?= e((string)count($leads)) ?> lead(s) shown<?= ($type || $status || $q) ? ' for current filters' : '' ?>.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table" id="leadsTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Customer</th>
                            <th>Vehicle / Request</th>
                            <th>Preferred Date</th>
                            <th>Status</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($leads)): ?>
                        <tr><td colspan="7" class="muted">No leads found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($leads as $lead): ?>
                            <tr data-lead-row="<?= e((string)$lead['id']) ?>">
                                <td class="nowrap">
                                    <div><?= e(date('Y-m-d', strtotime((string)$lead['created_at']))) ?></div>
                                    <div class="small muted"><?= e(date('H:i', strtotime((string)$lead['created_at']))) ?></div>
                                </td>
                                <td>
                                    <span class="status-badge <?= e(match($lead['type']) {
                                        'Test Drive' => 'badge-available',
                                        'Trade-In' => 'badge-reserved',
                                        'Service' => 'badge-neutral',
                                        default => 'badge-neutral'
                                    }) ?>" style="position:static;"><?= e($lead['type']) ?></span>
                                </td>
                                <td>
                                    <div style="font-weight:600; color:var(--md-sys-color-on-surface);"><?= e($lead['customer_name']) ?></div>
                                    <div class="small"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$lead['phone'])) ?>"><?= e($lead['phone']) ?></a></div>
                                    <?php if (!empty($lead['email'])): ?>
                                        <div class="small"><a href="mailto:<?= e($lead['email']) ?>"><?= e($lead['email']) ?></a></div>
                                    <?php endif; ?>
                                </td>
                                <td style="min-width:260px;">
                                    <?php if (!empty($lead['vehicle_title'])): ?>
                                        <div style="font-weight:600; margin-bottom:4px;">
                                            <a href="<?= e(u('/vehicle.php?slug=' . urlencode((string)$lead['vehicle_slug']))) ?>" target="_blank" rel="noopener"><?= e($lead['vehicle_title']) ?></a>
                                        </div>
                                    <?php else: ?>
                                        <div style="font-weight:600; margin-bottom:4px; color:var(--md-sys-color-on-surface-variant);">General / no vehicle</div>
                                    <?php endif; ?>
                                    <?php if (!empty($lead['message'])): ?>
                                        <details>
                                            <summary class="small" style="cursor:pointer; color:var(--md-sys-color-primary);">View message</summary>
                                            <div class="small muted" style="margin-top:8px; white-space:pre-wrap; line-height:1.7;"><?= e((string)$lead['message']) ?></div>
                                        </details>
                                    <?php endif; ?>
                                    <?php if (!empty($lead['trade_in_details'])): ?>
                                        <details style="margin-top:6px;">
                                            <summary class="small" style="cursor:pointer; color:var(--md-sys-color-primary);">Trade-in details</summary>
                                            <div class="small muted" style="margin-top:8px; white-space:pre-wrap; line-height:1.7;"><?= e((string)$lead['trade_in_details']) ?></div>
                                        </details>
                                    <?php endif; ?>
                                </td>
                                <td class="nowrap"><?= e($lead['preferred_date'] ?: '—') ?></td>
                                <td>
                                    <select class="status-select js-lead-status" data-lead-id="<?= e((string)$lead['id']) ?>" aria-label="Status for lead <?= e((string)$lead['id']) ?>">
                                        <?php foreach ($allowedStatuses as $s): ?>
                                            <option value="<?= e($s) ?>" <?= $lead['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td style="min-width:240px;">
                                    <div class="stack-4" style="gap:8px;">
                                        <textarea class="inline-note-input js-lead-notes" data-lead-id="<?= e((string)$lead['id']) ?>" rows="2" placeholder="Internal notes..."><?= e((string)$lead['notes']) ?></textarea>
                                        <div>
                                            <button type="button" class="mini-btn primary js-save-lead-notes" data-lead-id="<?= e((string)$lead['id']) ?>">Save note</button>
                                            <span class="small muted js-note-status" data-note-status="<?= e((string)$lead['id']) ?>" aria-live="polite"></span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
