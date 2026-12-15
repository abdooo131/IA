// Rebuilds standard.json (the first company standard) from the builder defaults: node sales/make-standard.js sales
const fs = require('fs'), dir = process.argv[2];
const c = fs.readFileSync(dir + '/contract.js', 'utf8'), a = fs.readFileSync(dir + '/app.js', 'utf8');
const defs = a.slice(a.indexOf('function defaults()'), a.indexOf('/* ---------------- state'));
const cdef = c.slice(c.indexOf('function contractDefaults()'), c.indexOf('/* ---------- text helpers'));
const d = new Function(cdef + defs + '; return defaults();')();
d.client = { name: '', logo: '' }; d.mode = 'offer';
fs.writeFileSync(dir + '/standard.json', JSON.stringify(d, null, 1));
console.log(Object.keys(d).join(','));
