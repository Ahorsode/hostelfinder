<?php
// Feature 1: User registration (students and hostel owners)
require __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect(home_for(current_user()));
}

$errors = [];
$role = ($_GET['role'] ?? $_POST['role'] ?? 'student') === 'owner' ? 'owner' : 'student';

if (is_post()) {
    csrf_check();
    $name     = trim($_POST['full_name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $phone    = normalize_phone($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';
    $campusId = (int) ($_POST['campus_id'] ?? 0);

    if (mb_strlen($name) < 3)                        $errors['full_name'] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))  $errors['email'] = 'Enter a valid e-mail address.';
    elseif (val('SELECT id FROM users WHERE email = ?', [$email])) $errors['email'] = 'An account with this e-mail already exists. Log in instead.';
    if (!$phone)                                     $errors['phone'] = 'Enter a Ghana phone number, e.g. 024 123 4567.';
    if (mb_strlen($password) < 6)                    $errors['password'] = 'Use at least 6 characters.';
    elseif ($password !== $confirm)                  $errors['password_confirm'] = 'The passwords do not match.';
    if ($role === 'student' && $campusId && !val('SELECT id FROM campuses WHERE id = ?', [$campusId])) $campusId = 0;

    if (!$errors) {
        q('INSERT INTO users (full_name, email, phone, password_hash, role, campus_id) VALUES (?, ?, ?, ?, ?, ?)', [
            $name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role, $role === 'student' && $campusId ? $campusId : null,
        ]);
        $user = row('SELECT * FROM users WHERE id = ?', [db()->lastInsertId()]);
        login_user($user);
        notify((int) $user['id'], 'Welcome to ' . APP_NAME . '! ' . ($role === 'owner'
            ? 'Add your hostel and our team will verify it before it goes live.'
            : 'Search verified hostels near your campus and reserve with Mobile Money.'),
            $role === 'owner' ? 'owner/hostel_edit.php' : 'hostels.php',
            ['app', 'sms'], 'registration', null, 'registration:' . $user['id']);
        flash('success', 'Your account is ready. Welcome, ' . explode(' ', $name)[0] . '!');
        redirect($role === 'owner' ? 'owner/index.php' : 'hostels.php' . ($campusId ? '?campus=' . $campusId : ''));
    }
}

$page_title = 'Create an account';
$nav = 'register';
require __DIR__ . '/includes/header.php';
?>
<section class="container auth">
    <div class="auth-card card">
        <h1>Create your account</h1>
        <p class="muted">Free for students and hostel owners.</p>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <!-- Choosing student or owner reloads the page (register.php?role=...) with the right form -->
            <input type="hidden" name="role" value="<?= e($role) ?>">
            <p class="label">I am a</p>
            <div class="role-switch" role="group" aria-label="Account type">
                <a class="role-option<?= $role === 'student' ? ' is-active' : '' ?>" href="<?= e(url('register.php?role=student')) ?>"<?= $role === 'student' ? ' aria-current="true"' : '' ?>>
                    <span><?= icon('user') ?><b>Student</b><small>Looking for a hostel</small></span>
                </a>
                <a class="role-option<?= $role === 'owner' ? ' is-active' : '' ?>" href="<?= e(url('register.php?role=owner')) ?>"<?= $role === 'owner' ? ' aria-current="true"' : '' ?>>
                    <span><?= icon('home') ?><b>Hostel owner</b><small>I want to list my hostel</small></span>
                </a>
            </div>

            <div class="field">
                <label for="full_name">Full name</label>
                <input id="full_name" name="full_name" value="<?= e(old('full_name')) ?>" autocomplete="name" required>
                <?php if (isset($errors['full_name'])): ?><p class="error"><?= e($errors['full_name']) ?></p><?php endif; ?>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="email">E-mail</label>
                    <input id="email" type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required>
                    <?php if (isset($errors['email'])): ?><p class="error"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="phone">Phone (for SMS alerts)</label>
                    <input id="phone" name="phone" value="<?= e(old('phone')) ?>" placeholder="024 123 4567" autocomplete="tel" inputmode="tel" required>
                    <?php if (isset($errors['phone'])): ?><p class="error"><?= e($errors['phone']) ?></p><?php endif; ?>
                </div>
            </div>
            <?php if ($role === 'student'): ?>
            <div class="field">
                <label for="campus_id">My school <span class="muted">(optional)</span></label>
                <select id="campus_id" name="campus_id">
                    <option value="">Choose your campus</option>
                    <?php foreach (campuses() as $c): ?>
                        <option value="<?= $c['id'] ?>"<?= selected(old('campus_id'), $c['id']) ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="field-row">
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="text" class="secret" name="password" autocomplete="new-password" autocapitalize="none" autocorrect="off" spellcheck="false" minlength="6" required>
                    <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php else: ?><p class="hint">At least 6 characters (any letters, numbers or symbols).</p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="password_confirm">Confirm password</label>
                    <input id="password_confirm" type="text" class="secret" name="password_confirm" autocomplete="new-password" autocapitalize="none" autocorrect="off" spellcheck="false" required>
                    <?php if (isset($errors['password_confirm'])): ?><p class="error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
                </div>
            </div>
            <label class="check show-secret-row"><input type="checkbox" class="show-secret"> Show passwords</label>
            <button class="btn btn--block" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
