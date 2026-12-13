<?php $layout = $layout ?? 'app'; ?>
<?php if ($layout === 'auth'): ?>
    </main>
    <footer class="auth-footer"><?= e(t('footer_note')) ?></footer>
</div>
<?php else: ?>
        </main>
        <footer class="app-footer">
            <span>© <?= date('Y') ?> MuscleTech · <?= e(t('footer_note')) ?></span>
        </footer>
    </div>
</div>
<?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?= $extra_footer ?? '' ?>
</body>
</html>
