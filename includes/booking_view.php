<?php
// Customer pages must supply the owner ID
function load_booking(int $id, ?int $ownerId = null): ?array
{
    $sql = "SELECT b.*, d.departure_date, d.return_date, d.package_id, p.title, p.nation,
                   u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
            FROM bookings b
            JOIN departures d ON d.departure_id = b.departure_id
            JOIN packages p ON p.package_id = d.package_id
            JOIN users u ON u.user_id = b.user_id
            WHERE b.booking_id = ?" . ($ownerId !== null ? ' AND b.user_id = ?' : '');
    $params = $ownerId !== null ? [$id, $ownerId] : [$id];
    $row = q($sql, $params)->fetch();
    return $row ?: null;
}

function load_items(int $bookingId): array
{
    return q("SELECT * FROM booking_items WHERE booking_id = ?
              ORDER BY FIELD(item_type, 'package', 'discount', 'addon'), item_id", [$bookingId])->fetchAll();
}

function load_passengers(int $bookingId): array
{
    return q('SELECT * FROM passengers WHERE booking_id = ? ORDER BY is_lead DESC, passenger_id', [$bookingId])->fetchAll();
}

function can_customer_edit_passengers(array $b): bool
{
    return in_array($b['booking_status'], ['pending', 'confirmed'], true)
        && strtotime($b['departure_date']) - strtotime(date('Y-m-d')) >= PASSENGER_EDIT_CUTOFF * 86400;
}

function render_invoice(array $b, array $items): void
{
    $balance = max(0, (float)$b['total_amount'] - (float)$b['amount_paid']);
    ?>
    <div class="invoice">
        <div class="invoice-head">
            <div>
                <h2>Invoice <?= e($b['invoice_no']) ?></h2>
                <p class="muted">Issued <?= e(fmt_date($b['created_at'], 'd M Y, g:i A')) ?></p>
            </div>
            <div class="right">
                <?= status_badge($b['booking_status']) ?> <?= status_badge($b['payment_status']) ?>
            </div>
        </div>
        <p><strong>Billed to:</strong> <?= e($b['customer_name']) ?> · <?= e($b['customer_email']) ?> · <?= e($b['customer_phone']) ?><br>
           <strong>Trip:</strong> <?= e($b['title']) ?>, <?= e(fmt_date($b['departure_date'], 'D, d M Y')) ?> to <?= e(fmt_date($b['return_date'], 'D, d M Y')) ?><br>
           <strong>Payment option:</strong> <?= e(PAYMENT_PLANS[$b['payment_plan']] ?? $b['payment_plan']) ?>
           <?= $b['installment_months'] ? '· ' . (int)$b['installment_months'] . ' months' : '' ?></p>
        <div class="table-wrap">
        <table class="invoice-table">
            <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Amount</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr class="item-<?= e($it['item_type']) ?>">
                    <td><?= e($it['description']) ?></td>
                    <td class="num"><?= (int)$it['quantity'] ?></td>
                    <td class="num"><?= peso($it['unit_price']) ?></td>
                    <td class="num"><?= peso($it['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="3">Subtotal (fare + add-ons)</td><td class="num"><?= peso($b['subtotal']) ?></td></tr>
                <?php if ((float)$b['discount_amount'] > 0): ?>
                    <tr><td colspan="3">Group discount</td><td class="num">-<?= peso($b['discount_amount']) ?></td></tr>
                <?php endif; ?>
                <tr class="grand"><td colspan="3">Total</td><td class="num"><?= peso($b['total_amount']) ?></td></tr>
                <tr><td colspan="3">Amount paid</td><td class="num"><?= peso($b['amount_paid']) ?></td></tr>
                <tr class="grand"><td colspan="3">Balance</td><td class="num"><?= peso($balance) ?></td></tr>
            </tfoot>
        </table>
        </div>
        <?php render_deadlines($b); ?>
    </div>
    <?php
}

function render_deadlines(array $b): void
{
    $live = in_array($b['booking_status'], ['pending', 'confirmed'], true);
    if (!$live) {
        return;
    }
    $firstDue = (float)$b['amount_paid'] + 0.001 < (float)$b['amount_due_now'];
    ?>
    <div class="deadlines">
        <div class="deadline-box">
            <span class="label">Departure countdown</span>
            <span class="countdown big" data-deadline="<?= e(date('c', strtotime($b['departure_date'] . ' 00:00:00'))) ?>">
                <span class="cd-text"><?= e(fmt_date($b['departure_date'])) ?></span></span>
        </div>
        <?php if ($firstDue): ?>
            <div class="deadline-box warn">
                <span class="label">Pay <?= peso($b['amount_due_now']) ?> by <?= e(fmt_date($b['payment_deadline'], 'd M Y, g:i A')) ?></span>
                <span class="countdown big" data-deadline="<?= e(date('c', strtotime($b['payment_deadline']))) ?>">
                    <span class="cd-text"><?= e(fmt_date($b['payment_deadline'], 'd M Y, g:i A')) ?></span></span>
            </div>
        <?php elseif ($b['payment_plan'] === 'downpayment' && (float)$b['amount_paid'] + 0.001 < (float)$b['total_amount']): ?>
            <div class="deadline-box">
                <span class="label">Balance of <?= peso((float)$b['total_amount'] - (float)$b['amount_paid']) ?> due</span>
                <span class="countdown big" data-deadline="<?= e(date('c', strtotime(balance_due_date($b['departure_date']) . ' 23:59:59'))) ?>">
                    <span class="cd-text"><?= e(fmt_date(balance_due_date($b['departure_date']))) ?></span></span>
            </div>
        <?php endif; ?>
    </div>
    <?php $schedule = installment_schedule($b); if ($schedule): ?>
        <h3>Installment schedule</h3>
        <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Due</th><th class="num">Amount</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($schedule as $s): ?>
                <tr><td><?= (int)$s['no'] ?></td><td><?= e(fmt_date($s['due'], 'd M Y')) ?></td>
                    <td class="num"><?= peso($s['amount']) ?></td><td><?= $s['paid'] ? status_badge('paid') : status_badge('unpaid') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif;
}
