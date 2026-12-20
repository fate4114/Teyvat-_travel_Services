<?php
require __DIR__ . '/../includes/bootstrap.php';
require_login('director');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $pid = int_param($_POST['passenger_id'] ?? '');
    $n = $pid ? q('DELETE FROM passengers WHERE passenger_id = ?', [$pid])->rowCount() : 0;
    flash($n ? 'success' : 'error', $n ? 'Passenger record deleted.' : 'Passenger not found.');
    $back = is_string($_POST['back'] ?? null) && str_starts_with($_POST['back'], '?') ? $_POST['back'] : '';
    redirect('admin/passengers.php' . $back);
}

$search = get_str('q', 80);
$nation = get_str('nation', 30);
$nation = in_array($nation, NATIONS, true) ? $nation : '';
$depId = int_param(get_str('departure', 9));
$showCancelled = get_str('cancelled', 1) === '1';

$where = [];
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(ps.full_name LIKE ? OR ps.id_number LIKE ? OR b.invoice_no LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($nation !== '') { $where[] = 'p.nation = ?'; $params[] = $nation; }
if ($depId)         { $where[] = 'd.departure_id = ?'; $params[] = $depId; }
if (!$showCancelled) { $where[] = "b.booking_status <> 'cancelled'"; }

$rows = q('SELECT ps.*, b.booking_id, b.invoice_no, b.booking_status, d.departure_date, p.nation
           FROM passengers ps
           JOIN bookings b ON b.booking_id = ps.booking_id
           JOIN departures d ON d.departure_id = b.departure_id
           JOIN packages p ON p.package_id = d.package_id '
          . ($where ? 'WHERE ' . implode(' AND ', $where) : '') .
          ' ORDER BY d.departure_date, b.booking_id, ps.is_lead DESC, ps.passenger_id
           LIMIT 500', $params)->fetchAll();

$departures = q("SELECT d.departure_id, d.departure_date, p.nation FROM departures d JOIN packages p ON p.package_id = d.package_id
                 ORDER BY d.departure_date")->fetchAll();
$back = '?' . http_build_query(array_filter(['q' => $search, 'nation' => $nation, 'departure' => $depId ?: '', 'cancelled' => $showCancelled ? '1' : '']));

$title = 'Passenger Records';
$active = 'passengers';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <h1>Passenger Records</h1>
    <form method="get" class="filter-bar">
        <label class="wide">Search <input type="search" name="q" maxlength="80" value="<?= e($search) ?>" placeholder="Name, passport/ID or invoice no."></label>
        <label>Nation
            <select name="nation"><option value="">All</option>
                <?php foreach (NATIONS as $n): ?><option value="<?= e($n) ?>" <?= $n === $nation ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Departure (manifest)
            <select name="departure"><option value="">All</option>
                <?php foreach ($departures as $d): ?>
                    <option value="<?= (int)$d['departure_id'] ?>" <?= $depId === (int)$d['departure_id'] ? 'selected' : '' ?>><?= e($d['nation'] . ' · ' . fmt_date($d['departure_date'])) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="check"><input type="checkbox" name="cancelled" value="1" <?= $showCancelled ? 'checked' : '' ?>> Include cancelled bookings</label>
        <div class="filter-actions"><button class="btn">Search</button> <a class="btn btn-ghost" href="passengers.php">Reset</a></div>
    </form>
    <p class="muted"><?= count($rows) ?> passenger record(s)</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Passenger</th><th>Birth date</th><th>Nationality</th><th>Passport / ID</th><th>Requests</th><th>Booking</th><th>Trip</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $p): ?>
            <tr>
                <td><?= e($p['full_name']) ?><?= (int)$p['is_lead'] ? ' <span class="tag">Lead</span>' : '' ?></td>
                <td><?= e(fmt_date($p['birth_date'])) ?></td>
                <td><?= e($p['nationality']) ?></td>
                <td><?= e($p['id_number']) ?></td>
                <td><?= e($p['special_requests']) ?></td>
                <td><a href="booking.php?id=<?= (int)$p['booking_id'] ?>"><?= e($p['invoice_no']) ?></a> <?= status_badge($p['booking_status']) ?></td>
                <td><?= e($p['nation']) ?> · <?= e(fmt_date($p['departure_date'])) ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="passenger-edit.php?id=<?= (int)$p['passenger_id'] ?>">Edit</a>
                    <form method="post" class="inline-form" data-confirm="Delete the passenger record for <?= e($p['full_name']) ?>? The seat stays reserved and the invoice total stays the same.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="passenger_id" value="<?= (int)$p['passenger_id'] ?>">
                        <input type="hidden" name="back" value="<?= e($back) ?>">
                        <button class="btn btn-danger btn-small">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="8">No passengers found.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
