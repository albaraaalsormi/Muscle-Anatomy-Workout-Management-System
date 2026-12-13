<?php
/**
 * Ready-made workout programs (PPL, Upper/Lower, Full Body, Strength) – filter by level and split.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_login();

$level = input_enum($_GET, 'level', ['beginner', 'intermediate', 'advanced']);
$split = input_enum($_GET, 'split', ['ppl', 'upper_lower', 'full_body', 'strength']);

$where = ['p.is_active = 1'];
$params = [];
if ($level) { $where[] = 'p.level = ?'; $params[] = $level; }
if ($split) { $where[] = 'p.split_type = ?'; $params[] = $split; }
$programs = db_all(
    "SELECT p.*, (SELECT COUNT(*) FROM workout_program_days d WHERE d.program_id = p.id) AS day_count,
            (SELECT COUNT(*) FROM workout_program_days d JOIN workout_program_exercises x ON x.program_day_id = d.id WHERE d.program_id = p.id) AS ex_count
     FROM workout_programs p WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(p.level,'beginner','intermediate','advanced'), p.name_en", $params);

$page_title = t('nav_programs');
$nav_active = 'programs';
require MT_ROOT . '/includes/layout/header.php';
$chip = function (string $key, string $value, string $label) {
    $q = $_GET;
    if ($value === '') unset($q[$key]); else $q[$key] = $value;
    $active = ($_GET[$key] ?? '') === $value;
    return '<a class="chip chip-link' . ($active ? ' badge-accent' : '') . '" href="?' . e(http_build_query($q)) . '">' . e($label) . '</a>';
};
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('programs_eyebrow')) ?></p>
        <h1><?= e(t('programs_title')) ?></h1>
        <p><?= e(t('programs_intro')) ?></p>
    </div>
</div>

<div class="card section">
    <div class="row" style="margin-bottom:.6rem"><span class="faint small" style="min-width:90px"><?= e(t('level')) ?>:</span>
        <?= $chip('level', '', t('all')) ?><?php foreach (['beginner', 'intermediate', 'advanced'] as $l) echo $chip('level', $l, t('level_' . $l)); ?></div>
    <div class="row"><span class="faint small" style="min-width:90px"><?= e(t('split')) ?>:</span>
        <?= $chip('split', '', t('all')) ?><?php foreach (['ppl', 'upper_lower', 'full_body', 'strength'] as $s) echo $chip('split', $s, split_label($s)); ?></div>
</div>

<?php if (!$programs): ?>
    <div class="card empty-state"><?= icon('layers') ?><h2><?= e(t('no_results')) ?></h2></div>
<?php else: ?>
<div class="grid grid-3">
    <?php foreach ($programs as $p): ?>
        <a class="tile" href="<?= e(url('programs/view.php', ['id' => $p['id']])) ?>">
            <div class="row-between"><span class="badge badge-accent"><?= icon('layers') ?><?= e(split_label($p['split_type'])) ?></span><?= difficulty_badge($p['level']) ?></div>
            <h3 style="margin-top:.5rem"><?= e(tr($p, 'name')) ?></h3>
            <p><?= e(mb_strimwidth(tr($p, 'description'), 0, 170, '…')) ?></p>
            <div class="tile-meta">
                <span class="chip"><?= icon('calendar') ?><?= (int) $p['days_per_week'] ?> <?= e(t('days_per_week')) ?></span>
                <span class="chip"><?= icon('clock') ?><?= (int) $p['duration_weeks'] ?> <?= e(t('weeks')) ?></span>
                <span class="chip"><?= icon('dumbbell') ?><?= (int) $p['ex_count'] ?> <?= e(t('exercises')) ?></span>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require MT_ROOT . '/includes/layout/footer.php'; ?>
