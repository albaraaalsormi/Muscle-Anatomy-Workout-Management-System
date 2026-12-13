/**
 * MuscleTech – interactive 3D muscular anatomy viewer (Three.js + GLB).
 *
 * How selection works:
 *  - The GLB model contains ~157 separately named meshes such as "Left deltoid anterior".
 *  - Each muscle (and anatomical part) in the database stores the base mesh names it
 *    covers in `mesh_names` (e.g. "deltoid anterior"). The viewer strips "Left/Right" from
 *    every mesh name and links meshes to muscles/parts by prefix match.
 *  - Clicking a mesh (raycasting) selects the real muscle in the model; the info panel is
 *    then filled from api/muscle.php. Deep muscles that are not separate meshes in this
 *    superficial model can still be selected from the list (info only).
 */
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

const cfg = JSON.parse(document.getElementById('anatomy-config').textContent);
const T = cfg.i18n;
const viewerEl = document.getElementById('viewer');
const canvas = document.getElementById('anatomy-canvas');
const statusEl = document.getElementById('viewer-status');
const statusText = document.getElementById('viewer-status-text');
const hoverLabel = document.getElementById('hover-label');
const infoEl = document.getElementById('muscle-info');

const GLOW = new THREE.Color('#2ED4C7');
const GLOW_STRONG = new THREE.Color('#82ECE4');
const bySlug = new Map(cfg.muscles.map((m) => [m.slug, m]));

const state = {
    selected: null,          // muscle slug
    selectedPart: null,      // part id
    highlighted: [],         // meshes currently highlighted
    meshesByMuscle: new Map(),
    meshesByPart: new Map(),
    selectable: [],
};

/** Small DOM helper that never uses innerHTML for data (prevents XSS). */
function el(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
        if (k === 'class') node.className = v;
        else if (k === 'text') node.textContent = v;
        else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
        else node.setAttribute(k, v);
    }
    children.flat().forEach((c) => { if (c != null) node.append(c instanceof Node ? c : document.createTextNode(c)); });
    return node;
}

function setStatus(text, isError = false) {
    if (!text) { statusEl.classList.add('is-hidden'); return; }
    statusEl.classList.remove('is-hidden');
    statusEl.classList.toggle('is-error', isError);
    statusText.textContent = text;
}

// ---------------------------------------------------------------------------
// Scene setup
// ---------------------------------------------------------------------------
const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
renderer.outputColorSpace = THREE.SRGBColorSpace;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.1;

const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(32, 1, 0.05, 50);
const DEFAULT_DISTANCE = 4.1;   // whole body visible below the toolbar and above the hint
camera.position.set(0, 0, DEFAULT_DISTANCE);

scene.add(new THREE.HemisphereLight(0xd9faf6, 0x062c30, 1.6));
const key = new THREE.DirectionalLight(0xffffff, 2.4); key.position.set(-2.5, 3.5, 4); scene.add(key);
const rim = new THREE.DirectionalLight(0x2ed4c7, 2.2); rim.position.set(2.8, 1.5, -3.5); scene.add(rim);
const fill = new THREE.DirectionalLight(0x82ece4, 0.7); fill.position.set(3, 0.5, 3); scene.add(fill);
const back = new THREE.DirectionalLight(0xffffff, 1.2); back.position.set(0, 2, -4); scene.add(back);

const controls = new OrbitControls(camera, renderer.domElement);
controls.enableDamping = true;
controls.dampingFactor = 0.08;
controls.enablePan = false;
controls.rotateSpeed = 0.6;
controls.minDistance = 1.2;
controls.maxDistance = 6;
controls.autoRotateSpeed = 2.2;

function resize() {
    const w = viewerEl.clientWidth, h = viewerEl.clientHeight;
    if (!w || !h) return;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h, false);
}
new ResizeObserver(resize).observe(viewerEl);
resize();

// ---------------------------------------------------------------------------
// Load the model and connect meshes to database muscles
// ---------------------------------------------------------------------------
function baseName(meshName) {
    return meshName.replace(/_/g, ' ').replace(/^(left|right)\s+/i, '').trim().toLowerCase();
}
const matches = (base, patterns) => patterns.some((p) => p && base.startsWith(p));

new GLTFLoader().load(cfg.model, (gltf) => {
    const body = gltf.scene;
    const box = new THREE.Box3().setFromObject(body);
    const center = box.getCenter(new THREE.Vector3());
    body.position.sub(center);              // centre the model at the origin
    scene.add(body);

    body.traverse((obj) => {
        if (!obj.isMesh) return;
        obj.userData.original = obj.material;
        const base = baseName(obj.name);
        obj.userData.base = base;
        const muscle = cfg.muscles.find((m) => matches(base, m.mesh));
        if (!muscle) return;
        obj.userData.muscle = muscle.slug;
        state.selectable.push(obj);
        if (!state.meshesByMuscle.has(muscle.slug)) state.meshesByMuscle.set(muscle.slug, []);
        state.meshesByMuscle.get(muscle.slug).push(obj);
        const part = muscle.parts.find((p) => matches(base, p.mesh));
        if (part) {
            obj.userData.part = part.id;
            if (!state.meshesByPart.has(part.id)) state.meshesByPart.set(part.id, []);
            state.meshesByPart.get(part.id).push(obj);
        }
    });

    setStatus('');
    // Debug/QA hook: lets testers confirm which DB muscles are linked to real meshes.
    window.muscleTechViewer = {
        mappedMuscles: () => Object.fromEntries([...state.meshesByMuscle].map(([k, v]) => [k, v.length])),
        mappedParts: () => Object.fromEntries([...state.meshesByPart].map(([k, v]) => [k, v.length])),
        selected: () => ({ muscle: state.selected, part: state.selectedPart, highlighted: state.highlighted.length }),
        meshCenter: (name) => {
            const m = body.getObjectByName(name);
            return m ? new THREE.Box3().setFromObject(m).getCenter(new THREE.Vector3()).toArray() : null;
        },
        select: (slug) => selectMuscle(slug),
        // Screen (client) coordinates of a mesh centre – used by automated click tests.
        screenPoint: (name) => {
            const m = body.getObjectByName(name);
            if (!m) return null;
            const p = new THREE.Box3().setFromObject(m).getCenter(new THREE.Vector3()).project(camera);
            const r = canvas.getBoundingClientRect();
            return { x: r.left + (p.x + 1) / 2 * r.width, y: r.top + (1 - p.y) / 2 * r.height };
        },
        resetView: () => document.getElementById('btn-reset').click(),
    };
    if (cfg.selected && bySlug.has(cfg.selected)) selectMuscle(cfg.selected);
}, (ev) => {
    if (ev.total) setStatus(`${T.loading} ${Math.round((ev.loaded / ev.total) * 100)}%`);
}, (err) => {
    console.error(err);
    setStatus(T.error, true);
});

// ---------------------------------------------------------------------------
// Highlighting (turquoise emissive glow on the real meshes)
// ---------------------------------------------------------------------------
function glowMaterial(mesh, strong) {
    const cacheKey = strong ? 'glowStrong' : 'glow';
    if (!mesh.userData[cacheKey]) {
        const make = (m) => {
            const c = m.clone();
            // Tint the muscle turquoise and make it glow (stronger for a selected part).
            if (c.color) c.color.lerp(strong ? GLOW_STRONG : GLOW, strong ? 0.85 : 0.7);
            if ('emissive' in c) {
                c.emissive = (strong ? GLOW_STRONG : GLOW).clone();
                c.emissiveIntensity = strong ? 0.75 : 0.45;
            }
            return c;
        };
        const orig = mesh.userData.original;
        mesh.userData[cacheKey] = Array.isArray(orig) ? orig.map(make) : make(orig);
    }
    return mesh.userData[cacheKey];
}

function clearHighlight() {
    state.highlighted.forEach((m) => { m.material = m.userData.original; });
    state.highlighted = [];
}

function applyHighlight() {
    clearHighlight();
    if (!state.selected) return;
    const meshes = state.meshesByMuscle.get(state.selected) || [];
    meshes.forEach((m) => {
        // The selected part glows brighter; the rest of the muscle glows normally.
        const strong = state.selectedPart !== null && m.userData.part === state.selectedPart;
        m.material = glowMaterial(m, strong);
        state.highlighted.push(m);
    });
}

// ---------------------------------------------------------------------------
// Selection + info panel
// ---------------------------------------------------------------------------
let fetchToken = 0;
async function selectMuscle(slug, partId = null) {
    const muscle = bySlug.get(slug);
    if (!muscle) return;
    state.selected = slug;
    state.selectedPart = partId;
    applyHighlight();

    document.querySelectorAll('.muscle-btn').forEach((b) => {
        const on = b.dataset.muscle === slug;
        b.classList.toggle('is-selected', on);
        b.setAttribute('aria-pressed', String(on));
        if (on) {
            // Scroll only the list box (never the whole page, which would hide the viewer on phones).
            const list = document.getElementById('muscle-list');
            const top = b.offsetTop - list.offsetTop;
            if (top < list.scrollTop || top > list.scrollTop + list.clientHeight - b.offsetHeight) {
                list.scrollTo({ top: top - list.clientHeight / 2, behavior: 'smooth' });
            }
        }
    });
    const params = new URLSearchParams(location.search);
    params.set('muscle', slug);
    history.replaceState(null, '', `${location.pathname}?${params}`);

    const token = ++fetchToken;
    infoEl.replaceChildren(el('div', { class: 'spinner' }));
    try {
        const res = await fetch(`${cfg.api}?slug=${encodeURIComponent(slug)}`, { credentials: 'same-origin' });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        if (token === fetchToken) renderInfo(data);
    } catch (e) {
        console.error(e);
        if (token === fetchToken) infoEl.replaceChildren(el('p', { class: 'muted', text: T.error }));
    }
}

function exerciseItem(ex) {
    const thumb = ex.image
        ? el('img', { src: ex.image, alt: '', loading: 'lazy', referrerpolicy: 'no-referrer' })
        : el('span', { class: 'ph', text: '•' });
    return el('li', {}, el('a', { class: 'ex-mini', href: `${cfg.exerciseUrl}?id=${ex.id}` }, thumb,
        el('span', {}, ex.name, el('small', { text: [ex.difficulty, ex.part].filter(Boolean).join(' · ') }))));
}

function renderInfo(d) {
    const block = (title, ...content) => el('div', { class: 'info-block' }, el('h3', { text: title }), ...content);
    const nodes = [
        el('p', { class: 'eyebrow', text: d.group }),
        el('h2', { text: d.name }),
        d.latin ? el('p', { class: 'faint small', text: d.latin }) : null,
    ];
    if (!d.hasMesh) nodes.push(el('div', { class: 'alert alert-info', style: 'margin-top:.75rem' }, el('span', { text: T.deep })));
    nodes.push(block(T.description, el('p', { text: d.description || '—' })));
    nodes.push(block(T.function, el('p', { text: d.function || '—' })));
    nodes.push(block(T.location, el('p', { text: d.location || '—' })));

    if (d.parts.length) {
        const list = el('ul', { class: 'part-list' });
        const allBtn = el('button', { type: 'button', class: 'muscle-btn' + (state.selectedPart ? '' : ' is-selected'), text: T.allParts,
            onclick: () => { state.selectedPart = null; applyHighlight(); renderInfo(d); } });
        list.append(el('li', {}, allBtn));
        d.parts.forEach((p) => {
            const btn = el('button', { type: 'button', class: 'muscle-btn' + (state.selectedPart === p.id ? ' is-selected' : ''), title: p.description || '' },
                el('span', { text: p.name }), el('span', { class: 'mesh-dot' + (p.hasMesh ? '' : ' is-deep') }));
            btn.addEventListener('click', () => { state.selectedPart = p.id; applyHighlight(); renderInfo(d); });
            list.append(el('li', {}, btn));
        });
        const sel = d.parts.find((p) => p.id === state.selectedPart);
        nodes.push(block(T.parts, el('p', { class: 'faint small', text: T.clickHint }), list,
            sel ? el('p', { class: 'small', style: 'margin-top:.5rem', text: `${T.selectedPart}: ${sel.description || sel.name}` }) : null));
    }

    if (d.related.length) {
        nodes.push(block(T.related, el('div', { class: 'row' }, d.related.map((r) =>
            el('button', { type: 'button', class: 'chip chip-link', text: r.name, onclick: () => selectMuscle(r.slug) })))));
    }

    const exList = el('ul', { class: 'ex-mini-list' });
    const exs = state.selectedPart ? d.exercises.filter((x) => !x.partId || x.partId === state.selectedPart) : d.exercises;
    (exs.length ? exs : []).forEach((x) => exList.append(exerciseItem(x)));
    nodes.push(block(T.exercises, exs.length ? exList : el('p', { text: T.noExercises })));
    if (d.secondaryExercises.length) {
        const sec = el('ul', { class: 'ex-mini-list' });
        d.secondaryExercises.slice(0, 6).forEach((x) => sec.append(exerciseItem(x)));
        nodes.push(block(T.secondaryEx, sec));
    }
    nodes.push(el('div', { class: 'info-block' }, el('a', { class: 'btn btn-secondary btn-sm', href: `${cfg.muscleUrl}?slug=${encodeURIComponent(d.slug)}`, text: T.fullDetails })));
    infoEl.replaceChildren(...nodes.filter(Boolean));
}

// ---------------------------------------------------------------------------
// Pointer interaction: click to select, hover label
// ---------------------------------------------------------------------------
const raycaster = new THREE.Raycaster();
const pointer = new THREE.Vector2();
let downAt = null;

function pick(clientX, clientY) {
    const r = canvas.getBoundingClientRect();
    pointer.set(((clientX - r.left) / r.width) * 2 - 1, -((clientY - r.top) / r.height) * 2 + 1);
    raycaster.setFromCamera(pointer, camera);
    return raycaster.intersectObjects(state.selectable, false)[0]?.object || null;
}

canvas.addEventListener('pointerdown', (e) => { downAt = { x: e.clientX, y: e.clientY }; });
canvas.addEventListener('pointerup', (e) => {
    if (!downAt) return;
    const moved = Math.hypot(e.clientX - downAt.x, e.clientY - downAt.y);
    downAt = null;
    if (moved > 6) return;              // it was a drag (rotation), not a click
    const mesh = pick(e.clientX, e.clientY);
    if (mesh) selectMuscle(mesh.userData.muscle, mesh.userData.part || null);
});

let hoverTimer = 0;
canvas.addEventListener('pointermove', (e) => {
    if (e.pointerType === 'touch' || e.buttons) { hoverLabel.classList.remove('is-visible'); return; }
    const now = performance.now();
    if (now - hoverTimer < 60) return;
    hoverTimer = now;
    const mesh = pick(e.clientX, e.clientY);
    if (!mesh) { hoverLabel.classList.remove('is-visible'); canvas.style.cursor = 'grab'; return; }
    const m = bySlug.get(mesh.userData.muscle);
    const part = m.parts.find((p) => p.id === mesh.userData.part);
    hoverLabel.textContent = part ? `${m.name} – ${part.name}` : m.name;
    const r = viewerEl.getBoundingClientRect();
    hoverLabel.style.left = `${e.clientX - r.left}px`;
    hoverLabel.style.top = `${e.clientY - r.top}px`;
    hoverLabel.classList.add('is-visible');
    canvas.style.cursor = 'pointer';
});
canvas.addEventListener('pointerleave', () => hoverLabel.classList.remove('is-visible'));

// ---------------------------------------------------------------------------
// Toolbar: front / back / 360° / zoom / reset
// ---------------------------------------------------------------------------
function setView(view) {
    const dist = camera.position.distanceTo(controls.target);
    camera.position.set(0, 0, view === 'back' ? -dist : dist);
    controls.target.set(0, 0, 0);
    controls.update();
    document.querySelectorAll('.view-btn').forEach((b) => {
        const on = b.dataset.view === view;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-pressed', String(on));
    });
}
function zoom(factor) {
    const offset = camera.position.clone().sub(controls.target);
    offset.setLength(THREE.MathUtils.clamp(offset.length() * factor, controls.minDistance, controls.maxDistance));
    camera.position.copy(controls.target).add(offset);
    controls.update();
}
document.querySelectorAll('.view-btn').forEach((b) => b.addEventListener('click', () => setView(b.dataset.view)));
document.getElementById('btn-zoom-in').addEventListener('click', () => zoom(0.8));
document.getElementById('btn-zoom-out').addEventListener('click', () => zoom(1.25));
const rotateBtn = document.getElementById('btn-rotate');
rotateBtn.addEventListener('click', () => {
    controls.autoRotate = !controls.autoRotate;
    rotateBtn.classList.toggle('is-active', controls.autoRotate);
    rotateBtn.setAttribute('aria-pressed', String(controls.autoRotate));
});
document.getElementById('btn-reset').addEventListener('click', () => {
    controls.autoRotate = false;
    rotateBtn.classList.remove('is-active');
    camera.position.set(0, 0, DEFAULT_DISTANCE);
    controls.target.set(0, 0, 0);
    controls.update();
    setView('front');
});

// ---------------------------------------------------------------------------
// Muscle list + search
// ---------------------------------------------------------------------------
document.querySelectorAll('.muscle-btn[data-muscle]').forEach((b) => b.addEventListener('click', () => selectMuscle(b.dataset.muscle)));
document.getElementById('muscle-search').addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('.muscle-group-block').forEach((block) => {
        let any = false;
        block.querySelectorAll('.muscle-btn').forEach((b) => {
            const show = !q || b.textContent.toLowerCase().includes(q) || b.dataset.muscle.includes(q);
            b.hidden = !show;
            any = any || show;
        });
        block.hidden = !any;
    });
});

renderer.setAnimationLoop(() => {
    controls.update();
    renderer.render(scene, camera);
});
