<?php
/**
 * My Plans – list the user's own plans and create a new custom plan.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_login();
$plans = user_plans((int) $user['id']);

$page_title = t('nav_plans');
$nav_active = 'plans';
require MT_ROOT . '/includes/layout/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('plans_eyebrow')) ?></p>
        <h1><?= e(t('plans_title')) ?></h1>
        <p><?= e(t('plans_intro')) ?></p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="<?= e(url('programs/')) ?>"><?= icon('layers') ?><?= e(t('add_ready_program')) ?></a>
    </div>
</div>

<div class="split">
    <section>
        <?php if (!$plans): ?>
            <div class="card empty-state"><?= icon('clipboard') ?><h2><?= e(t('no_plans_title')) ?></h2><p><?= e(t('no_plans_yet')) ?></p></div>
        <?php else: ?>
            <div class="grid grid-2">
            <?php foreach ($plans as $p): $pct = $p['total_ex'] ? (int) round($p['done_ex'] / $p['total_ex'] * 100) : 0; ?>
                <article class="tile is-hoverable">
                    <div class="row-between">
                        <span class="badge badge-accent"><?= e(plan_source_label($p['source_type'])) ?></span>
                        <?php if (!(int) $p['is_active']): ?><span class="badge"><?= e(t('archived')) ?></span><?php endif; ?>
                    </div>
                    <h3 style="margin-top:.4rem"><a href="<?= e(url('plans/view.php', ['id' => $p['id']])) ?>" style="color:var(--text)"><?= e($p['name']) ?></a></h3>
                    <?php if ($p['description']): ?><p><?= e(mb_strimwidth($p['description'], 0, 120, '…')) ?></p><?php endif; ?>
                    <div style="margin-top:.5rem">
                        <div class="progress-label"><span><?= (int) $p['done_ex'] ?> / <?= (int) $p['total_ex'] ?> <?= e(t('exercises_done')) ?></span><span><?= $pct ?>%</span></div>
                        <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
                    </div>
                    <div class="tile-meta">
                        <span class="chip"><?= icon('calendar') ?><?= (int) $p['day_count'] ?> <?= e(t('days')) ?></span>
                        <span class="chip"><?= icon('check') ?><?= (int) $p['session_count'] ?> <?= e(t('sessions')) ?></span>
                    </div>
                    <div class="row" style="margin-top:.6rem">
                        <a class="btn btn-primary btn-sm" href="<?= e(url('plans/view.php', ['id' => $p['id']])) ?>"><?= icon('eye') ?><?= e(t('open')) ?></a>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('plans/edit.php', ['id' => $p['id']])) ?>"><?= icon('edit') ?><?= e(t('edit')) ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <aside class="card">
        <h2 class="section-title"><?= icon('plus') ?><?= e(t('create_plan')) ?></h2>
        <form method="post" action="<?= e(url('plans/actions.php')) ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_plan">
            <label class="field"><span><?= e(t('plan_name')) ?> <span class="req">*</span></span><input type="text" name="name" required maxlength="150" placeholder="<?= e(t('plan_name_placeholder')) ?>"></label>
            <label class="field"><span><?= e(t('description')) ?></span><textarea name="description" maxlength="2000" rows="3"></textarea></label>
            <label class="field"><span><?= e(t('training_days')) ?></span>
                <select name="days"><?php for ($i = 1; $i <= 7; $i++): ?><option value="<?= $i ?>" <?= $i === 3 ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
            <button class="btn btn-primary" type="submit"><?= icon('plus') ?><?= e(t('create_plan')) ?></button>
        </form>
    </aside>
</div>
<?php require MT_ROOT . '/includes/layout/footer.php'; ?>
