<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login('customer');

$depId = int_param($_GET['departure'] ?? ($_POST['departure_id'] ?? ''));
$dep = $depId ? q("SELECT a.*, p.title, p.nation, p.price_per_pax, p.duration_days, p.is_active, p.image_file
                   FROM v_departure_availability a JOIN packages p ON p.package_id = a.package_id
                   WHERE a.departure_id = ?", [$depId])->fetch() : false;

if (!$dep || !(int)$dep['is_active'] || $dep['status'] !== 'open' || $dep['departure_date'] <= date('Y-m-d')) {
    flash('error', 'That departure is not open for booking. Please pick another date.');
    redirect('catalog.php');
}

$addons = q('SELECT addon_id, name, description, price, is_per_pax FROM addons WHERE is_active = 1 ORDER BY addon_id')->fetchAll();
$quoteTime = new DateTimeImmutable('now');
[$plans, $terms] = payment_options($dep['departure_date'], $quoteTime);
if (!$plans) {
    flash('error', 'The payment window has closed. Please choose a later departure.');
    redirect('catalog.php');
}
$addonById = array_column($addons, null, 'addon_id');

$errors = [];
$form = [
    'pax' => 1, 'payment_plan' => 'full', 'installment_months' => 3,
    'addons' => [], 'customer_notes' => '',
    'passengers' => [['full_name' => $user['name'], 'gender' => 'unspecified', 'nationality' => 'Filipino']],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $pax = int_param($_POST['pax'] ?? '') ?? 0;
    $plan = post_str('payment_plan', 12);
    $months = int_param($_POST['installment_months'] ?? '') ?? 0;
    $chosen = array_values(array_unique(array_filter(array_map('int_param', (array)($_POST['addons'] ?? [])))));
    $notes = post_str('customer_notes', 500);
    $rawPassengers = is_array($_POST['passengers'] ?? null) ? array_values($_POST['passengers']) : [];

    $form = ['pax' => $pax, 'payment_plan' => $plan, 'installment_months' => $months,
             'addons' => $chosen, 'customer_notes' => $notes, 'passengers' => $rawPassengers];

    if ($pax < 1 || $pax > MAX_PAX) {
        $errors[] = 'Number of travelers must be between 1 and ' . MAX_PAX . '.';
    }
    if (!isset($plans[$plan])) {
        $errors[] = 'This payment option no longer fits the departure date. Review the available options.';
    }
    if ($plan === 'installment' && !in_array($months, $terms, true)) {
        $errors[] = 'Choose a term that ends before departure.';
    }
    $chosenAddons = [];
    foreach ($chosen as $aid) {
        if (!isset($addonById[$aid])) {
            $errors[] = 'One of the selected add-ons is no longer available.';
            break;
        }
        $chosenAddons[] = $addonById[$aid];
    }
    if (count($rawPassengers) !== $pax) {
        $errors[] = 'Enter details for exactly ' . max(1, $pax) . ' passenger(s).';
    }
    $cleanPassengers = [];
    foreach ($rawPassengers as $i => $raw) {
        [$clean, $errs] = validate_passenger(is_array($raw) ? $raw : []);
        foreach ($errs as $err) {
            $errors[] = 'Passenger ' . ($i + 1) . ': ' . $err . '.';
        }
        $cleanPassengers[] = $clean;
    }

    if (!$errors) {
        $pdo = db();
        try {
            // Save booking and passenger records together
            $pdo->beginTransaction();
            // Lock departure before rechecking available seats
            $locked = q("SELECT d.departure_id, d.total_slots, d.status, d.departure_date FROM departures d WHERE d.departure_id = ? FOR UPDATE", [$depId])->fetch();
            if (!$locked || $locked['departure_date'] !== $dep['departure_date']) {
                $pdo->rollBack();
                flash('error', 'This departure changed. Check the available dates before booking.');
                redirect('catalog.php');
            }
            $booked = (int)q("SELECT COALESCE(SUM(pax),0) FROM bookings WHERE departure_id = ? AND booking_status <> 'cancelled'", [$depId])->fetchColumn();
            $left = (int)$locked['total_slots'] - $booked;
            if ($locked['status'] !== 'open' || $left < $pax) {
                $pdo->rollBack();
                $errors[] = $left > 0 ? "Only $left slot(s) are left on this departure." : 'This departure just sold out.';
            } else {
                $quote = build_quote($dep, $dep, $pax, $chosenAddons, $plan, $months, $quoteTime);
                q('INSERT INTO bookings (user_id, departure_id, pax, payment_plan, installment_months, subtotal, discount_amount,
                                         total_amount, amount_due_now, payment_deadline, customer_notes)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $user['id'], $depId, $pax, $quote['payment_plan'], $quote['installment_months'], $quote['subtotal'],
                    $quote['discount_amount'], $quote['total_amount'], $quote['amount_due_now'], $quote['payment_deadline'],
                    $notes === '' ? null : $notes,
                ]);
                $bookingId = (int)$pdo->lastInsertId();
                $invoice = sprintf('TTS-%s-%05d', date('Y'), $bookingId);
                q('UPDATE bookings SET invoice_no = ? WHERE booking_id = ?', [$invoice, $bookingId]);

                $itemStmt = $pdo->prepare('INSERT INTO booking_items (booking_id, item_type, addon_id, description, quantity, unit_price, line_total)
                                           VALUES (?, ?, ?, ?, ?, ?, ?)');
                foreach ($quote['items'] as $it) {
                    $itemStmt->execute([$bookingId, $it['item_type'], $it['addon_id'], $it['description'],
                                        $it['quantity'], $it['unit_price'], $it['line_total']]);
                }
                $paxStmt = $pdo->prepare('INSERT INTO passengers (booking_id, full_name, birth_date, gender, nationality, id_number, special_requests, is_lead)
                                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                foreach ($cleanPassengers as $i => $p) {
                    $paxStmt->execute([$bookingId, $p['full_name'], $p['birth_date'], $p['gender'], $p['nationality'],
                                       $p['id_number'], $p['special_requests'], $i === 0 ? 1 : 0]);
                }
                $pdo->commit();
                $_SESSION['just_booked'] = (int)$bookingId;
                redirect('booking.php?id=' . $bookingId);
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Booking failed: ' . $ex->getMessage());
            $errors[] = 'Something went wrong while saving your booking. Please try again.';
        }
    }
}

$title = 'Book ' . $dep['nation'];
$active = 'catalog';
require __DIR__ . '/includes/header.php';
$paxCount = max(1, min(MAX_PAX, (int)$form['pax']));
?>
<section class="panel">
    <p><a href="<?= e(url('package.php?id=' . (int)$dep['package_id'])) ?>">← Back to dates</a></p>
    <h1>Book: <?= e($dep['title']) ?></h1>
    <p class="muted"><?= e(fmt_date($dep['departure_date'], 'D, d M Y')) ?> to <?= e(fmt_date($dep['return_date'], 'D, d M Y')) ?>
        · <?= (int)$dep['slots_left'] ?> slot(s) left · <?= peso($dep['price_per_pax']) ?> per pax</p>

    <?php if ($errors): ?>
        <div class="flash flash-error"><strong>Please fix the following:</strong>
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" id="bookingForm" class="booking-grid" novalidate
          data-price="<?= e($dep['price_per_pax']) ?>" data-max="<?= min(MAX_PAX, (int)$dep['slots_left']) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="departure_id" value="<?= (int)$depId ?>">

        <div class="booking-main">
            <h2>1. Travelers &amp; payment</h2>
            <div class="grid-3">
                <label for="pax">Number of travelers (pax)
                    <input type="number" id="pax" name="pax" min="1" max="<?= min(MAX_PAX, (int)$dep['slots_left']) ?>" value="<?= $paxCount ?>" required>
                </label>
                <label for="payment_plan">Payment option
                    <select id="payment_plan" name="payment_plan">
                        <?php foreach ($plans as $k => $label): ?>
                            <option value="<?= e($k) ?>" <?= $form['payment_plan'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label for="installment_months" id="monthsWrap">Installment months
                    <select id="installment_months" name="installment_months">
                        <?php foreach ($terms as $m): ?>
                            <option value="<?= $m ?>" <?= (int)$form['installment_months'] === $m ? 'selected' : '' ?>><?= $m ?> months</option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <p class="muted small">
                <?php if (count($plans) === 1): ?>
                    Only full payment fits this departure date.
                <?php else: ?>
                    Payment options depend on the departure date.
                    <?php if ($terms): ?>All installments must finish before departure.<?php endif; ?>
                <?php endif; ?>
            </p>
            <h2>2. Add-ons (optional)</h2>
            <div class="addon-list">
                <?php foreach ($addons as $a): ?>
                    <label class="addon">
                        <input type="checkbox" name="addons[]" value="<?= (int)$a['addon_id'] ?>"
                               data-price="<?= e($a['price']) ?>" data-perpax="<?= (int)$a['is_per_pax'] ?>" data-name="<?= e($a['name']) ?>"
                               <?= in_array((int)$a['addon_id'], $form['addons'], true) ? 'checked' : '' ?>>
                        <span><strong><?= e($a['name']) ?></strong> · <?= peso($a['price']) ?> <?= (int)$a['is_per_pax'] ? 'per pax' : 'per booking' ?><br>
                        <small class="muted"><?= e($a['description']) ?></small></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <h2>3. Passenger details</h2>
            <p class="muted">One entry per traveler. The first passenger is the lead traveler.</p>
            <div id="passengerRows">
                <?php for ($i = 0; $i < $paxCount; $i++): ?>
                    <?= passenger_fields($i, is_array($form['passengers'][$i] ?? null) ? $form['passengers'][$i] : [], $i === 0) ?>
                <?php endfor; ?>
            </div>
            <template id="passengerTemplate"><?= passenger_fields(999, [], false) ?></template>

            <label for="customer_notes">Notes for the Director (optional)
                <textarea id="customer_notes" name="customer_notes" maxlength="500" rows="3"><?= e($form['customer_notes']) ?></textarea>
            </label>
        </div>

        <aside class="booking-summary panel-inner" aria-live="polite">
            <?php if ($dep['image_file']): ?><img class="detail-img" src="<?= e(url($dep['image_file'])) ?>" alt="<?= e($dep['nation']) ?>"><?php endif; ?>
            <h2>Invoice preview</h2>
            <table class="invoice-table" id="previewTable"><tbody></tbody></table>
            <p class="summary-line">Total: <strong id="pvTotal">—</strong></p>
            <p class="summary-line">First payment: <strong id="pvDue">—</strong></p>
            <p class="muted small">Due within 72 hours or by the end of the day before departure, whichever comes first.</p>
            <p class="muted small" id="pvNote"></p>
            <p class="muted small">Final amounts are calculated by our server when you submit.</p>
            <button type="submit" class="btn btn-block">Submit booking</button>
        </aside>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
