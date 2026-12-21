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
<?php
$isAuth = in_array($active, ['login','register'], true);
$isStaff = ($u['role'] ?? '') === 'director';
$workspace = $isStaff ? 'Operations' : 'Traveler workspace';
$links = $isStaff ? [
    'dash'=>['▦','Overview','admin/index.php'],
    'packages'=>['◇','Packages','admin/packages.php'],
    'queue'=>['▤','Bookings','admin/index.php?view=queue'],
    'passengers'=>['♙','Passengers','admin/passengers.php'],
    'invoices'=>['▧','Invoices','admin/index.php?view=invoices'],
    'inquiries'=>['✉','Inquiries','admin/inquiries.php'],
    'catalog'=>['✧','Customer view','catalog.php']
] : ['catalog'=>['◇','Packages','catalog.php']];
if (!$isStaff && $u) {
    $links['bookings'] = ['▤','My bookings','my-bookings.php'];
    $links['records'] = ['♙','Passenger records','my-bookings.php?view=records'];
} elseif (!$u) {
    $links['login'] = ['→','Sign in','login.php'];
    $links['register'] = ['＋','Create account','register.php'];
}
?>
<body class="portal <?= $isAuth ? 'auth' : 'console' ?>">
<?php if (!$isAuth): ?><aside class="rail"><?php endif; ?>
<a class="brand" href="<?= e(url('index.html')) ?>"><img src="<?= e(url('art/mark.webp')) ?>" alt=""><span>TEYVAT<small>Travel Services</small></span></a>
<?php if ($isAuth): ?>
<img class="welcome" src="<?= e(url(($loginRole ?? '') === 'director' ? 'art/director.webp' : 'art/welcome.webp')) ?>" alt="">
<?php else: ?>
<span class="kicker"><?= $isStaff ? 'Director / Admin' : 'Customer portal' ?></span>
<nav aria-label="Workspace">
<?php foreach ($links as $key => [$symbol,$label,$path]): ?>
<a <?= $active === $key ? 'aria-current="page"' : '' ?> href="<?= e(url($path)) ?>"><span aria-hidden="true"><?= $symbol ?></span><?= e($label) ?></a>
<?php endforeach; ?>
</nav>
<?php if ($u): ?>
<div class="identity"><strong><?= e($u['name']) ?></strong><small><?= $isStaff ? 'Travel director' : 'Traveler account' ?></small>
<form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="link-btn">↪　Sign out</button></form></div>
<?php endif; ?>
</aside>
<div class="crumb"><span><?= $workspace ?>　/　<?= e($title ?? '') ?></span><span class="kicker">✦　<?= $isStaff ? 'Operations console' : 'Travel across Teyvat' ?></span></div>
<?php endif; ?>
<main class="portal-main">
<?php if (!$isAuth): ?><div class="kicker"><?= $isStaff ? 'Director console' : $workspace ?>　/　<?= e($links[$active][1] ?? $title ?? '') ?></div><?php endif; ?>
<?php foreach (take_flashes() as $f): ?>
<div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
