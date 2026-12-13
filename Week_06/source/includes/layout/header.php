<?php
/**
 * Page header + application shell.
 * Variables a page may set before including this file:
 *   $page_title  – text for <title> and the top bar
 *   $layout      – 'app' (default, sidebar) or 'auth' (centered login/register card)
 *   $nav_active  – key of the active sidebar link
 *   $extra_head  – extra HTML for <head> (e.g. import maps)
 */
$layout      = $layout ?? 'app';
$page_title  = $page_title ?? 'MuscleTech';
$nav_active  = $nav_active ?? '';
$user        = current_user();
$lang        = current_lang();
$otherLang   = $lang === 'ar' ? 'en' : 'ar';
$langSwitch  = url('lang.php', ['to' => $otherLang, 'return' => current_url()]);

/** Sidebar link helper. */
$navLink = function (string $key, string $href, string $iconName, string $label) use ($nav_active): string {
    $active = $nav_active === $key ? ' is-active" aria-current="page' : '';
    return '<a class="nav-link' . $active . '" href="' . e(url($href)) . '">' . icon($iconName) . '<span>' . e($label) . '</span></a>';
};
?><!doctype html>
<html lang="<?= e($lang) ?>" dir="<?= e(lang_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= e($page_title) ?> · MuscleTech</title>
    <link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?= $extra_head ?? '' ?>
</head>
<body class="layout-<?= e($layout) ?>">
<a class="skip-link" href="#main"><?= e(t('skip_to_content')) ?></a>
<?php if ($layout === 'auth'): ?>
<div class="auth-shell">
    <div class="auth-topbar">
        <a class="brand" href="<?= e(url('login.php')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="34" height="34"><span>Muscle<b>Tech</b></span></a>
        <a class="btn btn-ghost btn-sm" href="<?= e($langSwitch) ?>"><?= icon('globe') ?><span><?= e(t('switch_lang')) ?></span></a>
    </div>
    <main id="main" class="auth-main">
<?php else: ?>
<div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="<?= e(t('main_navigation')) ?>">
        <div class="sidebar-head">
            <a class="brand" href="<?= e(url('dashboard/')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="34" height="34"><span>Muscle<b>Tech</b></span></a>
            <button class="icon-btn sidebar-close" type="button" data-sidebar-close aria-label="<?= e(t('close_menu')) ?>"><?= icon('x') ?></button>
        </div>
        <nav class="nav">
            <p class="nav-heading"><?= e(t('nav_training')) ?></p>
            <?= $navLink('dashboard', 'dashboard/', 'home', t('nav_overview')) ?>
            <?= $navLink('anatomy', 'anatomy/', 'body', t('nav_anatomy')) ?>
            <?= $navLink('exercises', 'exercises/', 'dumbbell', t('nav_exercises')) ?>
            <?= $navLink('programs', 'programs/', 'layers', t('nav_programs')) ?>
            <?= $navLink('rehabilitation', 'rehabilitation/', 'heart', t('nav_rehab')) ?>
            <?= $navLink('mobility', 'mobility/', 'stretch', t('nav_mobility')) ?>
            <p class="nav-heading"><?= e(t('nav_personal')) ?></p>
            <?= $navLink('plans', 'plans/', 'clipboard', t('nav_plans')) ?>
            <?= $navLink('progress', 'progress/', 'chart', t('nav_progress')) ?>
            <?= $navLink('profile', 'dashboard/profile.php', 'user', t('nav_profile')) ?>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <p class="nav-heading"><?= e(t('nav_admin')) ?></p>
                <?= $navLink('admin', 'admin/', 'shield', t('admin_dashboard')) ?>
                <?= $navLink('admin-users', 'admin/users.php', 'users', t('adm_users')) ?>
                <?= $navLink('admin-anatomy', 'admin/muscles.php', 'body', t('adm_anatomy')) ?>
                <?= $navLink('admin-exercises', 'admin/exercises.php', 'dumbbell', t('adm_exercises')) ?>
                <?= $navLink('admin-programs', 'admin/programs.php', 'layers', t('adm_programs')) ?>
                <?= $navLink('admin-rehab', 'admin/rehab-programs.php', 'heart', t('adm_rehab')) ?>
                <?= $navLink('admin-mobility', 'admin/mobility-routines.php', 'stretch', t('adm_mobility')) ?>
            <?php endif; ?>
        </nav>
        <form class="sidebar-foot" method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button class="nav-link nav-logout" type="submit"><?= icon('logout') ?><span><?= e(t('nav_logout')) ?></span></button>
        </form>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-close></div>
    <div class="app-main">
        <header class="topbar">
            <button class="icon-btn menu-toggle" type="button" data-sidebar-open aria-label="<?= e(t('open_menu')) ?>" aria-controls="sidebar"><?= icon('menu') ?></button>
            <h1 class="topbar-title"><?= e($page_title) ?></h1>
            <div class="topbar-actions">
                <a class="btn btn-ghost btn-sm" href="<?= e($langSwitch) ?>" title="<?= e(t('switch_lang')) ?>"><?= icon('globe') ?><span class="hide-sm"><?= e(t('switch_lang')) ?></span></a>
                <?php if ($user): ?>
                <a class="user-chip" href="<?= e(url('dashboard/profile.php')) ?>">
                    <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
                    <span class="user-chip-text hide-sm"><b><?= e($user['full_name']) ?></b><small><?= e($user['role'] === 'admin' ? t('role_admin') : t('role_user')) ?></small></span>
                </a>
                <?php endif; ?>
            </div>
        </header>
        <main id="main" class="content">
<?php endif; ?>
<?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= icon($f['type'] === 'error' ? 'alert' : ($f['type'] === 'success' ? 'check-circle' : 'info')) ?><span><?= e($f['message']) ?></span></div>
<?php endforeach; ?>
