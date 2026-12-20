<?php
require __DIR__ . '/includes/bootstrap.php';

$id = int_param($_GET['id'] ?? '');
$pkg = $id ? q('SELECT * FROM packages WHERE package_id = ? AND is_active = 1', [$id])->fetch() : false;
if (!$pkg) {
    http_response_code(404);
    $title = 'Package not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="panel"><h1>Package not found</h1><p><a href="' . e(url('catalog.php')) . '">Back to catalog</a></p></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$departures = q("SELECT * FROM v_departure_availability
                 WHERE package_id = ? AND departure_date > CURDATE() AND status <> 'cancelled'
                 ORDER BY departure_date", [$id])->fetchAll();

$title = $pkg['title'];
$active = 'catalog';
require __DIR__ . '/includes/header.php';
?>
<section class="panel package-detail">
    <?php if ($pkg['image_file']): ?>
        <img src="<?= e(url($pkg['image_file'])) ?>" alt="<?= e($pkg['nation']) ?>" class="detail-img">
    <?php endif; ?>
    <div>
        <p><a href="<?= e(url('catalog.php')) ?>">← All packages</a></p>
        <h1><?= e($pkg['title']) ?></h1>
        <p class="price"><?= peso($pkg['price_per_pax']) ?> <small>/ pax · <?= (int)$pkg['duration_days'] ?> days ·
            <?= e(tier_of($pkg['price_per_pax'])) ?> tier</small></p>
        <p><?= nl2br(e($pkg['description'])) ?></p>
        <?php if ($pkg['inclusions']): ?><p><strong>Inclusions:</strong> <?= e($pkg['inclusions']) ?></p><?php endif; ?>
        <p class="muted">Groups of 5 or more get 10% off the fare.</p>
        <?php if ($pkg['detail_page']): ?>
            <p><a href="<?= e(url($pkg['detail_page'])) ?>">See the full <?= e($pkg['nation']) ?> guide</a></p>
        <?php endif; ?>
    </div>
</section>

<section class="panel">
    <h2>Departure dates &amp; slot availability</h2>
    <?php if (!$departures): ?>
        <p>No upcoming departures for this package yet. Check back soon.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Departure</th><th>Return</th><th>Slots left</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($departures as $d):
                $left = (int)$d['slots_left'];
                $bookable = $d['status'] === 'open' && $left > 0; ?>
                <tr>
                    <td><?= e(fmt_date($d['departure_date'], 'D, d M Y')) ?></td>
                    <td><?= e(fmt_date($d['return_date'], 'D, d M Y')) ?></td>
                    <td><?= $left ?> / <?= (int)$d['total_slots'] ?></td>
                    <td><?= $bookable ? status_badge('open') : ($left <= 0 ? status_badge('full') : status_badge($d['status'])) ?></td>
                    <td><?php if ($bookable): ?>
                        <a class="btn btn-small" href="<?= e(url('book.php?departure=' . (int)$d['departure_id'])) ?>">Book</a>
                    <?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
