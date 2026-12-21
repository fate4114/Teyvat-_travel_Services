<?php
require __DIR__ . '/includes/bootstrap.php';

$nation = get_str('nation', 30);
$nation = in_array($nation, NATIONS, true) ? $nation : '';
$tier = get_str('tier', 12);
$tier = in_array($tier, ['standard', 'expedition'], true) ? $tier : '';
$month = get_str('month', 7);
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : '';
$minSlots = int_param(get_str('pax', 2)) ?? 0;
$minSlots = max(0, min(MAX_PAX, $minSlots));
$keyword = get_str('q', 60);
$sort = get_str('sort', 12);

$where = ['p.is_active = 1'];
$params = [];
if ($nation !== '') {
    $where[] = 'p.nation = ?';
    $params[] = $nation;
}
if ($tier === 'standard') {
    $where[] = 'p.price_per_pax <= ?';
    $params[] = TIER_LIMIT;
} elseif ($tier === 'expedition') {
    $where[] = 'p.price_per_pax > ?';
    $params[] = TIER_LIMIT;
}
if ($keyword !== '') {
    $where[] = '(p.title LIKE ? OR p.description LIKE ? OR p.inclusions LIKE ?)';
    $like = '%' . addcslashes($keyword, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}

$depCond = "a.status = 'open' AND a.departure_date > CURDATE()";
$depParams = [];
if ($month !== '') {
    $depCond .= ' AND DATE_FORMAT(a.departure_date, \'%Y-%m\') = ?';
    $depParams[] = $month;
}
if ($minSlots > 0) {
    $depCond .= ' AND a.slots_left >= ?';
    $depParams[] = $minSlots;
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.price_per_pax ASC',
    'price_desc' => 'p.price_per_pax DESC',
    'soonest'    => 'next_departure IS NULL, next_departure ASC',
    default      => 'p.package_id ASC',
};

$sql = "SELECT p.*, a.next_departure,
               COALESCE(a.open_departures, 0) AS open_departures,
               COALESCE(a.total_slots_left, 0) AS total_slots_left
        FROM packages p
        LEFT JOIN (SELECT a.package_id, MIN(a.departure_date) AS next_departure,
                          COUNT(*) AS open_departures, SUM(a.slots_left) AS total_slots_left
                   FROM v_departure_availability a
                   WHERE $depCond
                   GROUP BY a.package_id) a ON a.package_id = p.package_id
        WHERE " . implode(' AND ', $where)
        . (($month !== '' || $minSlots > 0) ? ' AND a.open_departures > 0' : '') . "
        ORDER BY $orderBy";
$packages = q($sql, array_merge($depParams, $params))->fetchAll();

$title = 'Tour Packages';
$active = 'catalog';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Explore tour packages</h1>
    <p class="muted">Compare guided trips across all seven regions of Teyvat.</p>

    <form method="get" class="filter-bar" aria-label="Filter packages">
        <label>Nation
            <select name="nation">
                <option value="">All nations</option>
                <?php foreach (NATIONS as $n): ?>
                    <option value="<?= e($n) ?>" <?= $n === $nation ? 'selected' : '' ?>><?= e($n) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tier
            <select name="tier">
                <option value="">All tiers</option>
                <option value="standard" <?= $tier === 'standard' ? 'selected' : '' ?>>Standard (≤ 15,000)</option>
                <option value="expedition" <?= $tier === 'expedition' ? 'selected' : '' ?>>Expedition (&gt; 15,000)</option>
            </select>
        </label>
        <label>Travel month
            <input type="month" name="month" value="<?= e($month) ?>">
        </label>
        <label>Travelers
            <input type="number" name="pax" min="0" max="<?= MAX_PAX ?>" value="<?= $minSlots ?: '' ?>" placeholder="Any">
        </label>
        <label>Keyword
            <input type="search" name="q" maxlength="60" value="<?= e($keyword) ?>" placeholder="e.g. hot springs">
        </label>
        <label>Sort
            <select name="sort">
                <option value="">Default</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                <option value="soonest" <?= $sort === 'soonest' ? 'selected' : '' ?>>Soonest departure</option>
            </select>
        </label>
        <div class="filter-actions">
            <button type="submit" class="btn">Apply</button>
            <a class="btn btn-ghost" href="<?= e(url('catalog.php')) ?>">Reset</a>
        </div>
    </form>
</section>

<p class="results"><?= count($packages) ?> packages found</p>
<section class="package-grid">
    <?php if (!$packages): ?>
        <p class="panel">No packages match those filters. Try another month or fewer travelers.</p>
    <?php endif; ?>
    <?php foreach ($packages as $p): ?>
        <article class="package-card">
            <?php if ($p['image_file']): ?>
                <img src="<?= e(url($p['image_file'])) ?>" alt="<?= e($p['nation']) ?>" loading="lazy">
            <?php endif; ?>
            <div class="package-body">
                <div class="package-meta">
                    <span class="tag"><?= e($p['nation']) ?></span>
                    <span class="tag tag-<?= strtolower(tier_of($p['price_per_pax'])) ?>"><?= e(tier_of($p['price_per_pax'])) ?></span>
                </div>
                <h2><?= e($p['title']) ?></h2>
                <p class="muted"><?= e($p['tagline']) ?></p>
                <p class="price"><?= peso($p['price_per_pax']) ?> <small>/ pax · <?= (int)$p['duration_days'] ?> days</small></p>
                <?php if ((int)$p['open_departures'] > 0): ?>
                    <p class="avail ok"><?= (int)$p['open_departures'] ?> departure(s) open ·
                        <?= (int)$p['total_slots_left'] ?> slots left · next <?= e(fmt_date($p['next_departure'])) ?></p>
                <?php else: ?>
                    <p class="avail none">No open departures right now</p>
                <?php endif; ?>
                <a class="btn" href="<?= e(url('package.php?id=' . (int)$p['package_id'])) ?>">View dates &amp; book</a>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
