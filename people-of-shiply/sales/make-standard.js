// Rebuilds api/sales-standard.php (the first company standard, private) from the builder's structure: node sales/make-standard.js people-of-shiply
// Prices are not in the builder code: every value already in the private file is kept; only new fields come from the builder defaults.
const fs = require('fs'), root = process.argv[2], out = root + '/api/sales-standard.php';
const b = fs.readFileSync(root + '/assets/js/pages-builder.js', 'utf8');
const defs = b.slice(b.indexOf('function defaults()'), b.indexOf('/* ---------------- standard vs this deal'));
const cdef = b.slice(b.indexOf('function contractDefaults()'), b.indexOf('/* ---------- text helpers'));
const d = new Function(cdef + defs + '; return defaults();')();
const old = fs.existsSync(out) ? JSON.parse(fs.readFileSync(out, 'utf8').split("<<<'JSON'\n")[1].split('\nJSON;')[0]) : {};
const keep = (base, o) => Array.isArray(base) ? (Array.isArray(o) ? o : base) : (base && typeof base === 'object') ? Object.fromEntries(Object.keys(base).map(k => [k, o && k in o ? keep(base[k], o[k]) : base[k]])) : (o === undefined ? base : o);
const std = keep(d, old); std.client = { name: '', logo: '' }; std.mode = 'offer';
const head = "<?php\n// The built in company standard offer and price card (first version). Private: it lives in the API folder and opening\n// this address prints nothing. Read by salesStandard() in modules/deals.php; the CEO changes it in the builder.\n// Rebuild the structure with: node sales/make-standard.js people-of-shiply\nreturn <<<'JSON'\n";
fs.writeFileSync(out, head + JSON.stringify(std, null, 1) + "\nJSON;\n");
console.log(Object.keys(std).join(','));
