<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login('director');

$id = int_param($_GET['id'] ?? ($_POST['booking_id'] ?? ''));
$b = $id ? load_booking($id) : null;
if (!$b) {
    flash('error', 'Booking not found.');
    redirect('admin/index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = post_str('action', 20);

    if ($action === 'update') {
        $newStatus = post_str('booking_status', 12);
        $newPay = post_str('payment_status', 12);
        $paidRaw = str_replace(',', '', post_str('amount_paid', 20));
        $notes = post_str('director_notes', 500);

        if (!in_array($newStatus, BOOKING_STATUSES, true)) {
            $errors[] = 'Choose a valid booking status.';
        }
        if (!in_array($newPay, array_merge(['auto'], PAYMENT_STATUSES), true)) {
            $errors[] = 'Choose a valid payment status.';
        }
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $paidRaw)) {
            $errors[] = 'Amount paid must be a number with up to 2 decimals.';
        }
        $paid = (float)$paidRaw;
        $total = (float)$b['total_amount'];
        if ($paid > $total + 0.001) {
            $errors[] = 'Amount paid cannot be more than the invoice total (' . peso($total) . ').';
        }
        if (!$errors) {
            $derived = $paid <= 0 ? 'unpaid' : ($paid + 0.001 >= $total ? 'paid' : 'partial');
            if ($newPay === 'auto') {
                $newPay = $derived;
            } elseif ($newPay !== 'refunded' && $newPay !== $derived) {
                $errors[] = "Payment status \"$newPay\" does not match the amount paid (" . peso($paid) . " of " . peso($total) . "). Use \"Auto\" or fix the amount.";
            }
        }
        if (!$errors && $b['booking_status'] === 'cancelled' && $newStatus !== 'cancelled') {
            $left = (int)q('SELECT slots_left FROM v_departure_availability WHERE departure_id = ?', [(int)$b['departure_id']])->fetchColumn();
            if ($left < (int)$b['pax']) {
                $errors[] = "Cannot re-activate: only $left slot(s) left on this departure.";
            }
        }
        if (!$errors) {
            q('UPDATE bookings SET booking_status = ?, payment_status = ?, amount_paid = ?, director_notes = ? WHERE booking_id = ?',
              [$newStatus, $newPay, number_format($paid, 2, '.', ''), $notes === '' ? null : $notes, $id]);
            flash('success', 'Booking ' . $b['invoice_no'] . ' updated.');
            redirect('admin/booking.php?id=' . $id);
        }
    } elseif ($action === 'delete_passenger') {
        $pid = int_param($_POST['passenger_id'] ?? '');
        $n = $pid ? q('DELETE FROM passengers WHERE passenger_id = ? AND booking_id = ?', [$pid, $id])->rowCount() : 0;
        flash($n ? 'success' : 'error', $n ? 'Passenger removed from the manifest.' : 'Passenger not found.');
        redirect('admin/booking.php?id=' . $id . '#passengers');
    }
}

$items = load_items($id);
$passengers = load_passengers($id);

$title = 'Booking ' . $b['invoice_no'];
$active = 'queue';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <p><a href="index.php">← Booking queue</a></p>
    <?php if ($errors): ?>
        <div class="flash flash-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <div class="two-col">
        <div><?php render_invoice($b, $items); ?>
            <?php if ($b['customer_notes']): ?><p><strong>Customer notes:</strong> <?= e($b['customer_notes']) ?></p><?php endif; ?>
        </div>
        <form method="post" class="panel-inner stack-form" novalidate>
            <h2>Update status</h2>
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
            <input type="hidden" name="action" value="update">
            <label for="booking_status">Booking status</label>
            <select id="booking_status" name="booking_status">
                <?php foreach (BOOKING_STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $s === $b['booking_status'] ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="amount_paid">Amount paid (₱) <small class="muted">of <?= peso($b['total_amount']) ?></small></label>
            <input id="amount_paid" name="amount_paid" inputmode="decimal" value="<?= e(number_format((float)$b['amount_paid'], 2, '.', '')) ?>">
            <div class="quick-fill">
                <button type="button" class="btn btn-ghost btn-small" data-fill="amount_paid" data-value="<?= e(number_format((float)$b['amount_due_now'], 2, '.', '')) ?>">First payment</button>
                <button type="button" class="btn btn-ghost btn-small" data-fill="amount_paid" data-value="<?= e(number_format((float)$b['total_amount'], 2, '.', '')) ?>">Paid in full</button>
            </div>
            <label for="payment_status">Payment status</label>
            <select id="payment_status" name="payment_status">
                <option value="auto">Auto (from amount paid)</option>
                <?php foreach (PAYMENT_STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $s === $b['payment_status'] ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="director_notes">Note to customer</label>
            <textarea id="director_notes" name="director_notes" rows="3" maxlength="500"><?= e($b['director_notes']) ?></textarea>
            <button type="submit" class="btn">Save changes</button>
        </form>
    </div>
</section>

<section class="panel" id="passengers">
    <h2>Passenger manifest (<?= count($passengers) ?>/<?= (int)$b['pax'] ?>)</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Birth date</th><th>Gender</th><th>Nationality</th><th>Passport / ID</th><th>Requests</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($passengers as $p): ?>
            <tr>
                <td><?= e($p['full_name']) ?><?= (int)$p['is_lead'] ? ' <span class="tag">Lead</span>' : '' ?></td>
                <td><?= e(fmt_date($p['birth_date'])) ?></td>
                <td><?= e(GENDERS[$p['gender']] ?? $p['gender']) ?></td>
                <td><?= e($p['nationality']) ?></td>
                <td><?= e($p['id_number']) ?></td>
                <td><?= e($p['special_requests']) ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="passenger-edit.php?id=<?= (int)$p['passenger_id'] ?>">Edit</a>
                    <form method="post" class="inline-form" data-confirm="Delete the passenger record for <?= e($p['full_name']) ?>? The seat stays reserved and the invoice total stays the same.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
                        <input type="hidden" name="action" value="delete_passenger">
                        <input type="hidden" name="passenger_id" value="<?= (int)$p['passenger_id'] ?>">
                        <button type="submit" class="btn btn-danger btn-small">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$passengers): ?><tr><td colspan="7">No passenger records.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
