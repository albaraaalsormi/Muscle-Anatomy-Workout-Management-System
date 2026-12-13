<?php
/**
 * Interactive 3D muscular anatomy.
 * The Three.js viewer (assets/js/anatomy-viewer.js) loads the GLB model and maps its
 * named meshes to the muscles/parts stored in the database (muscles.mesh_names,
 * muscle_parts.mesh_names). Details for a clicked muscle come from api/muscle.php.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_login();

$groups = db_all('SELECT id, slug, name_en, name_ar, region FROM muscle_groups ORDER BY sort_order');
$muscles = db_all('SELECT id, group_id, slug, name_en, name_ar, mesh_names FROM muscles ORDER BY sort_order');
$parts = db_all('SELECT id, muscle_id, name_en, name_ar, mesh_names FROM muscle_parts ORDER BY muscle_id, sort_order');

// Data passed to JavaScript (localised names only; details are fetched on demand).
$jsMuscles = [];
foreach ($muscles as $m) {
    $jsMuscles[] = [
        'id' => (int) $m['id'],
        'slug' => $m['slug'],
        'group' => (int) $m['group_id'],
        'name' => tr($m, 'name'),
        'mesh' => $m['mesh_names'] ? array_map('trim', explode(',', strtolower($m['mesh_names']))) : [],
        'parts' => array_values(array_map(fn ($p) => [
            'id' => (int) $p['id'],
            'name' => tr($p, 'name'),
            'mesh' => $p['mesh_names'] ? array_map('trim', explode(',', strtolower($p['mesh_names']))) : [],
        ], array_filter($parts, fn ($p) => (int) $p['muscle_id'] === (int) $m['id']))),
    ];
}
$selectedSlug = input_str($_GET, 'muscle', 80);
$config = [
    'model' => url('assets/models/muscular-system-superficial.glb'),
    'api' => url('api/muscle.php'),
    'exerciseUrl' => url('exercises/view.php'),
    'muscleUrl' => url('anatomy/muscle.php'),
    'selected' => $selectedSlug,
    'muscles' => $jsMuscles,
    'i18n' => [
        'loading' => t('model_loading'), 'error' => t('model_error'), 'deep' => t('deep_muscle_note'),
        'description' => t('description'), 'function' => t('function'), 'location' => t('location'),
        'parts' => t('anatomical_parts'), 'related' => t('related_muscles'), 'exercises' => t('target_exercises'),
        'secondaryEx' => t('secondary_exercises'), 'noExercises' => t('no_exercises_for_muscle'),
        'fullDetails' => t('full_details'), 'group' => t('muscle_group'), 'clickHint' => t('click_part_hint'),
        'allParts' => t('whole_muscle'), 'selectedPart' => t('selected_part'),
    ],
];

$page_title = t('nav_anatomy');
$nav_active = 'anatomy';
$extra_head = '<script type="importmap">' . json_encode(['imports' => [
    'three' => url('assets/vendor/three/three.module.js'),
    'three/addons/' => url('assets/vendor/three/addons/'),
]], JSON_UNESCAPED_SLASHES) . '</script>';
$extra_footer = '<script id="anatomy-config" type="application/json">' . json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
    . '<script type="module" src="' . e(asset('js/anatomy-viewer.js')) . '"></script>';
require MT_ROOT . '/includes/layout/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('anatomy_eyebrow')) ?></p>
        <h1><?= e(t('anatomy_title')) ?></h1>
        <p><?= e(t('anatomy_intro')) ?></p>
    </div>
</div>

<div class="anatomy-layout">
    <!-- Muscle browser (list) -->
    <aside class="card muscle-browser" aria-label="<?= e(t('muscle_list')) ?>">
        <input type="search" class="search" id="muscle-search" placeholder="<?= e(t('search_muscles')) ?>" aria-label="<?= e(t('search_muscles')) ?>">
        <div class="muscle-list" id="muscle-list">
            <?php foreach ($groups as $g): ?>
                <div class="muscle-group-block" data-group="<?= (int) $g['id'] ?>">
                    <p class="muscle-group-title"><span><?= e(tr($g, 'name')) ?></span><span><?= e(t('region_' . $g['region'])) ?></span></p>
                    <?php foreach ($muscles as $m): if ((int) $m['group_id'] !== (int) $g['id']) continue; ?>
                        <button type="button" class="muscle-btn" data-muscle="<?= e($m['slug']) ?>" aria-pressed="false">
                            <span><?= e(tr($m, 'name')) ?></span>
                            <span class="mesh-dot<?= $m['mesh_names'] ? '' : ' is-deep' ?>" title="<?= e($m['mesh_names'] ? t('selectable_in_model') : t('deep_muscle_short')) ?>"></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="legend">
            <span><span class="mesh-dot"></span><?= e(t('selectable_in_model')) ?></span>
            <span><span class="mesh-dot is-deep"></span><?= e(t('deep_muscle_short')) ?></span>
        </div>
    </aside>

    <!-- 3D viewer -->
    <section class="card viewer-card" id="viewer" aria-label="<?= e(t('model_label')) ?>">
        <div class="viewer-toolbar" role="toolbar" aria-label="<?= e(t('viewer_controls')) ?>">
            <button class="btn btn-ghost view-btn is-active" type="button" data-view="front" aria-pressed="true"><?= e(t('front')) ?></button>
            <button class="btn btn-ghost view-btn" type="button" data-view="back" aria-pressed="false"><?= e(t('back')) ?></button>
            <button class="btn btn-ghost" type="button" id="btn-rotate" aria-pressed="false" title="<?= e(t('auto_rotate')) ?>"><?= icon('rotate') ?><span class="hide-sm">360°</span></button>
            <button class="btn btn-ghost" type="button" id="btn-zoom-in" title="<?= e(t('zoom_in')) ?>" aria-label="<?= e(t('zoom_in')) ?>"><?= icon('zoom-in') ?></button>
            <button class="btn btn-ghost" type="button" id="btn-zoom-out" title="<?= e(t('zoom_out')) ?>" aria-label="<?= e(t('zoom_out')) ?>"><?= icon('zoom-out') ?></button>
            <button class="btn btn-ghost" type="button" id="btn-reset" title="<?= e(t('reset_view')) ?>"><?= icon('refresh') ?><span class="hide-sm"><?= e(t('reset')) ?></span></button>
        </div>
        <canvas id="anatomy-canvas"></canvas>
        <div class="hover-label" id="hover-label"></div>
        <div class="viewer-status" id="viewer-status" role="status">
            <div><div class="spinner"></div><span id="viewer-status-text"><?= e(t('model_loading')) ?></span></div>
        </div>
        <p class="viewer-hint"><?= e(t('viewer_hint')) ?></p>
    </section>

    <!-- Selected muscle information -->
    <aside class="card muscle-info" id="muscle-info" aria-live="polite">
        <div class="empty-state" style="padding:1.5rem .5rem">
            <?= icon('target') ?>
            <h2><?= e(t('select_a_muscle')) ?></h2>
            <p><?= e(t('select_a_muscle_text')) ?></p>
        </div>
    </aside>
</div>

<section class="card section" style="margin-top:1.25rem">
    <h3 class="section-title"><?= icon('info') ?><?= e(t('model_notes_title')) ?></h3>
    <p class="muted small" style="margin:0"><?= e(t('model_notes_text')) ?></p>
</section>
<?php require MT_ROOT . '/includes/layout/footer.php'; ?>
