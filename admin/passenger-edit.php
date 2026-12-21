<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login('director');

$pid = int_param($_GET['id'] ?? ($_POST['passenger_id'] ?? ''));
$p = $pid ? q('SELECT ps.*, b.invoice_no FROM passengers ps JOIN bookings b ON b.booking_id = ps.booking_id WHERE ps.passenger_id = ?', [$pid])->fetch() : false;
if (!$p) {
    flash('error', 'Passenger not found.');
    redirect('admin/passengers.php');
}
$errors = [];
$form = $p;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $raw = is_array($_POST['passengers'][0] ?? null) ? $_POST['passengers'][0] : [];
    [$clean, $errors] = validate_passenger($raw);
    $form = array_merge($p, $clean);
    if (!$errors) {
        q('UPDATE passengers SET full_name = ?, birth_date = ?, gender = ?, nationality = ?, id_number = ?, special_requests = ? WHERE passenger_id = ?',
          [$clean['full_name'], $clean['birth_date'], $clean['gender'], $clean['nationality'], $clean['id_number'], $clean['special_requests'], $pid]);
        flash('success', 'Passenger ' . $clean['full_name'] . ' updated.');
        redirect('admin/booking.php?id=' . (int)$p['booking_id'] . '#passengers');
    }
}

$title = 'Edit passenger';
$active = 'passengers';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel editor">
    <p><a href="booking.php?id=<?= (int)$p['booking_id'] ?>#passengers">← Booking <?= e($p['invoice_no']) ?></a></p>
    <h1>Edit passenger</h1>
    <?php if ($errors): ?>
        <div class="flash flash-error"><ul><?php foreach ($errors as $err): ?><li><?= e(ucfirst($err)) ?>.</li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="passenger_id" value="<?= (int)$pid ?>">
        <?= passenger_fields(0, $form, (bool)$p['is_lead']) ?>
        <button class="btn">Save passenger</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
