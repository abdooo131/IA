#!/usr/bin/env node
// Shiply order load tester.
// Sends random orders from several API keys at the same time, with nothing typed by hand.
// Needs Node 18 or newer (uses the built in fetch). No npm install needed.
//
//   node send-orders.js                 3 rounds, every key sends 1 order per round
//   node send-orders.js --rounds 10     10 rounds
//   node send-orders.js --forever       keep going until you press Ctrl+C
//   node send-orders.js --every 2       wait 2 seconds between rounds (default 5)
//   node send-orders.js --per-key 3     each key sends 3 orders per round
//   node send-orders.js --waybill      also download each order's waybill PDF and check it
//   node send-orders.js --total 10     stop after exactly 10 orders, spread across the keys
//   node send-orders.js --keep          do NOT cancel the orders after creating them
//   node send-orders.js --types deliver,exchange,cash_collection
//
// Keys are read from keys.txt next to this file (one key per line), or from the
// SHIPLY_KEYS environment variable (keys separated by commas).

'use strict';
const fs = require('fs');
const path = require('path');

const BASE = (process.env.SHIPLY_BASE_URL || 'https://shipply.site/api/v1').replace(/\/$/, '');

// ---------- options ----------
const argv = process.argv.slice(2);
const flag = (name) => argv.includes('--' + name);
const opt = (name, def) => {
  const i = argv.indexOf('--' + name);
  return i >= 0 && argv[i + 1] !== undefined ? argv[i + 1] : def;
};
const ROUNDS = flag('forever') ? Infinity : Math.max(1, parseInt(opt('rounds', '3'), 10));
const EVERY_SEC = Math.max(0, parseFloat(opt('every', '5')));
const PER_KEY = Math.max(1, parseInt(opt('per-key', '1'), 10));
const KEEP = flag('keep');
const WAYBILL = flag('waybill');
const TOTAL = flag('total') ? Math.max(1, parseInt(opt('total', '1'), 10)) : Infinity;
const TYPES = opt('types', 'deliver,deliver,deliver,exchange,cash_collection').split(',').map((s) => s.trim()).filter(Boolean);

// ---------- keys ----------
function loadKeys() {
  let raw = process.env.SHIPLY_KEYS || '';
  const file = path.join(__dirname, 'keys.txt');
  if (!raw && fs.existsSync(file)) raw = fs.readFileSync(file, 'utf8');
  return raw
    .split(/[\s,]+/)
    .map((k) => k.trim())
    .filter((k) => /^ec_(live|test)_[A-Za-z0-9]+$/.test(k));
}

// ---------- random order data ----------
const pick = (a) => a[Math.floor(Math.random() * a.length)];
const rint = (min, max) => min + Math.floor(Math.random() * (max - min + 1));

const FIRST = ['Mona', 'Ahmed', 'Sara', 'Omar', 'Hoda', 'Mahmoud', 'Nour', 'Youssef', 'Mariam', 'Karim', 'Salma', 'Mostafa', 'Farida', 'Ali', 'Laila', 'Hassan'];
const LAST = ['Ali', 'Samir', 'Hany', 'Fathy', 'Kamal', 'Adel', 'Mansour', 'Fouad', 'Tarek', 'Saeed', 'Ibrahim', 'Nabil'];
const PLACES = [
  { governorate: 'القاهرة', city: 'مدينة نصر', streets: ['مكرم عبيد', 'عباس العقاد', 'الطيران', 'مصطفى النحاس'] },
  { governorate: 'القاهرة', city: 'المعادي', streets: ['9', '77', '213'] },
  { governorate: 'القاهرة', city: 'مصر الجديدة', streets: ['الميرغني', 'الحجاز', 'النزهة'] },
  { governorate: 'الجيزة', city: 'الدقي', streets: ['التحرير', 'مصدق', 'نوال'] },
  { governorate: 'الجيزة', city: 'المهندسين', streets: ['جامعة الدول العربية', 'شهاب', 'لبنان'] },
  { governorate: 'الإسكندرية', city: 'سموحة', streets: ['فوزي معاذ', 'النصر', 'ألبرت الأول'] },
];
const ITEMS = ['2 cotton shirts', 'Dress size M', 'Running shoes', 'Bag', 'Perfume set', 'Kids pyjamas', 'Hoodie', 'Bed sheets'];

function phone() {
  return '01' + pick(['0', '1', '2', '5']) + String(rint(0, 99999999)).padStart(8, '0');
}

function makeOrder(externalId) {
  const place = pick(PLACES);
  const type = pick(TYPES);
  const order = {
    external_id: externalId,
    reference: externalId,
    type,
    customer: { name: `${pick(FIRST)} ${pick(LAST)}`, phone: phone() },
    address: {
      line: `${rint(1, 120)} ش ${pick(place.streets)}، الدور ${rint(1, 12)}، شقة ${rint(1, 30)}`,
      governorate: place.governorate,
      city: place.city,
      notes: 'AUTOMATED TEST ORDER',
    },
    order_notes: 'Automated API test order. Safe to cancel.',
  };
  if (Math.random() < 0.3) order.customer.secondary_phone = phone();

  if (type === 'deliver' || type === 'exchange') {
    order.package = { size: pick(['small_medium', 'small_medium', 'large']), pieces: rint(1, 3), description: pick(ITEMS) };
  }
  if (type === 'deliver') {
    order.cod_amount = rint(5, 300) * 10;
    order.allow_open_package = Math.random() < 0.5;
  }
  if (type === 'exchange') {
    order.return_package = { size: 'small_medium', description: pick(ITEMS) };
    order.cash = { direction: 'collect', amount: rint(0, 30) * 10 };
  }
  if (type === 'cash_collection') {
    order.cash = { direction: 'collect', amount: rint(10, 300) * 10 };
  }
  if (type === 'return') {
    order.return_package = { size: 'small_medium', description: pick(ITEMS) };
  }
  return order;
}

// ---------- HTTP ----------
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function call(key, method, url, body, attempt = 1) {
  const t0 = Date.now();
  let res, json = null, text = '';
  try {
    res = await fetch(BASE + url, {
      method,
      headers: {
        Authorization: `Bearer ${key}`,
        Accept: 'application/json',
        ...(body ? { 'Content-Type': 'application/json' } : {}),
      },
      body: body ? JSON.stringify(body) : undefined,
      signal: AbortSignal.timeout(30000),
    });
    text = await res.text();
    try { json = JSON.parse(text); } catch { /* not JSON */ }
  } catch (err) {
    // network error or timeout: creating is idempotent on external_id, so retrying is safe
    if (attempt < 3) { await sleep(1000 * attempt); return call(key, method, url, body, attempt + 1); }
    return { status: 0, ms: Date.now() - t0, error: { code: 'network', message: err.message } };
  }
  const ms = Date.now() - t0;
  if (res.status === 429 && attempt < 5) {
    const wait = parseInt(res.headers.get('retry-after') || '5', 10);
    log('   ', `rate limited, waiting ${wait}s`);
    await sleep(wait * 1000);
    return call(key, method, url, body, attempt + 1);
  }
  if (res.status >= 500 && attempt < 3) { await sleep(1000 * attempt); return call(key, method, url, body, attempt + 1); }
  return {
    status: res.status,
    ms,
    replayed: res.headers.get('idempotent-replayed') === 'true',
    remaining: res.headers.get('x-ratelimit-remaining'),
    data: json && json.data,
    error: (json && json.error) || (res.ok ? null : { code: 'http_' + res.status, message: text.slice(0, 200) }),
  };
}

// ---------- output ----------
const C = process.stdout.isTTY ? { g: '\x1b[32m', r: '\x1b[31m', y: '\x1b[33m', d: '\x1b[2m', b: '\x1b[1m', x: '\x1b[0m' } : { g: '', r: '', y: '', d: '', b: '', x: '' };
const time = () => new Date().toTimeString().slice(0, 8);
function log(tag, msg) { console.log(`${C.d}${time()}${C.x} ${tag} ${msg}`); }
const mask = (k) => k.slice(0, 8) + '…' + k.slice(-4);

// ---------- main ----------
async function main() {
  const keys = loadKeys();
  if (!keys.length) {
    console.error('No API keys found. Put them in keys.txt (one per line) next to this script, or set SHIPLY_KEYS.');
    process.exit(1);
  }

  const runId = new Date().toISOString().replace(/\D/g, '').slice(2, 14);
  console.log(`${C.b}Shiply order tester${C.x}  run ${runId}  ${BASE}`);
  console.log(`${keys.length} key(s), ${ROUNDS === Infinity ? 'no end (Ctrl+C to stop)' : ROUNDS + ' round(s)'}, ${PER_KEY} order(s) per key per round, ${EVERY_SEC}s between rounds`);
  console.log(KEEP ? `${C.y}--keep is on: orders stay in the system after the test.${C.x}` : 'Every order is cancelled right after it is created and checked (use --keep to leave them).');
  console.log('');

  // 1. check every key with GET /me (stop using a bad key at once: 10 failed calls a minute locks the IP)
  const clients = [];
  await Promise.all(keys.map(async (key, i) => {
    const r = await call(key, 'GET', '/me');
    const name = (r.data?.api_key?.name || `Key ${i + 1}`).replace(/\s+/g, '');
    if (r.status === 200) {
      const env = r.data?.api_key?.environment;
      const who = r.data?.merchant?.business_name_en || r.data?.merchant?.business_name_ar || '?';
      log(`${C.g}${name}${C.x}`, `ok  ${mask(key)}  ${env === 'live' ? C.y + 'LIVE' + C.x : 'test'}  "${r.data?.api_key?.name}"  merchant: ${who}  ${r.ms}ms`);
      clients.push({ name, key, env, stats: { created: 0, replayed: 0, failed: 0, checked: 0, waybills: 0, waybillFailed: 0, cancelled: 0, cancelFailed: 0, ms: [], address: {}, errors: {} } });
    } else {
      log(`${C.r}${name}${C.x}`, `SKIPPED  ${mask(key)}  ${r.status} ${r.error?.code}: ${r.error?.message}`);
    }
  }));
  clients.sort((a, b) => a.name.localeCompare(b.name, undefined, { numeric: true }));
  if (!clients.length) { console.error('\nNo working keys. Nothing sent.'); process.exit(1); }

  const live = clients.filter((c) => c.env === 'live').length;
  if (live && KEEP) {
    console.log(`\n${C.y}${C.b}Warning:${C.x}${C.y} ${live} LIVE key(s) with --keep. These orders are real shipments and will be picked up and billed. Starting in 5 seconds, Ctrl+C to stop.${C.x}`);
    await sleep(5000);
  }
  console.log('');

  const results = [];
  let stop = false;
  process.on('SIGINT', () => { if (stop) process.exit(1); stop = true; console.log('\nStopping after this round… (Ctrl+C again to quit now)'); });

  // 2. rounds: every key sends at the same time
  let seq = 0;
  for (let round = 1; round <= ROUNDS && !stop && seq < TOTAL; round++) {
    log(C.b + `Round ${round}` + C.x, '');
    const jobs = [];
    for (let n = 0; n < PER_KEY; n++) {
      for (const c of clients) {
        if (seq >= TOTAL) break;
        const extId = `T${runId}-${c.name}-${String(++seq).padStart(4, '0')}`;
        jobs.push(sendOne(c, extId, results));
      }
    }
    await Promise.all(jobs);
    if (round < ROUNDS && !stop && seq < TOTAL && EVERY_SEC) await sleep(EVERY_SEC * 1000);
  }

  // 3. summary
  console.log(`\n${C.b}Summary${C.x}`);
  const rows = clients.map((c) => {
    const s = c.stats, ms = s.ms.sort((a, b) => a - b);
    return {
      key: c.name, env: c.env, created: s.created, replayed: s.replayed, failed: s.failed,
      checked: s.checked, ...(WAYBILL ? { pdf: s.waybills, 'pdf failed': s.waybillFailed } : {}), cancelled: s.cancelled,
      'avg ms': ms.length ? Math.round(ms.reduce((a, b) => a + b, 0) / ms.length) : '',
      'max ms': ms.length ? ms[ms.length - 1] : '',
      address: Object.entries(s.address).map(([k, v]) => `${k}:${v}`).join(' '),
      errors: Object.entries(s.errors).map(([k, v]) => `${k}:${v}`).join(' '),
    };
  });
  console.table(rows);

  const out = path.join(__dirname, 'results', `run-${runId}.json`);
  fs.mkdirSync(path.dirname(out), { recursive: true });
  fs.writeFileSync(out, JSON.stringify({ runId, base: BASE, keep: KEEP, summary: rows, orders: results }, null, 2));
  console.log(`Full log: ${out}`);
  const bad = rows.reduce((a, r) => a + r.failed, 0);
  process.exit(bad ? 2 : 0);
}

async function sendOne(c, extId, results) {
  const s = c.stats;
  const body = makeOrder(extId);
  const r = await call(c.key, 'POST', '/orders', body);
  const entry = { key: c.name, external_id: extId, type: body.type, request: body, create: { status: r.status, ms: r.ms, replayed: r.replayed, error: r.error } };
  results.push(entry);

  if (r.status !== 201 && r.status !== 200) {
    s.failed++;
    s.errors[r.error?.code || r.status] = (s.errors[r.error?.code || r.status] || 0) + 1;
    const fields = r.error?.fields ? '  ' + JSON.stringify(r.error.fields) : '';
    log(`${C.r}${c.name}${C.x}`, `FAIL ${extId} ${body.type}  ${r.status} ${r.error?.code}: ${r.error?.message}${fields}`);
    return;
  }

  const o = r.data || {};
  s.ms.push(r.ms);
  r.replayed ? s.replayed++ : s.created++;
  s.address[o.address_status || '?'] = (s.address[o.address_status || '?'] || 0) + 1;
  entry.order_number = o.order_number;
  entry.address_status = o.address_status;
  entry.fees = o.fees;
  entry.is_test = o.is_test;

  const fee = o.fees == null ? `${C.y}no price${C.x}` : `fees ${JSON.stringify(o.fees?.total ?? o.fees)}`;
  const addr = o.address_status === 'ok' ? 'address ok' : `${C.y}address ${o.address_status}${C.x}`;
  log(`${C.g}${c.name}${C.x}`, `${r.replayed ? 'REPLAYED' : 'CREATED '} ${o.order_number || '?'}  ${extId}  ${body.type}  ${addr}  ${fee}  ${r.ms}ms  (left this minute: ${r.remaining})`);

  // read it back to make sure it really exists
  const g = await call(c.key, 'GET', '/orders/' + encodeURIComponent(extId));
  if (g.status === 200 && g.data?.external_id === extId) s.checked++;
  else log(`${C.r}${c.name}${C.x}`, `read back failed for ${extId}: ${g.status} ${g.error?.code}`);
  entry.read_back = { status: g.status, order_status: g.data?.status };

  if (WAYBILL) await checkWaybill(c, extId, o, entry);

  if (!KEEP) {
    const x = await call(c.key, 'POST', `/orders/${encodeURIComponent(extId)}/cancel`, { reason: 'Automated API test' });
    if (x.status === 200 && x.data?.status === 'cancelled') s.cancelled++;
    else { s.cancelFailed++; log(`${C.r}${c.name}${C.x}`, `cancel failed for ${extId}: ${x.status} ${x.error?.code}: ${x.error?.message}`); }
    entry.cancel = { status: x.status, order_status: x.data?.status, error: x.error };
  }
}

// GET /orders/{order}/waybill should return a PDF. Orders whose address needs clarification
// can't be printed, so for those we expect a 409 error instead.
async function checkWaybill(c, extId, o, entry) {
  const s = c.stats;
  const t0 = Date.now();
  let res, buf;
  try {
    res = await fetch(`${BASE}/orders/${encodeURIComponent(extId)}/waybill`, {
      headers: { Authorization: `Bearer ${c.key}`, Accept: 'application/pdf' },
      signal: AbortSignal.timeout(30000),
    });
    buf = Buffer.from(await res.arrayBuffer());
  } catch (err) {
    s.waybillFailed++;
    entry.waybill = { error: err.message };
    return log(`${C.r}${c.name}${C.x}`, `waybill ${extId}: ${err.message}`);
  }
  const ms = Date.now() - t0;
  const type = res.headers.get('content-type') || '';
  const isPdf = res.status === 200 && type.includes('pdf') && buf.subarray(0, 5).toString() === '%PDF-';
  const blocked = o.address_status !== 'ok';
  entry.waybill = { status: res.status, ms, content_type: type, bytes: buf.length };

  if (blocked) {
    if (res.status === 409) { s.waybills++; return log(`   `, `waybill ${extId}: blocked as expected (address needs clarification) ${ms}ms`); }
    s.waybillFailed++;
    return log(`${C.r}${c.name}${C.x}`, `waybill ${extId}: expected 409 for an unclear address, got ${res.status} ${type}`);
  }
  if (!isPdf) {
    s.waybillFailed++;
    return log(`${C.r}${c.name}${C.x}`, `waybill ${extId}: not a PDF  ${res.status} ${type} ${buf.subarray(0, 120).toString().replace(/\s+/g, ' ')}`);
  }
  s.waybills++;
  const dir = path.join(__dirname, 'results', 'waybills');
  fs.mkdirSync(dir, { recursive: true });
  fs.writeFileSync(path.join(dir, `${o.order_number || extId}.pdf`), buf);
  log(`   `, `waybill ${o.order_number} PDF ${Math.round(buf.length / 1024)}KB ${ms}ms`);
}

main().catch((e) => { console.error(e); process.exit(1); });
