<?php
require __DIR__ . '/../includes/bootstrap.php';
$director = require_login('director');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = int_param($_POST['id'] ?? '');
    $action = $_POST['action'] ?? '';
    if (!$id || !in_array($action, ['resolve','reopen'], true)) {
        http_response_code(400);
        exit('Invalid inquiry update.');
    }
    // Record resolving Director and timestamp
    $changed = $action === 'resolve'
        ? q("UPDATE inquiries SET status='resolved', handled_by=?, resolved_at=NOW() WHERE inquiry_id=? AND status='pending'", [(int)$director['id'],$id])
        : q("UPDATE inquiries SET status='pending', handled_by=NULL, resolved_at=NULL WHERE inquiry_id=? AND status='resolved'", [$id]);
    flash('info', $changed->rowCount() ? "Inquiry #$id updated." : 'No changes. Check the latest status.');
    redirect('admin/inquiries.php');
}
$status = get_str('status', 12);
if (!in_array($status, ['pending','resolved'], true)) $status = '';
$search = get_str('q', 80);
$where = [];
$params = [];
if ($status !== '') { $where[] = 'i.status = ?'; $params[] = $status; }
if ($search !== '') {
    $where[] = '(i.inquiry_id = ? OR LOCATE(?, i.full_name)>0 OR LOCATE(?, i.email)>0 OR LOCATE(?, i.nation)>0)';
    array_push($params, int_param(ltrim($search, '#')) ?? 0, $search, $search, $search);
}
$page = max(1, int_param(get_str('page', 7)) ?? 1);
$rows = q('SELECT i.*,u.full_name AS handler FROM inquiries i LEFT JOIN users u ON u.user_id=i.handled_by '
    . ($where ? 'WHERE '.implode(' AND ', $where) : '')
    . ' ORDER BY i.status, i.inquiry_id DESC LIMIT 11 OFFSET ?', array_merge($params, [($page-1)*10]))->fetchAll();
$next = count($rows)>10;
$rows = array_slice($rows, 0, 10);
$link = fn($n) => '?' . http_build_query(['status'=>$status,'q'=>$search,'page'=>$n]);
$title='Client Inquiries';
$active='inquiries';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <h1>Client Inquiries</h1>
    <form class="filter-bar" method="get">
        <label class="wide">Search <input type="search" name="q" maxlength="80" placeholder="Reference, name, email or nation" value="<?= e($search) ?>"></label>
        <label>Status <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['pending','resolved'] as $s): ?>
                <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select></label>
        <div class="filter-actions"><button class="btn">Search</button> <a class="btn btn-ghost" href="inquiries.php">Reset</a></div>
    </form>
    <p class="muted">Contact the traveler separately. Changing the status does not send email.</p>
    <?php if (!$rows): ?><p>No inquiries found.</p><?php endif; ?>
    <?php foreach ($rows as $row): $pending = $row['status'] === 'pending'; ?>
    <article class="panel-inner inquiry-entry">
        <div class="panel-head"><h2>#<?= (int)$row['inquiry_id'] ?> &nbsp;<?= e($row['full_name']) ?></h2>
            <span class="tag"><?= e(ucfirst($row['status'])) ?></span></div>
        <p><?= e($row['nation'] ?? 'All nations') ?> &middot; <?= e($row['created_at']) ?></p>
        <p><?= e($row['email']) ?> &middot; <?= e($row['phone']) ?></p>
        <p><?= nl2br(e($row['message'])) ?></p>
        <?php if (!$pending): ?><p class="muted">Resolved by <?= e($row['handler'] ?? 'former staff') ?> on <?= e($row['resolved_at']) ?></p><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$row['inquiry_id'] ?>">
            <button class="btn btn-small" name="action" value="<?= $pending ? 'resolve' : 'reopen' ?>"><?= $pending ? 'Mark resolved' : 'Reopen' ?></button>
        </form>
    </article>
    <?php endforeach; ?>
    <?php if ($page>1): ?><a href="<?= e($link($page-1)) ?>">Previous</a><?php endif; ?>
    <?php if ($next): ?><a href="<?= e($link($page+1)) ?>">Next</a><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
