<?php
/**
 * Login page (first page of the site).
 * Security: CSRF token, prepared statement, password_verify(), session id regeneration,
 * brute-force throttling and a generic error message (does not reveal which field was wrong).
 */
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard/');
}

$errors = [];
$email = '';

if (is_post()) {
    verify_csrf();
    $email = mb_strtolower(input_str($_POST, 'email', 190));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = t('fill_all_fields');
    } elseif (too_many_attempts($email)) {
        $errors[] = t('too_many_attempts', ['minutes' => MT_LOCK_MINUTES]);
    } else {
        $user = db_one('SELECT id, full_name, password_hash, role, is_active, preferred_lang FROM users WHERE email = ?', [$email]);
        if ($user && password_verify($password, $user['password_hash'])) {
            if ((int) $user['is_active'] !== 1) {
                $errors[] = t('account_disabled');
            } else {
                // Upgrade the hash automatically if PHP's default algorithm changes.
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
                }
                clear_attempts($email);
                login_user($user);
                $target = safe_return_url($_SESSION['after_login'] ?? null, $user['role'] === 'admin' ? 'admin/' : 'dashboard/');
                unset($_SESSION['after_login']);
                flash('success', t('welcome_back', ['name' => $user['full_name']]));
                redirect($target);
            }
        } else {
            record_failed_attempt($email);
            $errors[] = t('invalid_login');
        }
    }
}

$layout = 'auth';
$page_title = t('login');
require __DIR__ . '/includes/layout/header.php';
?>
<div class="auth-grid">
    <section class="auth-hero" aria-hidden="true">
        <div class="auth-hero-glow"></div>
        <p class="eyebrow"><?= e(t('tagline_eyebrow')) ?></p>
        <h2 class="auth-hero-title"><?= e(t('tagline_title')) ?></h2>
        <ul class="auth-points">
            <li><?= icon('body') ?><?= e(t('point_anatomy')) ?></li>
            <li><?= icon('dumbbell') ?><?= e(t('point_library')) ?></li>
            <li><?= icon('layers') ?><?= e(t('point_programs')) ?></li>
            <li><?= icon('chart') ?><?= e(t('point_progress')) ?></li>
        </ul>
    </section>

    <section class="card glass auth-card">
        <h1><?= e(t('login_title')) ?></h1>
        <p class="muted"><?= e(t('login_subtitle')) ?></p>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error" role="alert"><?= icon('alert') ?><span><?= e($err) ?></span></div>
        <?php endforeach; ?>

        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <label class="field">
                <span><?= e(t('email')) ?></span>
                <div class="input-icon"><?= icon('mail') ?><input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" maxlength="190"></div>
            </label>
            <label class="field">
                <span><?= e(t('password')) ?></span>
                <div class="input-icon"><?= icon('lock') ?><input type="password" name="password" required autocomplete="current-password"></div>
            </label>
            <button class="btn btn-primary btn-block" type="submit"><?= e(t('login')) ?></button>
        </form>
        <p class="auth-switch"><?= e(t('no_account')) ?> <a href="<?= e(url('register.php')) ?>"><?= e(t('create_account')) ?></a></p>
    </section>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
