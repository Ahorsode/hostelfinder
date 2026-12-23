<?php
// Feature 1: Secure login (hashed passwords, session ID refreshed on login)
require __DIR__ . '/includes/functions.php';

$next = safe_local_path($_GET['next'] ?? $_POST['next'] ?? '', '');

if (current_user()) {
    redirect($next ?: home_for(current_user()));
}

$error = '';
if (is_post()) {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $user = row('SELECT * FROM users WHERE email = ?', [$email]);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Wrong e-mail or password.';
        usleep(300000); // slow down password guessing a little
    } elseif (!$user['is_active']) {
        $error = 'This account has been suspended. Contact the HostelFinder GH team.';
    } else {
        login_user($user);
        flash('success', 'Welcome back, ' . explode(' ', $user['full_name'])[0] . '.');
        redirect($next ?: home_for($user));
    }
}

$page_title = 'Log in';
$nav = 'login';
require __DIR__ . '/includes/header.php';
?>
<section class="container auth">
    <div class="auth-card card">
        <h1>Log in</h1>
        <p class="muted">Students, hostel owners and admins all log in here.</p>
        <?php if ($error): ?><div class="alert alert--error"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="text" class="secret" name="password" autocomplete="current-password" autocapitalize="none" autocorrect="off" spellcheck="false" required>
                <label class="check show-secret-row"><input type="checkbox" class="show-secret"> Show password</label>
            </div>
            <button class="btn btn--block" type="submit">Log in</button>
        </form>
        <p class="auth-switch">New here? <a href="<?= e(url('register.php')) ?>">Create a free account</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
