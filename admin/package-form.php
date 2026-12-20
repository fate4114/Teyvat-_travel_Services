<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login('director');

$id = int_param($_GET['id'] ?? ($_POST['package_id'] ?? ''));
$pkg = $id ? q('SELECT * FROM packages WHERE package_id = ?', [$id])->fetch() : null;
if ($id && !$pkg) {
    flash('error', 'Package not found.');
    redirect('admin/packages.php');
}

$root = dirname(__DIR__);
$images = array_values(array_filter(array_map('basename', glob($root . '/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: []),
    fn($f) => preg_match('/^[A-Za-z0-9_\-]+\.(png|jpe?g|webp)$/i', $f)));
$pages = array_values(array_filter(array_map('basename', glob($root . '/*.html') ?: []), fn($f) => $f !== 'index.html'));

$errors = [];
$depErrors = [];
$form = $pkg ?: ['nation' => 'Mondstadt', 'title' => '', 'tagline' => '', 'description' => '', 'inclusions' => '',
                 'duration_days' => 3, 'price_per_pax' => '', 'image_file' => '', 'detail_page' => '', 'is_active' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = post_str('action', 20);

    if ($action === 'save_package') {
        $form = [
            'nation'        => post_str('nation', 30),
            'title'         => post_str('title', 120),
            'tagline'       => post_str('tagline', 160),
            'description'   => post_str('description', 3000),
            'inclusions'    => post_str('inclusions', 1000),
            'duration_days' => int_param($_POST['duration_days'] ?? '') ?? 0,
            'price_per_pax' => str_replace(',', '', post_str('price_per_pax', 15)),
            'image_file'    => post_str('image_file', 100),
            'detail_page'   => post_str('detail_page', 100),
            'is_active'     => isset($_POST['is_active']) ? 1 : 0,
        ];
        if (!in_array($form['nation'], NATIONS, true)) $errors[] = 'Choose one of the seven nations.';
        if (mb_strlen($form['title']) < 5) $errors[] = 'Title must be at least 5 characters.';
        if ($form['duration_days'] < 1 || $form['duration_days'] > 60) $errors[] = 'Duration must be 1 to 60 days.';
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $form['price_per_pax']) || (float)$form['price_per_pax'] <= 0) {
            $errors[] = 'Price per pax must be a positive amount (e.g. 12500 or 12500.50).';
        }
        if ($form['image_file'] !== '' && !in_array($form['image_file'], $images, true)) $errors[] = 'Pick an image from the list.';
        if ($form['detail_page'] !== '' && !in_array($form['detail_page'], $pages, true)) $errors[] = 'Pick a guide page from the list.';

        if (!$errors) {
            $vals = [$form['nation'], $form['title'], $form['tagline'] ?: null, $form['description'] ?: null, $form['inclusions'] ?: null,
                     $form['duration_days'], $form['price_per_pax'], $form['image_file'] ?: null, $form['detail_page'] ?: null, $form['is_active']];
            if ($pkg) {
                q('UPDATE packages SET nation = ?, title = ?, tagline = ?, description = ?, inclusions = ?, duration_days = ?,
                   price_per_pax = ?, image_file = ?, detail_page = ?, is_active = ? WHERE package_id = ?', [...$vals, $id]);
                flash('success', 'Package updated. The customer catalog now shows the new details.');
            } else {
                q('INSERT INTO packages (nation, title, tagline, description, inclusions, duration_days, price_per_pax, image_file, detail_page, is_active)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $vals);
                $id = (int)db()->lastInsertId();
                flash('success', 'Package created. Add departure dates and slots below so customers can book it.');
            }
            redirect('admin/package-form.php?id=' . $id);
        }
    } elseif ($pkg && in_array($action, ['add_departure', 'update_departure'], true)) {
        $depId = int_param($_POST['departure_id'] ?? '');
        $start = post_str('departure_date', 10);
        $end = post_str('return_date', 10);
        $slots = int_param($_POST['total_slots'] ?? '') ?? 0;
        $status = post_str('status', 10);
        if (!valid_date($start) || ($action === 'add_departure' && $start <= date('Y-m-d'))) $depErrors[] = 'Departure date must be a future date.';
        if (!valid_date($end) || $end < $start) $depErrors[] = 'Return date must be on or after the departure date.';
        if ($slots < 1 || $slots > 500) $depErrors[] = 'Slots must be between 1 and 500.';
        if (!in_array($status, ['open', 'closed', 'cancelled'], true)) $depErrors[] = 'Choose a valid status.';
        if ($action === 'update_departure') {
            $cur = $depId ? q('SELECT * FROM v_departure_availability WHERE departure_id = ? AND package_id = ?', [$depId, $id])->fetch() : false;
            if (!$cur) {
                $depErrors[] = 'Departure not found.';
            } elseif ($slots < (int)$cur['booked_slots']) {
                $depErrors[] = "Slots can't go below the " . (int)$cur['booked_slots'] . ' already booked.';
            }
        }
        if (!$depErrors) {
            $dup = q('SELECT departure_id FROM departures WHERE package_id = ? AND departure_date = ? AND departure_id <> ?', [$id, $start, $depId ?? 0])->fetchColumn();
            if ($dup) $depErrors[] = 'This package already has a departure on that date.';
        }
        if (!$depErrors) {
            if ($action === 'add_departure') {
                q('INSERT INTO departures (package_id, departure_date, return_date, total_slots, status) VALUES (?, ?, ?, ?, ?)', [$id, $start, $end, $slots, $status]);
                flash('success', 'Departure added.');
            } else {
                q('UPDATE departures SET departure_date = ?, return_date = ?, total_slots = ?, status = ? WHERE departure_id = ? AND package_id = ?',
                  [$start, $end, $slots, $status, $depId, $id]);
                flash('success', 'Departure updated.');
            }
            redirect('admin/package-form.php?id=' . $id . '#departures');
        }
    } elseif ($pkg && $action === 'delete_departure') {
        $depId = int_param($_POST['departure_id'] ?? '');
        $count = (int)q('SELECT COUNT(*) FROM bookings WHERE departure_id = ?', [$depId ?? 0])->fetchColumn();
        if ($count > 0) {
            flash('error', "That departure has $count booking(s). Set it to Closed or Cancelled instead of deleting it.");
        } else {
            q('DELETE FROM departures WHERE departure_id = ? AND package_id = ?', [$depId ?? 0, $id]);
            flash('success', 'Departure deleted.');
        }
        redirect('admin/package-form.php?id=' . $id . '#departures');
    }
}

$departures = $pkg ? q('SELECT * FROM v_departure_availability WHERE package_id = ? ORDER BY departure_date', [$id])->fetchAll() : [];

$title = $pkg ? 'Edit package' : 'New package';
$active = 'packages';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <p><a href="packages.php">← All packages</a></p>
    <h1><?= $pkg ? 'Edit: ' . e($pkg['title']) : 'New tour package' ?></h1>
    <?php if ($errors): ?>
        <div class="flash flash-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" class="stack-form wide-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_package">
        <?php if ($pkg): ?><input type="hidden" name="package_id" value="<?= (int)$id ?>"><?php endif; ?>
        <div class="grid-3">
            <label>Nation
                <select name="nation">
                    <?php foreach (NATIONS as $n): ?><option value="<?= e($n) ?>" <?= $n === $form['nation'] ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Price per pax (₱)
                <input name="price_per_pax" inputmode="decimal" required value="<?= e($form['price_per_pax']) ?>">
            </label>
            <label>Duration (days)
                <input type="number" name="duration_days" min="1" max="60" required value="<?= (int)$form['duration_days'] ?>">
            </label>
        </div>
        <label>Title <input name="title" required maxlength="120" value="<?= e($form['title']) ?>"></label>
        <label>Tagline <input name="tagline" maxlength="160" value="<?= e($form['tagline']) ?>"></label>
        <label>Description <textarea name="description" rows="4" maxlength="3000"><?= e($form['description']) ?></textarea></label>
        <label>Inclusions <textarea name="inclusions" rows="2" maxlength="1000"><?= e($form['inclusions']) ?></textarea></label>
        <div class="grid-3">
            <label>Image
                <select name="image_file"><option value="">(none)</option>
                    <?php foreach ($images as $img): ?><option value="<?= e($img) ?>" <?= $img === $form['image_file'] ? 'selected' : '' ?>><?= e($img) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Nation guide page
                <select name="detail_page"><option value="">(none)</option>
                    <?php foreach ($pages as $pg): ?><option value="<?= e($pg) ?>" <?= $pg === $form['detail_page'] ? 'selected' : '' ?>><?= e($pg) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= (int)$form['is_active'] ? 'checked' : '' ?>> Show in customer catalog</label>
        </div>
        <button class="btn"><?= $pkg ? 'Save package' : 'Create package' ?></button>
    </form>
</section>

<?php if ($pkg): ?>
<section class="panel" id="departures">
    <h2>Departures &amp; slots</h2>
    <?php if ($depErrors): ?>
        <div class="flash flash-error"><ul><?php foreach ($depErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Departure</th><th>Return</th><th>Total slots</th><th>Booked</th><th>Left</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($departures as $d): $fid = 'dep' . (int)$d['departure_id']; ?>
            <tr>
                <td><input form="<?= $fid ?>" type="date" name="departure_date" value="<?= e($d['departure_date']) ?>" aria-label="Departure date"></td>
                <td><input form="<?= $fid ?>" type="date" name="return_date" value="<?= e($d['return_date']) ?>" aria-label="Return date"></td>
                <td><input form="<?= $fid ?>" type="number" name="total_slots" min="1" max="500" class="narrow" value="<?= (int)$d['total_slots'] ?>" aria-label="Total slots"></td>
                <td><?= (int)$d['booked_slots'] ?></td>
                <td><?= (int)$d['slots_left'] ?></td>
                <td><select form="<?= $fid ?>" name="status" aria-label="Status">
                    <?php foreach (['open', 'closed', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $s === $d['status'] ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
                </select></td>
                <td class="actions">
                    <form id="<?= $fid ?>" method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="package_id" value="<?= (int)$id ?>">
                        <input type="hidden" name="departure_id" value="<?= (int)$d['departure_id'] ?>">
                        <input type="hidden" name="action" value="update_departure">
                        <button class="btn btn-small">Save</button>
                    </form>
                    <form method="post" class="inline-form" data-confirm="Delete the <?= e(fmt_date($d['departure_date'])) ?> departure?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="package_id" value="<?= (int)$id ?>">
                        <input type="hidden" name="departure_id" value="<?= (int)$d['departure_id'] ?>">
                        <input type="hidden" name="action" value="delete_departure">
                        <button class="btn btn-danger btn-small">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$departures): ?><tr><td colspan="7">No departures yet. Add one below.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>

    <h3>Add a departure</h3>
    <form method="post" class="filter-bar" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="package_id" value="<?= (int)$id ?>">
        <input type="hidden" name="action" value="add_departure">
        <label>Departure date <input type="date" name="departure_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></label>
        <label>Return date <input type="date" name="return_date" required></label>
        <label>Slots <input type="number" name="total_slots" min="1" max="500" value="20" required></label>
        <label>Status <select name="status"><option value="open">Open</option><option value="closed">Closed</option></select></label>
        <div class="filter-actions"><button class="btn">Add departure</button></div>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
