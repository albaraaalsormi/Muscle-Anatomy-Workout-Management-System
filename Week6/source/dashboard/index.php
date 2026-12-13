<?php
/**
 * User dashboard (overview). All numbers come from the logged-in user's own records.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_login();
$uid = (int) $user['id'];

$week = progress_summary($uid, 7);
$month = progress_summary($uid, 30);
$streak = progress_streak($uid);
$plans = array_slice(array_filter(user_plans($uid), fn ($p) => (int) $p['is_active'] === 1), 0, 3);
$activePlans = (int) db_value('SELECT COUNT(*) FROM workout_plans WHERE user_id = ? AND is_active = 1', [$uid]);
$recent = db_all(
    'SELECT s.*, p.name AS plan_name, (SELECT COUNT(*) FROM completed_exercises ce WHERE ce.session_id = s.id) AS ex_count
     FROM workout_sessions s LEFT JOIN workout_plans p ON p.id = s.plan_id
     WHERE s.user_id = ? ORDER BY s.session_date DESC, s.id DESC LIMIT 5', [$uid]);
$series = progress_activity_series($uid, 14);
$library = db_one('SELECT (SELECT COUNT(*) FROM exercises WHERE is_active=1) ex, (SELECT COUNT(*) FROM muscles) mu, (SELECT COUNT(*) FROM workout_programs WHERE is_active=1) pr, (SELECT COUNT(*) FROM rehabilitation_programs WHERE is_active=1) rh');

$page_title = t('nav_overview');
$nav_active = 'dashboard';
require MT_ROOT . '/includes/layout/header.php';
?>
<section class="card hero-banner section">
    <div>
        <p class="eyebrow"><?= e(t('dashboard_eyebrow')) ?></p>
        <h1><?= e(t('welcome_name', ['name' => $user['full_name']])) ?></h1>
        <p class="muted" style="margin:0"><?= e(t('dashboard_intro')) ?></p>
    </div>
    <div class="row">
        <a class="btn btn-primary" href="<?= e(url('plans/')) ?>"><?= icon('clipboard') ?><?= e(t('nav_plans')) ?></a>
        <a class="btn btn-secondary" href="<?= e(url('anatomy/')) ?>"><?= icon('body') ?><?= e(t('nav_anatomy')) ?></a>
    </div>
</section>

<section class="grid grid-4 stats-grid section">
    <div class="card stat"><div class="stat-icon"><?= icon('calendar') ?></div><div class="stat-value num"><?= (int) $week['sessions'] ?></div><div class="stat-label"><?= e(t('stat_sessions_week')) ?></div></div>
    <div class="card stat"><div class="stat-icon"><?= icon('check-circle') ?></div><div class="stat-value num"><?= (int) $month['exercises'] ?></div><div class="stat-label"><?= e(t('stat_exercises_month')) ?></div></div>
    <div class="card stat"><div class="stat-icon"><?= icon('clipboard') ?></div><div class="stat-value num"><?= $activePlans ?></div><div class="stat-label"><?= e(t('stat_active_plans')) ?></div></div>
    <div class="card stat"><div class="stat-icon"><?= icon('flame') ?></div><div class="stat-value num"><?= $streak ?></div><div class="stat-label"><?= e(t('stat_streak')) ?></div></div>
</section>

<div class="split section">
    <section class="card">
        <div class="card-head"><h2><?= e(t('activity_14_days')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('progress/')) ?>"><?= e(t('view_progress')) ?></a></div>
        <div class="chart"><?= svg_bar_chart($series, t('no_activity_yet')) ?></div>
        <p class="faint small" style="margin:.5rem 0 0"><?= e(t('chart_caption_exercises')) ?></p>
    </section>

    <section class="card">
        <div class="card-head"><h2><?= e(t('active_plans')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('plans/')) ?>"><?= e(t('view_all')) ?></a></div>
        <?php if (!$plans): ?>
            <div class="empty-state" style="padding:1rem"><?= icon('clipboard') ?><p><?= e(t('no_plans_yet')) ?></p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('programs/')) ?>"><?= e(t('browse_programs')) ?></a></div>
        <?php else: foreach ($plans as $p): $pct = $p['total_ex'] ? (int) round($p['done_ex'] / $p['total_ex'] * 100) : 0; ?>
            <a href="<?= e(url('plans/view.php', ['id' => $p['id']])) ?>" style="display:block;color:inherit;margin-bottom:1rem">
                <div class="progress-label"><b style="color:var(--text)"><?= e($p['name']) ?></b><span><?= $pct ?>%</span></div>
                <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
                <small class="faint"><?= (int) $p['done_ex'] ?> / <?= (int) $p['total_ex'] ?> <?= e(t('exercises_done')) ?> · <?= (int) $p['session_count'] ?> <?= e(t('sessions')) ?></small>
            </a>
        <?php endforeach; endif; ?>
    </section>
</div>

<div class="split section">
    <section class="card">
        <div class="card-head"><h2><?= e(t('recent_sessions')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('progress/log.php')) ?>"><?= icon('plus') ?><?= e(t('log_workout')) ?></a></div>
        <?php if (!$recent): ?>
            <p class="muted"><?= e(t('no_sessions_yet')) ?></p>
        <?php else: ?>
            <ul class="list-plain">
            <?php foreach ($recent as $s): ?>
                <li>
                    <span><b><?= e(format_date($s['session_date'])) ?></b> <span class="faint">· <?= e($s['plan_name'] ?: t('free_session')) ?></span></span>
                    <span class="row"><span class="chip"><?= icon('check') ?><?= (int) $s['ex_count'] ?></span><span class="chip"><?= icon('clock') ?><?= (int) $s['duration_minutes'] ?> <?= e(t('min_short')) ?></span></span>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2><?= e(t('explore')) ?></h2>
        <div class="quick-links">
            <a class="quick-link" href="<?= e(url('exercises/')) ?>"><?= icon('dumbbell') ?><b><?= e(t('nav_exercises')) ?></b><small><?= (int) $library['ex'] ?> <?= e(t('exercises')) ?></small></a>
            <a class="quick-link" href="<?= e(url('anatomy/')) ?>"><?= icon('body') ?><b><?= e(t('nav_anatomy')) ?></b><small><?= (int) $library['mu'] ?> <?= e(t('muscles')) ?></small></a>
            <a class="quick-link" href="<?= e(url('programs/')) ?>"><?= icon('layers') ?><b><?= e(t('nav_programs')) ?></b><small><?= (int) $library['pr'] ?> <?= e(t('programs')) ?></small></a>
            <a class="quick-link" href="<?= e(url('rehabilitation/')) ?>"><?= icon('heart') ?><b><?= e(t('nav_rehab')) ?></b><small><?= (int) $library['rh'] ?> <?= e(t('programs')) ?></small></a>
        </div>
    </section>
</div>
<?php require MT_ROOT . '/includes/layout/footer.php'; ?>
