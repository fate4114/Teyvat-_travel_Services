<?php
$u = current_user();
$active = $active ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Teyvat Travel Services') ?> | Teyvat Travel Services</title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('css/portal.css')) ?>">
</head>
<body class="portal">
<header>
    <nav>
        <a class="logo" href="<?= e(url('index.html')) ?>">Teyvat Travel Services</a>
        <ul>
            <?php if ($u && $u['role'] === 'director'): ?>
                <li><a class="<?= $active === 'dash' ? 'current' : '' ?>" href="<?= e(url('admin/index.php')) ?>">Dashboard</a></li>
                <li><a class="<?= $active === 'packages' ? 'current' : '' ?>" href="<?= e(url('admin/packages.php')) ?>">Packages &amp; Slots</a></li>
                <li><a class="<?= $active === 'passengers' ? 'current' : '' ?>" href="<?= e(url('admin/passengers.php')) ?>">Passengers</a></li>
                <li><a class="<?= $active === 'inquiries' ? 'current' : '' ?>" href="<?= e(url('admin/inquiries.php')) ?>">Inquiries</a></li>
                <li><a href="<?= e(url('catalog.php')) ?>">Customer view</a></li>
            <?php else: ?>
                <li><a href="<?= e(url('index.html')) ?>">Home</a></li>
                <li><a class="<?= $active === 'catalog' ? 'current' : '' ?>" href="<?= e(url('catalog.php')) ?>">Packages</a></li>
                <?php if ($u): ?>
                    <li><a class="<?= $active === 'bookings' ? 'current' : '' ?>" href="<?= e(url('my-bookings.php')) ?>">My Bookings</a></li>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($u): ?>
                <li class="nav-user">
                    <span><?= e($u['name']) ?><?= $u['role'] === 'director' ? ' (Director)' : '' ?></span>
                    <form method="post" action="<?= e(url('logout.php')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="link-btn">Sign out</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a class="<?= $active === 'login' ? 'current' : '' ?>" href="<?= e(url('login.php')) ?>">Sign in</a></li>
                <li><a class="<?= $active === 'register' ? 'current' : '' ?>" href="<?= e(url('register.php')) ?>">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
<main class="portal-main">
<?php foreach (take_flashes() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
