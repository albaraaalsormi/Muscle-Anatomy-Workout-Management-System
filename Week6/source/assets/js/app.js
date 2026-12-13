/**
 * MuscleTech – general page behaviour (no frameworks).
 *  - mobile sidebar open/close
 *  - confirmation dialogs before destructive actions (forms with data-confirm)
 *  - AJAX completion toggle in plans (falls back to a normal form POST)
 *  - dynamic exercise rows on the workout log form
 *  - pause/play for the two-frame exercise demonstration
 */
(function () {
    'use strict';

    // ---- Sidebar (mobile) -------------------------------------------------
    const body = document.body;
    document.querySelectorAll('[data-sidebar-open]').forEach((b) => b.addEventListener('click', () => body.classList.add('sidebar-open')));
    document.querySelectorAll('[data-sidebar-close]').forEach((b) => b.addEventListener('click', () => body.classList.remove('sidebar-open')));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') body.classList.remove('sidebar-open'); });

    // ---- Confirm before delete / reset -------------------------------------
    document.addEventListener('submit', (e) => {
        const form = e.target;
        const msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
        }
    }, true);

    // ---- Plan completion toggle (progressive enhancement) ------------------
    document.querySelectorAll('form.js-toggle').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = form.querySelector('button');
            btn.disabled = true;
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                btn.classList.toggle('is-done', data.done);
                btn.setAttribute('aria-pressed', String(data.done));
                form.closest('.ex-row')?.classList.toggle('is-done', data.done);
                const bar = document.getElementById('plan-progress-bar');
                if (bar) {
                    bar.style.width = data.percent + '%';
                    document.getElementById('plan-progress-pct').textContent = data.percent + '%';
                    const txt = document.getElementById('plan-progress-text');
                    txt.textContent = txt.textContent.replace(/^\d+\s*\/\s*\d+/, data.completed + ' / ' + data.total);
                }
            } catch (err) {
                form.submit(); // fall back to a normal request
            } finally {
                btn.disabled = false;
            }
        });
    });

    // ---- Workout log: add / remove rows -----------------------------------
    const addRow = document.getElementById('add-log-row');
    const tpl = document.getElementById('log-row-template');
    const rows = document.getElementById('log-rows');
    if (addRow && tpl && rows) {
        let i = parseInt(addRow.dataset.start || '0', 10) + 100;
        const add = () => {
            const html = tpl.innerHTML.replace(/__i__/g, String(i++));
            rows.insertAdjacentHTML('beforeend', html);
        };
        addRow.addEventListener('click', add);
        rows.addEventListener('click', (e) => {
            const b = e.target.closest('[data-remove-row]');
            if (b) b.closest('tr').remove();
        });
        if (!rows.children.length) add();
    }

    // ---- Demo animation pause/play -----------------------------------------
    document.querySelectorAll('[data-demo-toggle]').forEach((b) => {
        const labels = [b.textContent, document.documentElement.lang === 'ar' ? 'تشغيل' : 'Play'];
        b.addEventListener('click', () => {
            const demo = b.closest('.demo');
            const paused = demo.classList.toggle('is-paused');
            demo.querySelectorAll('img').forEach((img) => { img.style.animationPlayState = paused ? 'paused' : 'running'; });
            b.textContent = paused ? labels[1] : labels[0];
        });
    });
})();
