<?php
$errors = [];
$email = '';
const MAX_LOGIN_ATTEMPTS = 5;
const LOCKOUT_SECONDS = 300;

if (current_user()) {
    redirect(current_user()['role'] === 'director' ? 'admin/index.php' : 'my-bookings.php');
}

$lockedUntil = (int)($_SESSION['login_locked_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $email = post_str('email', 150);
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';

    if ($lockedUntil > time()) {
        $errors[] = 'Too many failed attempts. Try again in ' . ceil(($lockedUntil - time()) / 60) . ' minute(s).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Enter your email address and password.';
    } else {
        $row = q('SELECT user_id, role, full_name, email, password_hash, is_active FROM users WHERE email = ?', [$email])->fetch();
        if (!$row || !password_verify($password, $row['password_hash']) || !(int)$row['is_active']) {
            $_SESSION['login_failures'] = (int)($_SESSION['login_failures'] ?? 0) + 1;
            if ($_SESSION['login_failures'] >= MAX_LOGIN_ATTEMPTS) {
                $_SESSION['login_locked_until'] = time() + LOCKOUT_SECONDS;
                $_SESSION['login_failures'] = 0;
            }
            $errors[] = 'Incorrect email or password.';
        } elseif ($row['role'] !== $loginRole) {
            $errors[] = $loginRole === 'director'
                ? 'This account is not a Director account. Use the customer sign-in page.'
                : 'Director accounts sign in through the Director portal.';
        } else {
            unset($_SESSION['login_failures'], $_SESSION['login_locked_until']);
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
            }
            $after = $_SESSION['after_login'] ?? [];
            $next = (is_array($after) && ($after['role'] ?? '') === $loginRole) ? ($after['uri'] ?? '') : '';
            unset($_SESSION['after_login']);
            login_user($row);
            flash('success', 'Welcome back, ' . $row['full_name'] . '!');
            if (is_string($next) && preg_match('#^/[A-Za-z0-9_\-./?=&%]*$#', $next) && !str_starts_with($next, '//')) {
                header('Location: ' . $next);
                exit;
            }
            redirect($loginRole === 'director' ? 'admin/index.php' : 'my-bookings.php');
        }
    }
}

$title = $loginRole === 'director' ? 'Director Sign In' : 'Sign In';
$active = 'login';
require __DIR__ . '/header.php';
?>
<section class="panel auth-panel">
    <h1><?= $loginRole === 'director' ? 'Director Console' : 'Customer Sign In' ?></h1>
    <p class="muted"><?= $loginRole === 'director'
        ? 'Sign in to review reservations and manage packages.'
        : 'Sign in to book packages, track invoices and manage your passengers.' ?></p>
    <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" class="stack-form" novalidate>
        <?= csrf_field() ?>
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" required maxlength="150" value="<?= e($email) ?>" autocomplete="username">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <button type="submit" class="btn">Sign in</button>
    </form>
    <?php if ($loginRole === 'customer'): ?>
        <p class="muted">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a>.
            Director? <a href="<?= e(url('admin/login.php')) ?>">Director sign-in</a>.</p>
    <?php else: ?>
        <p class="muted">Customer? <a href="<?= e(url('login.php')) ?>">Customer sign-in</a>.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
