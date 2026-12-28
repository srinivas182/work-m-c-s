#!/usr/bin/env node
// Data budgets (Sprint 24.4, decision G): what the back office downloads, compressed, kept small for 3G and prepaid data.
//   first load  = the app + the code nearly every page shares + the heaviest ordinary page  ≤ 225 KB today
//                 (the target is 170 KB: React, Inertia and the dialog/menu library are most of it; see sprint-24.md)
//   each page   = the code only that page needs, once the shared code is cached            ≤ 60 KB
// A few heavy tools load only when someone opens them (the page editor, branding, the design showcase, the full-site
// template previews) and have their own, larger budgets. Run after `vite build`; exits 1 when anything is over.
// The two template previews joined them in Sprint 41: each renders a whole business website with every block type (like the
// editor) and opens only from the template gallery, so neither belongs in the back office's first load.
import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';

const FIRST_LOAD_KB = 225; // a ceiling that only comes down (target 170)
const PAGE_KB = 60;
const HEAVY = {
    'Website/resources/js/pages/Editor.tsx': 218, // 143: the instant estimate block
    'Website/resources/js/pages/Branding.tsx': 80,
    'Platform/resources/js/pages/DesignSystem.tsx': 80,
    'Website/resources/js/pages/Preview.tsx': 59, // 143: the instant estimate block
    'Website/resources/js/pages/TemplatePreview.tsx': 59,
    // Sprint 80: Easy edit draws the whole website with every section type, like Preview, plus its forms.
    'Website/resources/js/pages/EasyEdit.tsx': 70, // 137: Pick a hook and the headline test card
};
// Sprint 135–136: +2 KB (previews and Easy edit) for nine more hero layouts (session, trust, showreel, counsel, plans, express,
// finder, launch, paths) and the page backgrounds — previews only, never the back office's first load.
// Sprint 133: +6 KB (the editor too) for the industry redesign (21 designs: new hero layouts, room showcase, photo mosaic) that every preview
// renders — previews and the editor only, never the back office's first load.
// 122.7: +1 KB for the cart count, the product page islands' hooks and the booking form's thank-you wording.
// Sprint 110: +1 KB for "Ask about this product" in the chat and the quote form's optional details.
// Sprint 46–47: +4 KB for six more hero layouts, the menu card and board, and room suites.
// Sprint 44–45: +10 KB / +4 KB for the Signature design library (14 hero layouts, product shelves, the class programme) that every preview renders.

const manifest = JSON.parse(readFileSync('public/build/manifest.json', 'utf8'));
const size = new Map();
const kb = (file) => {
    if (!size.has(file))
        size.set(file, gzipSync(readFileSync(`public/build/${file}`)).length / 1024);
    return size.get(file);
};
const closure = (key, into = new Set()) => {
    if (into.has(key)) return into;
    into.add(key);
    for (const i of manifest[key].imports ?? []) closure(i, into);
    return into;
};
const entry = closure('resources/js/app.tsx');
// The block board is a design tool that production never serves (404 there), so no owner ever downloads it.
const NOT_SERVED = ['Website/resources/js/pages/BlockBoard.tsx'];
const pages = Object.keys(manifest).filter(
    (k) =>
        /\/pages\/.*\.tsx$/.test(k) &&
        !/\.test\./.test(k) &&
        !NOT_SERVED.some((p) => k.endsWith(p)),
);
const uses = new Map();
const own = new Map(pages.map((p) => [p, [...closure(p)].filter((k) => !entry.has(k))]));
for (const list of own.values()) for (const k of list) uses.set(k, (uses.get(k) ?? 0) + 1);
const shared = new Set(
    [...uses].filter(([, n]) => n >= Math.max(10, pages.length * 0.25)).map(([k]) => k),
); // what nearly every page needs
const sum = (keys) => keys.reduce((t, k) => t + kb(manifest[k].file), 0);

const base = sum([...entry]) + sum([...shared]);
const problems = [];
let heaviest = 0;
for (const [page, list] of own) {
    const mine = sum(list.filter((k) => !shared.has(k)));
    const heavy = Object.entries(HEAVY).find(([p]) => page.endsWith(p));
    const limit = heavy ? heavy[1] : PAGE_KB;
    if (!heavy) heaviest = Math.max(heaviest, mine);
    if (mine > limit) problems.push(`${page}: ${mine.toFixed(1)} KB (budget ${limit} KB)`);
}
const first = base + heaviest;
console.log(
    `first load ${first.toFixed(1)} KB (budget ${FIRST_LOAD_KB}); shared ${base.toFixed(1)} KB; heaviest ordinary page ${heaviest.toFixed(1)} KB (budget ${PAGE_KB})`,
);
if (first > FIRST_LOAD_KB)
    problems.unshift(`first load: ${first.toFixed(1)} KB (budget ${FIRST_LOAD_KB} KB)`);
if (problems.length) {
    console.error('Over the data budget:\n  ' + problems.join('\n  '));
    process.exit(1);
}
