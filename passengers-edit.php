<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login('customer');

$id = int_param($_GET['booking'] ?? ($_POST['booking_id'] ?? ''));
$b = $id ? load_booking($id, $user['id']) : null;
if (!$b || !can_customer_edit_passengers($b)) {
    flash('error', 'Passenger details for this booking can no longer be edited online.');
    redirect($b ? 'booking.php?id=' . $id : 'my-bookings.php');
}
$existing = load_passengers($id);
$existingById = array_column($existing, null, 'passenger_id');
$rows = $existing;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $raw = is_array($_POST['passengers'] ?? null) ? array_values($_POST['passengers']) : [];
    $raw = array_slice($raw, 0, (int)$b['pax']);
    $clean = [];
    foreach ($raw as $i => $r) {
        $r = is_array($r) ? $r : [];
        [$c, $errs] = validate_passenger($r);
        $pid = int_param($r['passenger_id'] ?? '');
        if ($pid !== null && !isset($existingById[$pid])) {
            $errors[] = 'Passenger ' . ($i + 1) . ' does not belong to this booking.';
        }
        foreach ($errs as $err) {
            $errors[] = 'Passenger ' . ($i + 1) . ': ' . $err . '.';
        }
        $c['passenger_id'] = $pid;
        $clean[] = $c;
    }
    $rows = $clean;
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $upd = $pdo->prepare('UPDATE passengers SET full_name = ?, birth_date = ?, gender = ?, nationality = ?, id_number = ?, special_requests = ?
                              WHERE passenger_id = ? AND booking_id = ?');
        $ins = $pdo->prepare('INSERT INTO passengers (booking_id, full_name, birth_date, gender, nationality, id_number, special_requests, is_lead)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $hasLead = (bool)array_filter($existing, fn($p) => (int)$p['is_lead'] === 1);
        foreach ($clean as $c) {
            $vals = [$c['full_name'], $c['birth_date'], $c['gender'], $c['nationality'], $c['id_number'], $c['special_requests']];
            if ($c['passenger_id']) {
                $upd->execute([...$vals, $c['passenger_id'], $id]);
            } else {
                $ins->execute([$id, ...$vals, $hasLead ? 0 : 1]);
                $hasLead = true;
            }
        }
        $pdo->commit();
        flash('success', 'Passenger records updated.');
        redirect('booking.php?id=' . $id);
    }
}

while (count($rows) < (int)$b['pax']) {
    $rows[] = ['gender' => 'unspecified'];
}

$title = 'Edit passengers';
$active = 'records';
require __DIR__ . '/includes/header.php';
?>
<section class="panel editor">
    <p><a href="<?= e(url('booking.php?id=' . (int)$id)) ?>">← Back to invoice <?= e($b['invoice_no']) ?></a></p>
    <h1>Edit passengers · <?= e($b['invoice_no']) ?></h1>
    <p class="muted"><?= e($b['title']) ?> · departs <?= e(fmt_date($b['departure_date'], 'D, d M Y')) ?> · <?= (int)$b['pax'] ?> pax</p>
    <?php if ($errors): ?>
        <div class="flash flash-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
        <?php foreach ($rows as $i => $p): ?>
            <?= passenger_fields($i, $p, $i === 0) ?>
        <?php endforeach; ?>
        <button type="submit" class="btn">Save passengers</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
