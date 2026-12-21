<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login('customer');

$id = int_param($_GET['id'] ?? ($_POST['booking_id'] ?? ''));
$b = $id ? load_booking($id, $user['id']) : null;
if (!$b) {
    http_response_code(404);
    $title = 'Booking not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="panel"><h1>Booking not found</h1><p><a href="' . e(url('my-bookings.php')) . '">Back to My Bookings</a></p></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action', 20) === 'cancel') {
    require_post_csrf();
    if ($b['booking_status'] === 'pending' && (float)$b['amount_paid'] == 0.0) {
        q("UPDATE bookings SET booking_status = 'cancelled' WHERE booking_id = ? AND user_id = ? AND booking_status = 'pending'",
          [$id, $user['id']]);
        flash('success', 'Booking ' . $b['invoice_no'] . ' was cancelled and its slots were released.');
    } else {
        flash('error', 'Only unpaid pending bookings can be cancelled online. Please contact the Director.');
    }
    redirect('booking.php?id=' . $id);
}

$items = load_items($id);
$passengers = load_passengers($id);

$title = 'Invoice ' . $b['invoice_no'];
$active = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<?php if (($_SESSION['just_booked'] ?? null) === (int)$id && $b['booking_status'] === 'pending'):
    unset($_SESSION['just_booked']); ?>
    <section class="panel confirmation">
        <span class="badge badge-confirmed">✓ Booking received</span>
        <h1>Your seats are on hold, <?= e($user['name']) ?>.</h1>
        <p><?= e($b['title']) ?> · <?= e(fmt_date($b['departure_date'])) ?> · <?= (int)$b['pax'] ?> traveler(s)</p>
        <h2><?= e($b['invoice_no']) ?></h2>
        <p>Pay <?= peso(first_payment_remaining($b)) ?> by <?= e(fmt_date($b['payment_deadline'], 'd M Y, g:i A')) ?> (Manila time).</p>
        <a class="btn btn-ghost" href="#invoice">View invoice</a><a class="btn" href="my-bookings.php">Go to My bookings →</a>
    </section>
<?php endif; ?>
<section class="panel" id="invoice">
    <p><a href="<?= e(url('my-bookings.php')) ?>">← My Bookings</a></p>
    <?php render_invoice($b, $items); ?>
    <?php if ($b['customer_notes']): ?><p><strong>Your notes:</strong> <?= e($b['customer_notes']) ?></p><?php endif; ?>
    <?php if ($b['director_notes']): ?><p><strong>Message from the Director:</strong> <?= e($b['director_notes']) ?></p><?php endif; ?>
    <p class="muted small">Pay through GCash, bank deposit or at our office, quoting <?= e($b['invoice_no']) ?>. The Director confirms your booking once payment is received.</p>
    <?php if ($b['booking_status'] === 'pending' && (float)$b['amount_paid'] == 0.0): ?>
        <form method="post" class="inline-form" data-confirm="Cancel booking <?= e($b['invoice_no']) ?>? This releases your slots.">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="btn btn-danger">Cancel this booking</button>
        </form>
    <?php endif; ?>
</section>

<section class="panel" id="passengers">
    <div class="panel-head">
        <h2>Passenger records (<?= count($passengers) ?>/<?= (int)$b['pax'] ?>)</h2>
        <?php if (can_customer_edit_passengers($b)): ?>
            <a class="btn btn-small" href="<?= e(url('passengers-edit.php?booking=' . (int)$id)) ?>">Edit passengers</a>
        <?php endif; ?>
    </div>
    <?php if (count($passengers) < (int)$b['pax'] && can_customer_edit_passengers($b)): ?>
        <div class="flash flash-info">Your manifest is missing <?= (int)$b['pax'] - count($passengers) ?> passenger(s). Please complete it.</div>
    <?php endif; ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Birth date</th><th>Gender</th><th>Nationality</th><th>Passport / ID</th><th>Requests</th></tr></thead>
        <tbody>
        <?php foreach ($passengers as $p): ?>
            <tr>
                <td><?= e($p['full_name']) ?><?= (int)$p['is_lead'] ? ' <span class="tag">Lead</span>' : '' ?></td>
                <td><?= e(fmt_date($p['birth_date'])) ?></td>
                <td><?= e(GENDERS[$p['gender']] ?? $p['gender']) ?></td>
                <td><?= e($p['nationality']) ?></td>
                <td><?= e($p['id_number']) ?></td>
                <td><?= e($p['special_requests']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php if (!can_customer_edit_passengers($b)): ?>
        <p class="muted small">Passenger details are locked <?= PASSENGER_EDIT_CUTOFF ?> days before departure and for cancelled or completed trips.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
