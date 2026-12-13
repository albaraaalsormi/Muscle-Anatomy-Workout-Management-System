<?php
/**
 * Exercise library: search + filters (muscle group, individual muscle, difficulty,
 * equipment, category) with pagination. Filters are applied in SQL with bound parameters.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_login();

$q = input_str($_GET, 'q', 100);
$groupId = input_int($_GET, 'group');
$muscleId = input_int($_GET, 'muscle');
$difficulty = input_enum($_GET, 'difficulty', ['beginner', 'intermediate', 'advanced']);
$equipmentId = input_int($_GET, 'equipment');
$categoryId = input_int($_GET, 'category');
$page = max(1, input_int($_GET, 'page', 1));

$where = ['e.is_active = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(e.name_en LIKE ? OR e.name_ar LIKE ? OR e.description_en LIKE ? OR e.description_ar LIKE ? OR m.name_en LIKE ? OR m.name_ar LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
if ($groupId) {
    $where[] = 'm.group_id = ?';
    $params[] = $groupId;
}
if ($muscleId) {
    // Individual muscle: exercises where it is the target OR a secondary muscle.
    $where[] = '(e.target_muscle_id = ? OR EXISTS (SELECT 1 FROM exercise_secondary_muscles s WHERE s.exercise_id = e.id AND s.muscle_id = ?))';
    array_push($params, $muscleId, $muscleId);
}
if ($difficulty) {
    $where[] = 'e.difficulty = ?';
    $params[] = $difficulty;
}
if ($equipmentId) {
    $where[] = 'e.equipment_id = ?';
    $params[] = $equipmentId;
}
if ($categoryId) {
    $where[] = 'e.category_id = ?';
    $params[] = $categoryId;
}
$whereSql = ' WHERE ' . implode(' AND ', $where);

$total = (int) db_value('SELECT COUNT(*) FROM exercises e JOIN muscles m ON m.id = e.target_muscle_id' . $whereSql, $params);
$perPage = 24;
[$offset, $pages, $page] = paginate($total, $perPage, $page);
$exercises = db_all(exercise_select_sql() . $whereSql . " ORDER BY g.sort_order, m.sort_order, e.difficulty, e.name_en LIMIT $perPage OFFSET $offset", $params);

$groups = db_all('SELECT id, name_en, name_ar FROM muscle_groups ORDER BY sort_order');
$muscles = db_all('SELECT id, group_id, name_en, name_ar FROM muscles ORDER BY sort_order');
$equipment = db_all('SELECT id, name_en, name_ar FROM equipment ORDER BY name_en');
$categories = db_all('SELECT id, name_en, name_ar FROM exercise_categories ORDER BY id');
$hasFilters = $q !== '' || $groupId || $muscleId || $difficulty || $equipmentId || $categoryId;

$page_title = t('nav_exercises');
$nav_active = 'exercises';
require MT_ROOT . '/includes/layout/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('library_eyebrow')) ?></p>
        <h1><?= e(t('library_title')) ?></h1>
        <p><?= e(t('library_intro')) ?></p>
    </div>
</div>

<form class="card filters section" method="get" role="search">
    <label class="field"><span><?= e(t('search')) ?></span>
        <div class="input-icon"><?= icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('search_exercises')) ?>"></div></label>
    <label class="field"><span><?= e(t('muscle_group')) ?></span>
        <select name="group"><option value=""><?= e(t('all')) ?></option>
            <?php foreach ($groups as $g): ?><option value="<?= (int) $g['id'] ?>" <?= $groupId === (int) $g['id'] ? 'selected' : '' ?>><?= e(tr($g, 'name')) ?></option><?php endforeach; ?>
        </select></label>
    <label class="field"><span><?= e(t('individual_muscle')) ?></span>
        <select name="muscle"><option value=""><?= e(t('all')) ?></option>
            <?php foreach ($groups as $g): ?><optgroup label="<?= e(tr($g, 'name')) ?>">
                <?php foreach ($muscles as $m): if ((int) $m['group_id'] !== (int) $g['id']) continue; ?>
                    <option value="<?= (int) $m['id'] ?>" <?= $muscleId === (int) $m['id'] ? 'selected' : '' ?>><?= e(tr($m, 'name')) ?></option>
                <?php endforeach; ?></optgroup><?php endforeach; ?>
        </select></label>
    <label class="field"><span><?= e(t('difficulty')) ?></span>
        <select name="difficulty"><option value=""><?= e(t('all')) ?></option>
            <?php foreach (['beginner', 'intermediate', 'advanced'] as $lv): ?><option value="<?= $lv ?>" <?= $difficulty === $lv ? 'selected' : '' ?>><?= e(t('level_' . $lv)) ?></option><?php endforeach; ?>
        </select></label>
    <label class="field"><span><?= e(t('equipment')) ?></span>
        <select name="equipment"><option value=""><?= e(t('all')) ?></option>
            <?php foreach ($equipment as $q2): ?><option value="<?= (int) $q2['id'] ?>" <?= $equipmentId === (int) $q2['id'] ? 'selected' : '' ?>><?= e(tr($q2, 'name')) ?></option><?php endforeach; ?>
        </select></label>
    <div class="row" style="align-self:end">
        <button class="btn btn-primary" type="submit"><?= icon('search') ?><span class="hide-sm"><?= e(t('apply')) ?></span></button>
        <?php if ($hasFilters): ?><a class="btn btn-ghost" href="<?= e(url('exercises/')) ?>" title="<?= e(t('clear')) ?>"><?= icon('x') ?></a><?php endif; ?>
    </div>
    <div class="row" style="grid-column:1/-1">
        <span class="faint small"><?= e(t('category')) ?>:</span>
        <?php $cq = $_GET; unset($cq['category'], $cq['page']); ?>
        <a class="chip chip-link<?= !$categoryId ? ' badge-accent' : '' ?>" href="?<?= e(http_build_query($cq)) ?>"><?= e(t('all')) ?></a>
        <?php foreach ($categories as $c): $cq['category'] = $c['id']; ?>
            <a class="chip chip-link<?= $categoryId === (int) $c['id'] ? ' badge-accent' : '' ?>" href="?<?= e(http_build_query($cq)) ?>"><?= e(tr($c, 'name')) ?></a>
        <?php endforeach; ?>
    </div>
</form>

<p class="muted"><?= e(t('results_count', ['n' => $total])) ?></p>
<?php if (!$exercises): ?>
    <div class="card empty-state"><?= icon('search') ?><h2><?= e(t('no_results')) ?></h2><p><?= e(t('no_results_text')) ?></p></div>
<?php else: ?>
    <div class="grid grid-auto"><?php foreach ($exercises as $ex) echo exercise_tile($ex); ?></div>
    <?= pagination_links($pages, $page) ?>
<?php endif; ?>
<?php require MT_ROOT . '/includes/layout/footer.php'; ?>
