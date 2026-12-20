<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('my-bookings.php');
}

$errors = [];
$v = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $v['full_name'] = post_str('full_name', 100);
    $v['email'] = post_str('email', 150);
    $v['phone'] = post_str('phone', 20);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';

    if (!valid_name($v['full_name'])) {
        $errors['full_name'] = 'Enter your full name (letters, spaces, . \' - only).';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!valid_phone($v['phone'])) {
        $errors['phone'] = 'Enter a valid contact number (10-13 digits).';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Password must be at least 8 characters with a letter and a number.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Password must be 72 characters or fewer.';
    }
    if ($password !== $confirm) {
        $errors['confirm'] = 'Passwords do not match.';
    }
    if (!$errors) {
        $exists = q('SELECT 1 FROM users WHERE email = ?', [$v['email']])->fetchColumn();
        if ($exists) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }
    if (!$errors) {
        q('INSERT INTO users (role, full_name, email, phone, password_hash) VALUES (\'customer\', ?, ?, ?, ?)',
            [$v['full_name'], $v['email'], $v['phone'], password_hash($password, PASSWORD_DEFAULT)]);
        $row = q('SELECT user_id, role, full_name, email FROM users WHERE user_id = ?', [(int)db()->lastInsertId()])->fetch();
        login_user($row);
        flash('success', 'Account created. Welcome to Teyvat Travel Services!');
        redirect('catalog.php');
    }
}

$title = 'Create an Account';
$active = 'register';
require __DIR__ . '/includes/header.php';
?>
<section class="panel auth-panel">
    <h1>Create a Customer Account</h1>
    <p class="muted">Your bookings, invoices and passenger records are saved to your account.</p>
    <form method="post" class="stack-form" novalidate>
        <?= csrf_field() ?>
        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" required maxlength="100" value="<?= e($v['full_name']) ?>" autocomplete="name">
        <?php if (isset($errors['full_name'])): ?><span class="field-error"><?= e($errors['full_name']) ?></span><?php endif; ?>

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" required maxlength="150" value="<?= e($v['email']) ?>" autocomplete="email">
        <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>

        <label for="phone">Contact number</label>
        <input type="tel" id="phone" name="phone" required maxlength="20" placeholder="+63 912 345 6789" value="<?= e($v['phone']) ?>" autocomplete="tel">
        <?php if (isset($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
        <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>

        <label for="confirm">Confirm password</label>
        <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
        <?php if (isset($errors['confirm'])): ?><span class="field-error"><?= e($errors['confirm']) ?></span><?php endif; ?>

        <button type="submit" class="btn">Create account</button>
    </form>
    <p class="muted">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a>.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
