<?php
/**
 * Public registration.
 * IMPORTANT: the role is never read from the form – every public account is created
 * with role = 'user'. Admin rights can only be granted by an existing admin
 * (admin/users.php) or by the CLI script database/create-admin.php.
 */
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard/');
}

$errors = [];
$name = '';
$email = '';

if (is_post()) {
    verify_csrf();
    $name = input_str($_POST, 'full_name', 100);
    $email = mb_strtolower(input_str($_POST, 'email', 190));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($name) < 2) {
        $errors[] = t('name_required');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('email_invalid');
    }
    $errors = array_merge($errors, password_problems($password));
    if ($password !== $confirm) {
        $errors[] = t('pw_mismatch');
    }
    if (!$errors && db_value('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) {
        $errors[] = t('email_taken');
    }

    if (!$errors) {
        // Role is hard-coded to 'user' for public sign-ups.
        db_exec(
            "INSERT INTO users (full_name, email, password_hash, role, preferred_lang) VALUES (?, ?, ?, 'user', ?)",
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), current_lang()]
        );
        $user = db_one('SELECT id, full_name, role, preferred_lang FROM users WHERE id = ?', [db_insert_id()]);
        login_user($user);
        flash('success', t('account_created'));
        redirect('dashboard/');
    }
}

$layout = 'auth';
$page_title = t('register');
require __DIR__ . '/includes/layout/header.php';
?>
<div class="auth-grid">
    <section class="auth-hero" aria-hidden="true">
        <div class="auth-hero-glow"></div>
        <p class="eyebrow"><?= e(t('tagline_eyebrow')) ?></p>
        <h2 class="auth-hero-title"><?= e(t('register_hero')) ?></h2>
        <ul class="auth-points">
            <li><?= icon('clipboard') ?><?= e(t('point_plans')) ?></li>
            <li><?= icon('heart') ?><?= e(t('point_rehab')) ?></li>
            <li><?= icon('globe') ?><?= e(t('point_bilingual')) ?></li>
        </ul>
    </section>

    <section class="card glass auth-card">
        <h1><?= e(t('register_title')) ?></h1>
        <p class="muted"><?= e(t('register_subtitle')) ?></p>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error" role="alert"><?= icon('alert') ?><span><?= e($err) ?></span></div>
        <?php endforeach; ?>

        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <label class="field">
                <span><?= e(t('full_name')) ?></span>
                <div class="input-icon"><?= icon('user') ?><input type="text" name="full_name" value="<?= e($name) ?>" required maxlength="100" autocomplete="name"></div>
            </label>
            <label class="field">
                <span><?= e(t('email')) ?></span>
                <div class="input-icon"><?= icon('mail') ?><input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email"></div>
            </label>
            <div class="form-row">
                <label class="field">
                    <span><?= e(t('password')) ?></span>
                    <div class="input-icon"><?= icon('lock') ?><input type="password" name="password" required minlength="8" autocomplete="new-password"></div>
                </label>
                <label class="field">
                    <span><?= e(t('password_confirm')) ?></span>
                    <div class="input-icon"><?= icon('lock') ?><input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></div>
                </label>
            </div>
            <p class="hint"><?= e(t('pw_hint')) ?></p>
            <button class="btn btn-primary btn-block" type="submit"><?= e(t('create_account')) ?></button>
        </form>
        <p class="auth-switch"><?= e(t('have_account')) ?> <a href="<?= e(url('login.php')) ?>"><?= e(t('login')) ?></a></p>
    </section>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
