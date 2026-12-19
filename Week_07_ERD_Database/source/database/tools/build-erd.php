<?php
/**
 * Generates the ERD directly from database/schema.sql so the diagram always matches the real schema.
 * Outputs:
 *   docs/erd/erd.html      – visual ERD (tables, PK/FK, relationship lines with 1 / N cardinality)
 *   docs/erd/erd.mmd.md    – Mermaid erDiagram (renders on GitHub / mermaid.live)
 * Usage: php database/tools/build-erd.php
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
$root = dirname(__DIR__, 2);
$sql = file_get_contents($root . '/database/schema.sql');
preg_match_all('/CREATE TABLE (\w+) \((.*?)\n\) ENGINE/s', $sql, $m, PREG_SET_ORDER);

$tables = [];
$fks = [];
foreach ($m as [$all, $name, $body]) {
    $body = preg_replace('/[ \t]*--[^\n]*/', '', $body);           // drop SQL comments
    $body = preg_replace('/\n\s+ON (UPDATE|DELETE)/', ' ON $1', $body); // join wrapped ON clauses
    $cols = [];
    $pk = [];
    if (preg_match('/PRIMARY KEY \(([^)]+)\)/', $body, $p)) {
        $pk = array_map('trim', explode(',', $p[1]));
    }
    $unique = [];
    preg_match_all('/UNIQUE KEY \w+ \(([^)]+)\)/', $body, $u);
    foreach ($u[1] as $list) {
        if (!str_contains($list, ',')) {
            $unique[] = trim($list);
        }
    }
    foreach (explode("\n", $body) as $line) {
        $line = trim($line);
        if (preg_match('/^(\w+)\s+([A-Z]+(?:\([^)]*\))?(?:\s+UNSIGNED)?)/', $line, $c) && !in_array($c[1], ['PRIMARY', 'UNIQUE', 'KEY', 'CONSTRAINT'], true)) {
            $type = strtolower(preg_replace('/\s+UNSIGNED/', '', $c[2]));
            if (str_starts_with($type, 'enum')) {
                $type = 'enum';
            }
            $cols[$c[1]] = ['name' => $c[1], 'type' => $type, 'pk' => in_array($c[1], $pk, true), 'fk' => false, 'uq' => in_array($c[1], $unique, true), 'null' => !str_contains($line, 'NOT NULL')];
        }
        if (preg_match('/FOREIGN KEY\s*\((\w+)\)\s+REFERENCES\s+(\w+)\((\w+)\)(.*)$/', $line, $f)) {
            $fks[] = ['from' => $name, 'col' => $f[1], 'to' => $f[2], 'tocol' => $f[3], 'rule' => trim(preg_replace('/^.*ON DELETE (\w+(?: \w+)?).*$/', '$1', $f[4]), ' ,')];
        }
    }
    $tables[$name] = ['name' => $name, 'cols' => array_values($cols)];
}
foreach ($fks as $f) {
    foreach ($tables[$f['from']]['cols'] as &$c) {
        if ($c['name'] === $f['col']) {
            $c['fk'] = true;
        }
    }
    unset($c);
}

// Layout: columns of tables (left -> right)
$layout = [
    ['users', 'login_attempts', 'workout_sessions', 'completed_exercises'],
    ['workout_plans', 'workout_plan_days', 'workout_plan_exercises'],
    ['exercise_categories', 'equipment', 'exercises', 'exercise_secondary_muscles'],
    ['muscle_groups', 'muscles', 'muscle_parts', 'muscle_relations'],
    ['workout_programs', 'workout_program_days', 'workout_program_exercises'],
    ['rehabilitation_programs', 'rehabilitation_exercises', 'mobility_routines', 'mobility_routine_exercises'],
];
$groups = [
    'Users & security' => ['users', 'login_attempts'], 'Progress tracking' => ['workout_sessions', 'completed_exercises'],
    'Personal plans' => ['workout_plans', 'workout_plan_days', 'workout_plan_exercises'],
    'Exercise library' => ['exercise_categories', 'equipment', 'exercises', 'exercise_secondary_muscles'],
    'Anatomy' => ['muscle_groups', 'muscles', 'muscle_parts', 'muscle_relations'],
    'Workout programs' => ['workout_programs', 'workout_program_days', 'workout_program_exercises'],
    'Rehabilitation & mobility' => ['rehabilitation_programs', 'rehabilitation_exercises', 'mobility_routines', 'mobility_routine_exercises'],
];
$color = [];
$palette = ['#2ED4C7', '#82ECE4', '#0FA3A8', '#5ef0b6', '#7fd1ff', '#ffd27a', '#ff9c9c'];
$i = 0;
foreach ($groups as $g => $list) {
    foreach ($list as $t) {
        $color[$t] = [$palette[$i % count($palette)], $g];
    }
    $i++;
}
foreach ($layout as $col) {
    foreach ($col as $t) {
        if (!isset($tables[$t])) {
            fwrite(STDERR, "Layout table $t not in schema\n");
            exit(1);
        }
    }
}
if (count(array_merge(...$layout)) !== count($tables)) {
    fwrite(STDERR, "Layout does not include every table\n");
    exit(1);
}

$data = json_encode(['tables' => $tables, 'fks' => $fks, 'layout' => $layout, 'color' => $color], JSON_UNESCAPED_SLASHES);
$legend = '';
$i = 0;
foreach ($groups as $g => $_) {
    $legend .= '<span><i style="background:' . $palette[$i++ % count($palette)] . '"></i>' . htmlspecialchars($g) . '</span>';
}
$html = <<<HTML
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>MuscleTech – Entity Relationship Diagram</title>
<style>
 body{margin:0;background:#041f22;color:#D9FAF6;font:13px/1.35 'Segoe UI',system-ui,sans-serif}
 header{padding:28px 40px 10px} h1{margin:0 0 6px;font-size:28px} p{margin:0;color:#9fcfca}
 .legend{display:flex;gap:18px;flex-wrap:wrap;margin-top:12px;font-size:12px;color:#cfeeea}.legend i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:6px;vertical-align:-1px}
 #canvas{position:relative;margin:20px 40px 40px}
 svg{position:absolute;inset:0;overflow:visible;pointer-events:none}
 .t{position:absolute;width:300px;background:#08393d;border:1px solid rgba(130,236,228,.3);border-radius:10px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,.35)}
 .t h3{margin:0;padding:8px 10px;font-size:14px;color:#062C30;display:flex;justify-content:space-between;flex-wrap:wrap;gap:0 8px}
 .t h3 small{font-weight:500;opacity:.75}
 .r{display:flex;gap:6px;padding:3px 10px;border-top:1px solid rgba(130,236,228,.07);align-items:center}
 .r b{width:26px;font-size:10px;color:#2ED4C7}.r span{flex:1}.r em{font-style:normal;color:#7fb5b0;font-size:11px}
 .r.pk span{font-weight:700}.r.fk span{color:#82ECE4}
 .card{font:700 12px 'Segoe UI';fill:#ffd27a}
 .key{position:absolute;right:40px;top:30px;font-size:12px;color:#9fcfca;text-align:right}
</style></head><body>
<header><h1>MuscleTech – Entity Relationship Diagram</h1>
<p>22 tables · InnoDB · utf8mb4. PK = primary key, FK = foreign key, UQ = unique. Lines connect each foreign key to the referenced primary key; <b style="color:#ffd27a">1</b> = one side, <b style="color:#ffd27a">N</b> = many side.</p>
<div class="legend">$legend</div></header>
<div id="canvas"><svg id="lines"></svg></div>
<script>
const D = $data;
const canvas = document.getElementById('canvas'), svg = document.getElementById('lines');
const COLW = 300, GAPX = 90, GAPY = 34, pos = {};
D.layout.forEach((col, ci) => {
  let y = 0;
  col.forEach(name => {
    const t = D.tables[name], el = document.createElement('div');
    el.className = 't'; el.style.left = (ci * (COLW + GAPX)) + 'px'; el.style.top = y + 'px';
    const [c, g] = D.color[name];
    el.innerHTML = '<h3 style="background:' + c + '">' + name + '<small>' + g + '</small></h3>' + t.cols.map(col =>
      '<div class="r' + (col.pk ? ' pk' : '') + (col.fk ? ' fk' : '') + '" data-col="' + col.name + '"><b>' + [col.pk ? 'PK' : '', col.fk ? 'FK' : '', col.uq ? 'UQ' : ''].filter(Boolean).join(' ') +
      '</b><span>' + col.name + '</span><em>' + col.type + (col.null ? ' ?' : '') + '</em></div>').join('');
    canvas.appendChild(el); pos[name] = el; y += el.offsetHeight + GAPY;
  });
});
let W = 0, H = 0;
Object.values(pos).forEach(el => { W = Math.max(W, el.offsetLeft + el.offsetWidth); H = Math.max(H, el.offsetTop + el.offsetHeight); });
canvas.style.width = W + 'px'; canvas.style.height = H + 'px'; svg.setAttribute('width', W); svg.setAttribute('height', H);
const rowY = (t, c) => { const r = pos[t].querySelector('[data-col="' + c + '"]'); return pos[t].offsetTop + r.offsetTop + r.offsetHeight / 2; };
D.fks.forEach((f, i) => {
  const a = pos[f.from], b = pos[f.to];
  const ay = rowY(f.from, f.col), by = rowY(f.to, f.tocol);
  let ax, bx, dir;
  if (a === b) return;
  if (a.offsetLeft > b.offsetLeft) { ax = a.offsetLeft; bx = b.offsetLeft + COLW; dir = -1; }
  else if (a.offsetLeft < b.offsetLeft) { ax = a.offsetLeft + COLW; bx = b.offsetLeft; dir = 1; }
  else { ax = a.offsetLeft + COLW; bx = b.offsetLeft + COLW; dir = 0; }
  const off = 40 + (i % 5) * 9;
  const d = dir === 0 ? 'M' + ax + ' ' + ay + ' C' + (ax + off) + ' ' + ay + ',' + (bx + off) + ' ' + by + ',' + bx + ' ' + by
                      : 'M' + ax + ' ' + ay + ' C' + (ax + dir * off) + ' ' + ay + ',' + (bx - dir * off) + ' ' + by + ',' + bx + ' ' + by;
  const p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
  p.setAttribute('d', d); p.setAttribute('fill', 'none'); p.setAttribute('stroke', D.color[f.to][0]); p.setAttribute('stroke-width', '1.6'); p.setAttribute('opacity', '.75');
  svg.appendChild(p);
  const lbl = (x, y, t) => { const e = document.createElementNS('http://www.w3.org/2000/svg', 'text'); e.setAttribute('x', x); e.setAttribute('y', y - 4); e.setAttribute('class', 'card'); e.textContent = t; svg.appendChild(e); };
  const s = dir === 0 ? 1 : dir;
  lbl(ax + (s > 0 ? 6 : -16), ay, 'N'); lbl(bx + (dir === 0 ? 6 : (s > 0 ? -14 : 6)), by, '1');
  [[ax, ay], [bx, by]].forEach(([x, y]) => { const c = document.createElementNS('http://www.w3.org/2000/svg', 'circle'); c.setAttribute('cx', x); c.setAttribute('cy', y); c.setAttribute('r', 3); c.setAttribute('fill', D.color[f.to][0]); svg.appendChild(c); });
});
</script></body></html>
HTML;

@mkdir($root . '/docs/erd', 0777, true);
file_put_contents($root . '/docs/erd/erd.html', $html);

// Mermaid version
$mmd = "# MuscleTech ERD (Mermaid)\n\nGenerated from `database/schema.sql` by `database/tools/build-erd.php`. Paste the block into https://mermaid.live or view it on GitHub.\n\n```mermaid\nerDiagram\n";
foreach ($fks as $f) {
    $nullable = false;
    foreach ($tables[$f['from']]['cols'] as $c) {
        if ($c['name'] === $f['col']) {
            $nullable = $c['null'];
        }
    }
    $mmd .= sprintf("    %s %s--o{ %s : \"%s\"\n", $f['to'], $nullable ? '|o' : '||', $f['from'], $f['col']);
}
foreach ($tables as $t) {
    $mmd .= "    {$t['name']} {\n";
    foreach ($t['cols'] as $c) {
        $type = preg_replace('/[^a-z0-9]/', '', explode('(', $c['type'])[0]);
        $keys = implode(',', array_filter([$c['pk'] ? 'PK' : '', $c['fk'] ? 'FK' : '', $c['uq'] ? 'UK' : '']));
        $mmd .= "        $type {$c['name']}" . ($keys ? " $keys" : '') . "\n";
    }
    $mmd .= "    }\n";
}
$mmd .= "```\n";
file_put_contents($root . '/docs/erd/erd.mmd.md', $mmd);

// Relationship table (markdown) for documentation
$rel = "| Child table (FK) | Column | Parent table (PK) | Cardinality | On delete |\n|---|---|---|---|---|\n";
foreach ($fks as $f) {
    $rel .= "| {$f['from']} | {$f['col']} | {$f['to']}.{$f['tocol']} | {$f['to']} 1 — N {$f['from']} | " . ($f['rule'] ?: 'RESTRICT') . " |\n";
}
file_put_contents($root . '/docs/erd/relationships.md', "# Table relationships\n\nGenerated from `database/schema.sql`. Every relationship is one-to-many (1:N); many-to-many relationships are implemented through link tables (`exercise_secondary_muscles`, `muscle_relations`).\n\n" . $rel);
echo count($tables) . " tables, " . count($fks) . " foreign keys written to docs/erd/\n";
