<?php
/**
 * Admin Dashboard – platform statistics from the database and shortcuts to every CRUD area.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$c = db_one("SELECT
    (SELECT COUNT(*) FROM users) AS users,
    (SELECT COUNT(*) FROM users WHERE role = 'admin') AS admins,
    (SELECT COUNT(*) FROM users WHERE created_at >= NOW() - INTERVAL 30 DAY) AS new_users,
    (SELECT COUNT(*) FROM muscle_groups) AS groups_n,
    (SELECT COUNT(*) FROM muscles) AS muscles,
    (SELECT COUNT(*) FROM muscle_parts) AS parts,
    (SELECT COUNT(*) FROM exercises) AS exercises,
    (SELECT COUNT(*) FROM exercises WHERE image_start_url IS NOT NULL OR gif_url IS NOT NULL OR video_url IS NOT NULL) AS with_media,
    (SELECT COUNT(*) FROM exercise_categories) AS categories,
    (SELECT COUNT(*) FROM workout_programs) AS programs,
    (SELECT COUNT(*) FROM rehabilitation_programs) AS rehab,
    (SELECT COUNT(*) FROM mobility_routines) AS mobility,
    (SELECT COUNT(*) FROM workout_plans) AS plans,
    (SELECT COUNT(*) FROM workout_sessions) AS sessions,
    (SELECT COUNT(*) FROM completed_exercises) AS completed");
$recentUsers = db_all('SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 6');
$popular = db_all('SELECT e.id, e.name_en, e.name_ar, COUNT(*) AS n FROM completed_exercises ce JOIN exercises e ON e.id = ce.exercise_id GROUP BY e.id, e.name_en, e.name_ar ORDER BY n DESC LIMIT 6');
$byGroup = db_all('SELECT g.name_en, g.name_ar, COUNT(e.id) AS n FROM muscle_groups g LEFT JOIN muscles m ON m.group_id = g.id LEFT JOIN exercises e ON e.target_muscle_id = m.id GROUP BY g.id, g.name_en, g.name_ar ORDER BY g.sort_order');
$maxGroup = max(array_merge([1], array_map('intval', array_column($byGroup, 'n'))));

$page_title = t('admin_dashboard');
$nav_active = 'admin';
require MT_ROOT . '/includes/layout/header.php';
$tile = fn ($icon, $value, $label, $href) => '<a class="card stat quick-link" style="padding:1.1rem" href="' . e(url($href)) . '"><div class="stat-icon">' . icon($icon) . '</div><div class="stat-value num">' . (int) $value . '</div><div class="stat-label">' . e($label) . '</div></a>';
?>
<div class="page-head">
    <div><p class="eyebrow"><?= e(t('nav_admin')) ?></p><h1><?= e(t('admin_dashboard')) ?></h1><p><?= e(t('admin_intro')) ?></p></div>
    <a class="btn btn-primary" href="<?= e(url('admin/users.php', ['action' => 'new'])) ?>"><?= icon('plus') ?><?= e(t('add_user')) ?></a>
</div>

<section class="grid grid-4 stats-grid section">
    <?= $tile('users', $c['users'], t('adm_users') . ' · ' . $c['admins'] . ' ' . t('admins'), 'admin/users.php') ?>
    <?= $tile('body', $c['muscles'], t('adm_muscles') . ' · ' . $c['groups_n'] . ' ' . t('groups'), 'admin/muscles.php') ?>
    <?= $tile('dumbbell', $c['exercises'], t('adm_exercises') . ' · ' . $c['with_media'] . ' ' . t('with_media'), 'admin/exercises.php') ?>
    <?= $tile('layers', $c['programs'], t('adm_programs'), 'admin/programs.php') ?>
    <?= $tile('heart', $c['rehab'], t('adm_rehab'), 'admin/rehab-programs.php') ?>
    <?= $tile('stretch', $c['mobility'], t('adm_mobility'), 'admin/mobility-routines.php') ?>
    <?= $tile('layers', $c['parts'], t('adm_parts'), 'admin/muscle-parts.php') ?>
    <?= $tile('tag', $c['categories'], t('adm_categories'), 'admin/categories.php') ?>
</section>

<section class="grid grid-3 stats-grid section">
    <div class="card stat"><div class="stat-icon"><?= icon('clipboard') ?></div><div class="stat-value num"><?= (int) $c['plans'] ?></div><div class="stat-label"><?= e(t('user_plans_total')) ?></div></div>
    <div class="card stat"><div class="stat-icon"><?= icon('calendar') ?></div><div class="stat-value num"><?= (int) $c['sessions'] ?></div><div class="stat-label"><?= e(t('sessions_logged')) ?></div></div>
    <div class="card stat"><div class="stat-icon"><?= icon('user') ?></div><div class="stat-value num"><?= (int) $c['new_users'] ?></div><div class="stat-label"><?= e(t('new_users_30')) ?></div></div>
</section>

<div class="split section">
    <section class="card">
        <div class="card-head"><h2><?= e(t('recent_users')) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/users.php')) ?>"><?= e(t('view_all')) ?></a></div>
        <div class="table-wrap"><table>
            <thead><tr><th><?= e(t('full_name')) ?></th><th><?= e(t('email')) ?></th><th><?= e(t('role')) ?></th><th><?= e(t('joined')) ?></th></tr></thead>
            <tbody><?php foreach ($recentUsers as $u): ?>
                <tr><td><?= e($u['full_name']) ?></td><td><?= e($u['email']) ?></td><td><span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : '' ?>"><?= e($u['role'] === 'admin' ? t('role_admin') : t('role_user')) ?></span></td><td class="num"><?= e(format_date($u['created_at'])) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
    <section class="card">
        <h2><?= e(t('exercises_per_group')) ?></h2>
        <?php foreach ($byGroup as $g): ?>
            <div style="margin-bottom:.55rem"><div class="progress-label"><span><?= e(tr($g, 'name')) ?></span><span class="num"><?= (int) $g['n'] ?></span></div>
                <div class="progress" style="height:7px"><span style="width:<?= (int) round($g['n'] / $maxGroup * 100) ?>%"></span></div></div>
        <?php endforeach; ?>
    </section>
</div>

<section class="card section">
    <h2><?= e(t('content_management')) ?></h2>
    <div class="quick-links">
        <a class="quick-link" href="<?= e(url('admin/users.php')) ?>"><?= icon('users') ?><b><?= e(t('adm_users')) ?></b><small><?= e(t('adm_users_short')) ?></small></a>
        <a class="quick-link" href="<?= e(url('admin/muscle-groups.php')) ?>"><?= icon('body') ?><b><?= e(t('adm_muscle_groups')) ?></b></a>
        <a class="quick-link" href="<?= e(url('admin/muscles.php')) ?>"><?= icon('target') ?><b><?= e(t('adm_muscles')) ?></b></a>
        <a class="quick-link" href="<?= e(url('admin/muscle-parts.php')) ?>"><?= icon('layers') ?><b><?= e(t('adm_parts')) ?></b></a>
        <a class="quick-link" href="<?= e(url('admin/exercises.php')) ?>"><?= icon('dumbbell') ?><b><?= e(t('adm_exercises')) ?></b></a>
        <a class="quick-link" href="<?= e(url('admin/categories.php')) ?>"><?= icon('tag') ?><b><?= e(t('adm_categories')) ?></b></a>
        <a class="quick-link" href="<?= e(url('admin/programs.php')) ?>"><?= icon('layers') ?><b><?= e(t('adm_programs')) ?></b></a>
        <a class="quick-link" href="<?= e(url('admin/rehab-programs.php')) ?>"><?= icon('heart') ?><b><?= e(t('adm_rehab')) ?></b></a>
        <a class="quick-link" href="<?= e(url('admin/mobility-routines.php')) ?>"><?= icon('stretch') ?><b><?= e(t('adm_mobility')) ?></b></a>
    </div>
</section>

<?php if ($popular): ?>
<section class="card section">
    <h2><?= e(t('most_logged_exercises')) ?></h2>
    <div class="row"><?php foreach ($popular as $p): ?><span class="chip"><?= e(tr($p, 'name')) ?> · <?= (int) $p['n'] ?></span><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php require MT_ROOT . '/includes/layout/footer.php'; ?>
