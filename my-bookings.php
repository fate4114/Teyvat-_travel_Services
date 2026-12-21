<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login('customer');

$status = get_str('status', 12);
$status = in_array($status, BOOKING_STATUSES, true) ? $status : '';

$sql = "SELECT b.*, d.departure_date, d.return_date, p.title, p.nation,
               (SELECT COUNT(*) FROM passengers x WHERE x.booking_id = b.booking_id) AS passenger_count
        FROM bookings b
        JOIN departures d ON d.departure_id = b.departure_id
        JOIN packages p ON p.package_id = d.package_id
        WHERE b.user_id = ?" . ($status !== '' ? ' AND b.booking_status = ?' : '') . "
        ORDER BY (b.booking_status IN ('pending','confirmed')) DESC, d.departure_date ASC";
$params = [$user['id']];
if ($status !== '') {
    $params[] = $status;
}
$bookings = q($sql, $params)->fetchAll();

$records = get_str('view', 10) === 'records';
$title = $records ? 'Passenger records' : 'My bookings';
$active = $records ? 'records' : 'bookings';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <div class="panel-head">
        <h1><?= e($title) ?></h1>
        <a class="btn" href="<?= e(url('catalog.php')) ?>">Book a new trip</a>
    </div>
    <?php if ($records): ?>
    <p class="muted">Select a reservation to review traveler details and check when edits are available.</p>
    <div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Package</th><th>Departure</th><th>Passengers</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($bookings as $b): ?>
    <tr><td><?= e($b['invoice_no']) ?></td><td><?= e($b['title']) ?></td><td><?= e(fmt_date($b['departure_date'])) ?></td><td><?= (int)$b['passenger_count'] ?> of <?= (int)$b['pax'] ?></td>
    <td><a class="btn btn-small" href="booking.php?id=<?= (int)$b['booking_id'] ?>#passengers">View passengers</a></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php if (!$bookings): ?><p>No reservations yet.</p><?php endif; ?>
    <?php else: ?>
    <nav class="filter-bar compact" aria-label="Filter bookings">
        <?php foreach (array_merge([''], BOOKING_STATUSES) as $option): ?>
            <a class="btn <?= $status === $option ? '' : 'btn-ghost' ?>" href="?status=<?= e($option) ?>"><?= $option ? e(ucfirst($option)) : 'All bookings' ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$bookings): ?>
        <p>You have no bookings yet. <a href="<?= e(url('catalog.php')) ?>">Browse packages</a> to plan your first trip.</p>
    <?php endif; ?>

    <div class="booking-cards">
    <?php foreach ($bookings as $b):
        $isLive = in_array($b['booking_status'], ['pending', 'confirmed'], true);
        $owes = first_payment_remaining($b) > 0; ?>
        <article class="booking-card">
            <header>
                <span class="invoice-no"><?= e($b['invoice_no']) ?></span>
                <?= status_badge($b['booking_status']) ?> <?= status_badge($b['payment_status']) ?>
            </header>
            <h2><?= e($b['title']) ?></h2>
            <p class="muted"><?= e(fmt_date($b['departure_date'], 'D, d M Y')) ?> – <?= e(fmt_date($b['return_date'], 'd M Y')) ?>
                · <?= (int)$b['pax'] ?> pax · <?= (int)$b['passenger_count'] ?>/<?= (int)$b['pax'] ?> passenger records</p>
            <p>Total <?= peso($b['total_amount']) ?> · Paid <?= peso($b['amount_paid']) ?></p>
            <?php if ($isLive): ?>
                <p class="countdown" data-deadline="<?= e(date('c', strtotime($b['departure_date'] . ' 00:00:00'))) ?>">
                    Departs in <span class="cd-text"><?= max(0, (int)ceil((strtotime($b['departure_date']) - time()) / 86400)) ?> days</span></p>
                <?php if ($owes): ?>
                    <p class="countdown warn" data-deadline="<?= e(date('c', strtotime($b['payment_deadline']))) ?>">
                        Pay <?= peso(first_payment_remaining($b)) ?> by <?= e(fmt_date($b['payment_deadline'], 'd M Y, g:i A')) ?>:
                        <span class="cd-text">see invoice</span></p>
                <?php endif; ?>
            <?php endif; ?>
            <a class="btn btn-small" href="<?= e(url('booking.php?id=' . (int)$b['booking_id'])) ?>">View invoice &amp; passengers</a>
        </article>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
