<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login('director');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = int_param($_POST['package_id'] ?? '');
    $action = post_str('action', 20);
    $pkg = $id ? q('SELECT package_id, title, is_active FROM packages WHERE package_id = ?', [$id])->fetch() : false;
    if (!$pkg) {
        flash('error', 'Package not found.');
    } elseif ($action === 'delete') {
        $bookingCount = (int)q('SELECT COUNT(*) FROM bookings b JOIN departures d ON d.departure_id = b.departure_id WHERE d.package_id = ?', [$id])->fetchColumn();
        if ($bookingCount > 0) {
            flash('error', "\"{$pkg['title']}\" has $bookingCount booking(s), so it can't be deleted without losing invoices. Deactivate it instead to hide it from the catalog.");
        } else {
            q('DELETE FROM packages WHERE package_id = ?', [$id]);
            flash('success', "Package \"{$pkg['title']}\" deleted.");
        }
    } elseif ($action === 'toggle') {
        q('UPDATE packages SET is_active = 1 - is_active WHERE package_id = ?', [$id]);
        flash('success', "\"{$pkg['title']}\" is now " . ((int)$pkg['is_active'] ? 'hidden from' : 'visible in') . ' the customer catalog.');
    }
    redirect('admin/packages.php');
}

$packages = q("SELECT p.*,
                      (SELECT COUNT(*) FROM departures d WHERE d.package_id = p.package_id AND d.departure_date > CURDATE() AND d.status = 'open') AS open_deps,
                      (SELECT COALESCE(SUM(a.slots_left),0) FROM v_departure_availability a WHERE a.package_id = p.package_id AND a.departure_date > CURDATE() AND a.status = 'open') AS slots_left,
                      (SELECT COUNT(*) FROM bookings b JOIN departures d ON d.departure_id = b.departure_id WHERE d.package_id = p.package_id) AS bookings
               FROM packages p ORDER BY p.is_active DESC, p.package_id")->fetchAll();

$title = 'Packages & Slots';
$active = 'packages';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <div class="panel-head">
        <h1>Tour Packages &amp; Slot Inventory</h1>
        <a class="btn" href="package-form.php">+ New package</a>
    </div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Package</th><th>Nation</th><th class="num">Price / pax</th><th>Tier</th><th class="num">Days</th>
            <th class="num">Open departures</th><th class="num">Slots left</th><th class="num">Bookings</th><th>Catalog</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($packages as $p): ?>
            <tr class="<?= (int)$p['is_active'] ? '' : 'row-muted' ?>">
                <td><a href="package-form.php?id=<?= (int)$p['package_id'] ?>"><?= e($p['title']) ?></a></td>
                <td><?= e($p['nation']) ?></td>
                <td class="num"><?= peso($p['price_per_pax']) ?></td>
                <td><?= e(tier_of($p['price_per_pax'])) ?></td>
                <td class="num"><?= (int)$p['duration_days'] ?></td>
                <td class="num"><?= (int)$p['open_deps'] ?></td>
                <td class="num"><?= (int)$p['slots_left'] ?></td>
                <td class="num"><?= (int)$p['bookings'] ?></td>
                <td><?= (int)$p['is_active'] ? status_badge('active') : status_badge('hidden') ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="package-form.php?id=<?= (int)$p['package_id'] ?>">Edit / slots</a>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="package_id" value="<?= (int)$p['package_id'] ?>">
                        <input type="hidden" name="action" value="toggle">
                        <button class="btn btn-ghost btn-small"><?= (int)$p['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <form method="post" class="inline-form" data-confirm="Delete <?= e($p['title']) ?> and all its departures? This cannot be undone.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="package_id" value="<?= (int)$p['package_id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="btn btn-danger btn-small">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
