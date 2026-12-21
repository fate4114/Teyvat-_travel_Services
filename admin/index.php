<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login('director');

$k = q("SELECT COUNT(*) AS total_bookings,
               SUM(booking_status = 'pending')   AS pending,
               SUM(booking_status = 'confirmed') AS confirmed,
               SUM(booking_status = 'cancelled') AS cancelled,
               SUM(booking_status = 'completed') AS completed,
               COALESCE(SUM(CASE WHEN payment_status <> 'refunded' THEN amount_paid END), 0) AS revenue,
               COALESCE(SUM(CASE WHEN booking_status IN ('pending','confirmed') THEN total_amount - amount_paid END), 0) AS receivable
        FROM bookings")->fetch();
$activePackages = (int)q('SELECT COUNT(*) FROM packages WHERE is_active = 1')->fetchColumn();
$upcoming = q("SELECT COUNT(*) AS deps, COALESCE(SUM(total_slots),0) AS slots, COALESCE(SUM(booked_slots),0) AS booked
               FROM v_departure_availability WHERE status = 'open' AND departure_date > CURDATE()")->fetch();
$overdue = (int)q("SELECT COUNT(*) FROM bookings WHERE booking_status = 'pending' AND amount_paid < amount_due_now AND payment_deadline < NOW()")->fetchColumn();

$view = get_str('view', 10);
if (!in_array($view, ['queue','invoices'], true)) $view = 'dash';
$search = get_str('q', 80);
$bStatus = get_str('status', 12);
$bStatus = in_array($bStatus, BOOKING_STATUSES, true) ? $bStatus : '';
$pStatus = get_str('payment', 12);
$pStatus = in_array($pStatus, PAYMENT_STATUSES, true) ? $pStatus : '';
$nation = get_str('nation', 30);
$nation = in_array($nation, NATIONS, true) ? $nation : '';
$from = get_str('from', 10);
$from = valid_date($from) ? $from : '';
$to = get_str('to', 10);
$to = valid_date($to) ? $to : '';
$onlyOverdue = get_str('overdue', 1) === '1';
$page = max(1, int_param(get_str('page', 4)) ?? 1);
$perPage = 15;

$where = [];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(b.invoice_no LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR EXISTS
                (SELECT 1 FROM passengers ps WHERE ps.booking_id = b.booking_id AND ps.full_name LIKE ?))';
    array_push($params, $like, $like, $like, $like);
}
if ($bStatus !== '') { $where[] = 'b.booking_status = ?'; $params[] = $bStatus; }
if ($pStatus !== '') { $where[] = 'b.payment_status = ?'; $params[] = $pStatus; }
if ($nation !== '')  { $where[] = 'p.nation = ?'; $params[] = $nation; }
if ($from !== '')    { $where[] = 'd.departure_date >= ?'; $params[] = $from; }
if ($to !== '')      { $where[] = 'd.departure_date <= ?'; $params[] = $to; }
if ($onlyOverdue)    { $where[] = "b.booking_status = 'pending' AND b.amount_paid < b.amount_due_now AND b.payment_deadline < NOW()"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$baseFrom = "FROM bookings b
             JOIN users u ON u.user_id = b.user_id
             JOIN departures d ON d.departure_id = b.departure_id
             JOIN packages p ON p.package_id = d.package_id $whereSql";
$totalRows = (int)q("SELECT COUNT(*) $baseFrom", $params)->fetchColumn();
$pages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$rows = q("SELECT b.booking_id, b.invoice_no, b.pax, b.total_amount, b.amount_paid, b.amount_due_now, b.booking_status,
                  b.payment_status, b.payment_deadline, b.created_at, u.full_name, u.email, p.nation, d.departure_date
           $baseFrom
           ORDER BY FIELD(b.booking_status, 'pending', 'confirmed', 'completed', 'cancelled'), b.created_at DESC
           LIMIT ? OFFSET ?", array_merge($params, [$perPage, $offset]))->fetchAll();

$qs = function (array $override = []) use ($view, $search, $bStatus, $pStatus, $nation, $from, $to, $onlyOverdue) {
    $q = array_filter(['view'=>$view,'q' => $search, 'status' => $bStatus, 'payment' => $pStatus, 'nation' => $nation,
                       'from' => $from, 'to' => $to, 'overdue' => $onlyOverdue ? '1' : ''], fn($v) => $v !== '');
    return http_build_query(array_merge($q, $override));
};

$title = ['dash'=>'Overview', 'queue'=>'Manage bookings', 'invoices'=>'Invoices'][$view];
$active = $view;
require __DIR__ . '/../includes/header.php';
?>
<?php if ($view === 'dash'): ?>
<section class="panel">
    <h1>Operations overview</h1>
    <p class="muted">Live figures as of <?= e(date('d M Y, g:i A')) ?></p>
    <div class="kpi-grid">
        <a class="kpi" href="?">
            <span class="kpi-label">Total bookings</span>
            <span class="kpi-value"><?= (int)$k['total_bookings'] ?></span>
            <span class="kpi-sub"><?= (int)$k['completed'] ?> completed · <?= (int)$k['cancelled'] ?> cancelled</span>
        </a>
        <a class="kpi kpi-pending" href="?<?= e(http_build_query(['status' => 'pending'])) ?>">
            <span class="kpi-label">Pending</span>
            <span class="kpi-value"><?= (int)$k['pending'] ?></span>
            <span class="kpi-sub"><?= $overdue ?> past payment deadline</span>
        </a>
        <a class="kpi kpi-confirmed" href="?<?= e(http_build_query(['status' => 'confirmed'])) ?>">
            <span class="kpi-label">Confirmed</span>
            <span class="kpi-value"><?= (int)$k['confirmed'] ?></span>
            <span class="kpi-sub">upcoming trips</span>
        </a>
        <a class="kpi" href="packages.php">
            <span class="kpi-label">Active packages</span>
            <span class="kpi-value"><?= $activePackages ?></span>
            <span class="kpi-sub"><?= (int)$upcoming['deps'] ?> open departures · <?= (int)$upcoming['booked'] ?>/<?= (int)$upcoming['slots'] ?> slots sold</span>
        </a>
        <div class="kpi kpi-revenue">
            <span class="kpi-label">Total revenue (collected)</span>
            <span class="kpi-value"><?= peso($k['revenue']) ?></span>
            <span class="kpi-sub"><?= peso($k['receivable']) ?> still receivable</span>
        </div>
    </div>
</section>

<div class="insights">
<section class="panel"><span class="kicker">Reservations by status</span><h2>Booking mix</h2>
<?php foreach (BOOKING_STATUSES as $state): ?>
<div class="mix"><?= e(ucfirst($state)) ?><progress class="<?= e($state) ?>" max="<?= max(1,(int)$k['total_bookings']) ?>" value="<?= (int)$k[$state] ?>"></progress><?= (int)$k[$state] ?></div>
<?php endforeach; ?></section>
<section class="panel"><span class="kicker">Next departures</span><h2>On the calendar</h2>
<?php $calendar = q("SELECT p.nation,a.departure_date,a.slots_left FROM v_departure_availability a JOIN packages p ON p.package_id=a.package_id WHERE p.is_active=1 AND a.status='open' AND a.departure_date>CURDATE() ORDER BY a.departure_date LIMIT 4")->fetchAll();
if (!$calendar): ?><p>No upcoming departures.</p><?php endif; ?>
<?php foreach ($calendar as $trip): ?>
<div class="mix"><b><?= e(fmt_date($trip['departure_date'],'M j')) ?></b><?= e($trip['nation']) ?><span class="badge"><?= (int)$trip['slots_left'] ?> left</span></div>
<?php endforeach; ?></section></div>
<?php endif; ?>
<section class="panel">
    <?php if ($view === 'dash'): ?><h2>Booking queue</h2><?php else: ?><h1><?= e($title) ?></h1><?php endif; ?>
    <form method="get" class="filter-bar" aria-label="Search and filter bookings">
        <input type="hidden" name="view" value="<?= e($view) ?>">
        <label class="wide">Search
            <input type="search" name="q" maxlength="80" value="<?= e($search) ?>" placeholder="Invoice no., customer, email or passenger">
        </label>
        <label>Booking status
            <select name="status">
                <option value="">All</option>
                <?php foreach (BOOKING_STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $s === $bStatus ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Payment
            <select name="payment">
                <option value="">All</option>
                <?php foreach (PAYMENT_STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $s === $pStatus ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Nation
            <select name="nation">
                <option value="">All</option>
                <?php foreach (NATIONS as $n): ?>
                    <option value="<?= e($n) ?>" <?= $n === $nation ? 'selected' : '' ?>><?= e($n) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Departs from <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>to <input type="date" name="to" value="<?= e($to) ?>"></label>
        <label class="check"><input type="checkbox" name="overdue" value="1" <?= $onlyOverdue ? 'checked' : '' ?>> Overdue only</label>
        <div class="filter-actions">
            <button type="submit" class="btn">Search</button>
            <a class="btn btn-ghost" href="?view=<?= e($view) ?>">Reset</a>
        </div>
    </form>

    <p class="muted"><?= $totalRows ?> booking(s) found</p>
    <div class="table-wrap">
    <table class="queue">
        <thead><tr><th>Invoice</th><th>Customer</th><th>Trip</th><th class="num">Pax</th><th class="num">Total</th>
            <th class="num">Paid</th><?php if ($view === 'invoices'): ?><th>Balance</th><?php endif; ?><th>Status</th><th>Payment</th><th>Deadline</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r):
            $late = $r['booking_status'] === 'pending' && (float)$r['amount_paid'] < (float)$r['amount_due_now'] && strtotime($r['payment_deadline']) < time(); ?>
            <tr class="<?= $late ? 'row-late' : '' ?>">
                <td><a href="booking.php?id=<?= (int)$r['booking_id'] ?>"><?= e($r['invoice_no']) ?></a><br><small class="muted"><?= e(fmt_date($r['created_at'])) ?></small></td>
                <td><?= e($r['full_name']) ?><br><small class="muted"><?= e($r['email']) ?></small></td>
                <td><?= e($r['nation']) ?><br><small class="muted"><?= e(fmt_date($r['departure_date'])) ?></small></td>
                <td class="num"><?= (int)$r['pax'] ?></td>
                <td class="num"><?= peso($r['total_amount']) ?></td>
                <td class="num"><?= peso($r['amount_paid']) ?></td>
                <?php if ($view === 'invoices'): ?><td class="num"><?= $r['booking_status'] === 'cancelled' ? '—' : peso(max(0,$r['total_amount']-$r['amount_paid'])) ?></td><?php endif; ?>
                <td><?= status_badge($r['booking_status']) ?></td>
                <td><?= status_badge($r['payment_status']) ?></td>
                <td><?php if ($r['booking_status'] === 'pending' && first_payment_remaining($r) > 0): ?>
                        <span class="countdown" data-deadline="<?= e(date('c', strtotime($r['payment_deadline']))) ?>"><span class="cd-text"><?= e(fmt_date($r['payment_deadline'], 'd M, g:i A')) ?></span></span>
                    <?php else: ?>—<?php endif; ?></td>
                <td><a class="btn btn-small" href="booking.php?id=<?= (int)$r['booking_id'] ?>">Manage</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="10">No bookings match these filters.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Pages">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a class="<?= $i === $page ? 'current' : '' ?>" href="?<?= e($qs(['page' => $i])) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
