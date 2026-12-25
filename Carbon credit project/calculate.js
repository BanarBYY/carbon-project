(() => {
const $ = id => document.getElementById(id), T = window.T || (s => s); // T: แปลเป็นอังกฤษถ้าเลือกภาษา ENG
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const num = (v, d = 0) => v.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
const baht = v => num(Math.round(v)) + ' บาท';
const ton = v => num(v, v !== 0 && Math.abs(v) < 1 ? 2 : 1) + ' ตัน';
const byId = id => CALC.projects.find(p => p.id === id);
const ICONS = {
  sun: '<path d="M9 17h22l5 17H4zM20 17v17M6.5 25.5h27"/><circle cx="20" cy="7" r="3.5"/>',
  ac: '<rect x="4" y="8" width="32" height="13" rx="3"/><path d="M9 16h16M12 27c0 3-3 3-3 6M20 27c0 3-3 3-3 6M28 27c0 3-3 3-3 6"/>',
  cold: '<path d="M20 4v32M6 12l28 16M34 12 6 28M16 7l4 4 4-4M16 33l4-4 4 4"/>',
  motor: '<rect x="5" y="12" width="23" height="17" rx="3"/><path d="M28 18h7v5h-7M11 12v17M17 12v17M23 12v17M8 29v4M25 29v4"/>',
  car: '<path d="M4 26v-6l5-2 4-8h13l5 8 5 2v6z"/><circle cx="12" cy="27" r="3.5"/><circle cx="28" cy="27" r="3.5"/>',
  box: '<path d="M20 5 34 12v16l-14 7-14-7V12zM6 12l14 7 14-7M20 19v16"/>',
};
const icon = k => `<svg width="32" height="32" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[k] || ICONS.box}</svg>`;

/* ---------- คำนวณ ---------- */
// แทน [ชื่อ] ด้วยตัวเลข แล้วคิดเลข (ยอมให้มีแค่ตัวเลขกับ + - * / วงเล็บ)
function run(formula, env) {
  const s = formula.replace(/\[([^\]]+)\]/g, (m, k) => { if (!(k in env)) throw Error('ไม่รู้จัก ' + m); return `(${Number(env[k])})`; })
    .replace(/×/g, '*').replace(/÷/g, '/').replace(/[−–]/g, '-');
  if (!/^[\d\s.+\-*/()e]+$/.test(s)) throw Error('สูตรมีเครื่องหมายที่ใช้ไม่ได้');
  return Function(`return (${s})`)();
}
function compute(p, vals, prices = {}) {
  const env = { ...CALC.factors };
  for (const [k, x] of Object.entries(CALC.prices)) env[k] = prices[k] != null && prices[k] !== '' && Number(prices[k]) >= 0 ? Number(prices[k]) : x.v;
  for (const f of p.fields) {
    const v = vals[f.n];
    if (f.t === 'list') { const [a, b] = f.o[v]; env[f.n] = env[a]; env[f.n + ' ราคา'] = env[b]; continue; }
    if (v === '' || v == null) return { wait: `ใส่ "${f.q}" ก่อน` };
    if (!(Number(v) >= 0)) return { wait: `"${f.q}" ต้องเป็นตัวเลขตั้งแต่ 0 ขึ้นไป` };
    if (f.max && Number(v) > f.max) return { wait: `"${f.q}" ใส่ได้ไม่เกิน ${num(f.max)}` };
    env[f.n] = Number(v);
  }
  const before = run(p.before, env), after = run(p.after, env), save = run(p.save, env);
  if (![before, after, save].every(Number.isFinite)) return { wait: 'มีช่องที่เป็น 0 เลยหารไม่ได้ ลองเช็กอีกที' };
  return { before, after, save, ton: before - after, env };
}
const samples = p => Object.fromEntries(p.fields.map(f => [f.n, f.d]));

/* ---------- สถานะ ---------- */
const fresh = () => ({ items: [], next: 1, credit: CALC.creditPrice, prices: {}, invest: '', other: false, otherText: '', answers: {}, plan: [], step: 0, done: false, skipped: false });
let S = fresh(), view = 'home', total = { save: 0, ton: 0, ok: 0 };
const addItem = id => S.items.push({ id: S.next++, p: id, v: samples(byId(id)), edited: false });

/* ---------- แถบเลื่อน ---------- */
const paint = r => r.style.setProperty('--p', (r.value - r.min) / (r.max - r.min));

/* ---------- 1 หน้าแรก ---------- */
function drawDemo() {
  const r = $('demo-kw'), kw = Number(r.value), p = byId('solar'), c = compute(p, { ...samples(p), 'ขนาดแผง': kw });
  paint(r);
  $('demo-v').textContent = num(kw) + ' kW';
  $('demo-save').textContent = baht(c.save) + '/ปี';
  $('demo-ton').textContent = ton(c.ton) + '/ปี';
  $('demo-credit').textContent = baht(c.ton * CALC.creditPrice) + '/ปี';
  $('demo-note').textContent = `คิดแบบใช้ไฟเองทั้งหมด ค่าไฟ ${CALC.prices['ราคาไฟ'].v} บาท/หน่วย เป็นตัวเลขคร่าวๆ`;
  const on = Math.max(1, Math.round(kw / 500 * 24));
  let g = '';
  for (let i = 0; i < 24; i++) {
    const row = Math.floor(i / 8), x = 78 + (i % 8) * 40 - row * 9, y = 70 + row * 20;
    g += `<path d="M${x} ${y}h36l-8 17h-36z" fill="${i < on ? '#1c2f55' : '#2a7b5b'}"/>`;
  }
  $('roof').innerHTML = `<path d="M0 178h480v32H0z" fill="#1f6b4f"/><circle cx="424" cy="44" r="${20 + kw / 50}" fill="#eda72c"/><path d="M84 62h340l-34 72H40z" fill="#3f8f6c"/><path d="M40 134h350v52H40z" fill="#fff"/><path d="M390 134l34-72v124h-34z" fill="#bcd3c7"/>${g}<path d="M64 148h44v38H64z" fill="#1b2a21"/><path d="M134 150h34v18h-34zM186 150h34v18h-34zM238 150h34v18h-34zM290 150h34v18h-34zM342 150h34v18h-34z" fill="#7fa3c7"/>`;
}

/* ---------- 2 คำถาม ---------- */
const activeQuiz = () => CALC.quiz.filter(q => !q.planOnly || S.plan.length);
const askList = () => activeQuiz().filter(q => !(q.id === 'plan' && S.skipped && S.plan.length));
function chosen(q) {
  const a = S.answers[q.id];
  if (q.id !== 'plan') return q.o[a] ? [q.o[a]] : [];
  if (a === 'ask') return [{ l: 'ไม่แน่ใจ', e: 'ask' }];
  if (a === 'none') return [{ l: 'ยังไม่มีแผน' }];
  return S.plan.map(id => ({ l: byId(id).name, e: 'credit' }));
}
function judge() {
  const all = activeQuiz().flatMap(chosen), n = e => all.filter(o => o.e === e).length;
  const kind = n('credit') && !n('no') ? 'credit' : n('fp') ? 'fp' : n('credit') || n('no') ? 'later' : n('ask') > 1 ? 'ask' : 'later';
  const notes = [...new Set(all.map(o => o.n).filter(Boolean))];
  if (n('fp') && kind !== 'fp') notes.unshift('และควรเริ่มเก็บข้อมูลคาร์บอนฟุตพรินท์ไปพร้อมกัน');
  return { kind, notes };
}
function drawCheck() {
  const list = askList(); S.step = Math.min(S.step, list.length - 1);
  const q = list[S.step], i = S.step, a = S.answers[q.id];
  const opt = (attr, on, label, ic) => `<button type="button" class="opt" ${attr} aria-pressed="${on}">${ic ? icon(ic) : ''}<span>${esc(label)}</span></button>`;
  const options = q.id === 'plan'
    ? CALC.projects.map(p => opt(`data-plan="${p.id}"`, S.plan.includes(p.id), p.name, p.icon)).join('') + opt('data-noplan="none"', a === 'none', 'ยังไม่มีแผน', 'box') + opt('data-noplan="ask"', a === 'ask', 'ไม่แน่ใจ', 'box')
    : q.o.map((o, j) => opt(`data-opt="${j}"`, a === j, o.l)).join('');
  const back = i ? '<button type="button" class="b" data-act="prev">← ย้อนกลับ</button>' : '';
  document.querySelector('[data-view=check]').innerHTML = `<p class="count">ข้อ ${i + 1} จาก ${list.length}</p>
    <div class="prog"><i style="width:${(i + 1) / list.length * 100}%"></i></div>
    <h2 tabindex="-1">${esc(q.q)}</h2>${q.h ? `<p class="q-hint">${esc(q.h)}</p>` : ''}
    <div class="opts">${options}</div>
    <div class="acts">${back}${q.id === 'plan' ? `<button type="button" class="b b-main" data-act="next" ${S.plan.length || a ? '' : 'disabled'}>ไปต่อ</button>` : ''}</div>
    ${i || S.skipped ? '' : '<a class="skip" href="#calc">รู้แล้วว่าจะทำอะไร ข้ามไปคำนวณ</a>'}`;
}
function nextQuestion() {
  if (S.step < askList().length - 1) { S.step++; drawCheck(); $('screen').scrollTop = 0; document.querySelector('.c-check h2').focus({ preventScroll: true }); return; }
  S.done = true;
  S.items = S.items.filter(x => S.plan.includes(x.p));
  S.plan.forEach(id => { if (!S.items.some(x => x.p === id)) addItem(id); });
  location.hash = 'result';
}

/* ---------- 3–4 ผลและเครื่องคำนวณ ---------- */
function drawVerdict() {
  const el = $('verdict'); el.hidden = !S.done; $('more').hidden = S.done;
  if (!S.done) return;
  const j = judge(), r = CALC.results[j.kind];
  el.innerHTML = `<h2>${esc(r.h)}</h2><p>${esc(r.b)}</p>${j.notes.length ? `<ul>${j.notes.map(n => `<li>${esc(n)}</li>`).join('')}</ul>` : ''}<button type="button" class="b b-ghost" data-act="again">เช็กใหม่อีกรอบ</button>`;
}
function drawPicks() {
  const pick = (attr, on, p) => `<button type="button" class="pick-card" ${attr} aria-pressed="${on}">${icon(p.icon)}<b>${esc(p.name).replace('น้ำเย็น', '<span class="nb">น้ำเย็น</span>')}</b><small>${esc(p.sub)}</small></button>`;
  $('picks').innerHTML = CALC.projects.map(p => pick(`data-pick="${p.id}"`, S.items.some(x => x.p === p.id), p)).join('')
    + pick('data-act="other"', S.other, { icon: 'box', name: 'อย่างอื่น / ไม่แน่ใจ', sub: 'ให้ทีมงานช่วยดู' });
}
const numberInput = (attr, v) => `<input type="number" min="0" step="any" inputmode="decimal" ${attr} value="${esc(v)}">`;
function fieldInput(x, f, i) {
  const attr = `data-item="${x.id}" data-i="${i}"`, v = x.v[f.n];
  if (f.t === 'list') return `<select ${attr}>${Object.keys(f.o).map(o => `<option${o === v ? ' selected' : ''}>${esc(o)}</option>`).join('')}</select>`;
  if (f.t === 'pct') return `<input type="range" min="0" max="100" step="5" value="${esc(v)}" ${attr}><b class="pct">${esc(v)}%</b>`;
  return numberInput(attr, v);
}
function drawItems() {
  $('items').innerHTML = S.items.length ? S.items.map(x => {
    const p = byId(x.p);
    return `<div class="item"><div class="item-head"><h3>${esc(p.name)}</h3><button type="button" class="b" data-remove="${x.id}">เอาออก</button></div>
      <span class="tag" data-sample="${x.id}"${x.edited ? ' hidden' : ''}>ตัวเลขตัวอย่าง แก้เป็นของคุณได้เลย</span>
      ${p.fields.map((f, i) => `<label class="field"><b>${esc(f.q)}</b>${f.h ? `<small>${esc(f.h)}</small>` : ''}${fieldInput(x, f, i)}</label>`).join('')}
      <p class="warn" data-warn="${x.id}" role="status" hidden></p>
      <small class="note">${esc(p.note)}</small>
      <button type="button" class="b" data-more="${p.id}">+ ${esc(p.name)} อีกแบบ</button></div>`;
  }).join('') : '<p class="hint empty">เลือกสักอย่าง แล้วจะเห็นตัวเลขทันที</p>';
  $('items').querySelectorAll('[type=range]').forEach(paint);
  $('other').hidden = !S.other; $('other-text').value = S.otherText;
}
function drawPrices() {
  const used = S.items.map(x => { const p = byId(x.p); return p.save + p.fields.filter(f => f.t === 'list').map(f => `[${f.o[x.v[f.n]][1]}]`).join(''); }).join('');
  $('prices').innerHTML = `<h3>ราคาที่ใช้คิด</h3><p class="hint">ใส่ให้แล้ว ถ้ารู้ราคาจริงของคุณก็แก้ได้</p>`
    + Object.entries(CALC.prices).filter(([k]) => used.includes(`[${k}]`)).map(([k, x]) => `<label class="field"><b>${esc(k)} (${esc(x.u)})</b><small>${esc(x.s)}</small>${numberInput(`data-price="${esc(k)}"`, S.prices[k] ?? x.v)}</label>`).join('')
    + `<label class="field"><b>ราคาเครดิต (บาท/ตัน)</b>${numberInput('id="credit"', S.credit)}</label>
       <label class="field"><b>ต้องลงทุนกี่บาท</b><small>ไม่รู้ก็เว้นไว้ได้ ใส่แล้วจะเห็นว่าคืนทุนกี่ปี</small>${numberInput('id="invest"', S.invest)}</label>`;
}
const filled = (s, env) => esc(s).replace(/\[([^\]]+)\]/g, (m, k) => `<b title="${k}">${env[k].toLocaleString('en-US', { maximumFractionDigits: 4 })}</b>`);
function showResult() {
  total = { save: 0, ton: 0, ok: 0 }; const how = [];
  for (const x of S.items) {
    const p = byId(x.p), r = compute(p, x.v, S.prices), w = document.querySelector(`[data-warn="${x.id}"]`);
    const msg = r.wait || (r.ton <= 0 ? 'ของใหม่ปล่อยไม่น้อยกว่าเดิม เลยยังลดคาร์บอนไม่ได้' : r.save < 0 ? 'คิดแล้วค่าใช้จ่ายเพิ่มขึ้น ลองเช็กราคาอีกที' : '');
    if (w) { w.textContent = msg; w.hidden = !msg; }
    if (!(r.ton > 0)) continue;
    total.ok++; total.save += r.save; total.ton += r.ton;
    how.push(`<li><b>${esc(p.name)}</b><br>คาร์บอนก่อนทำ: ${filled(p.before, r.env)} = ${num(r.before, 2)} ตัน<br>คาร์บอนหลังทำ: ${filled(p.after, r.env)} = ${num(r.after, 2)} ตัน<br>ลดได้ ${num(r.ton, 2)} ตัน/ปี<br>เงินที่ประหยัด: ${filled(p.save, r.env)} = ${baht(r.save)}<br><small>สูตรคาร์บอน ${esc(p.code)} เวอร์ชัน ${esc(p.ver)} แบบย่อ</small></li>`);
  }
  const { save, ton: t, ok } = total, credit = t * Math.max(0, Number(S.credit) || 0), invest = Number(S.invest) || 0, sum = save + credit;
  const set = (id, v) => { $(id).textContent = ok ? v : '–'; };
  $('r-label').textContent = !ok ? 'เลือกสิ่งที่อยากเปลี่ยนก่อน' : save < 0 ? 'ค่าใช้จ่ายเปลี่ยนไปประมาณ' : 'ประหยัดเงินได้ประมาณ';
  set('r-save', baht(save) + '/ปี'); set('bar-save', baht(save) + '/ปี'); set('r-ton', ton(t) + '/ปี'); set('r-credit', baht(credit) + '/ปี');
  set('r-pay', sum <= 0 ? '–' : invest > 0 ? num(invest / sum, 1) + ' ปี' : 'ใส่เงินลงทุนก่อน');
  $('r-years-l').textContent = `รวมเงิน ${CALC.years} ปี`; set('r-years', baht(sum * CALC.years));
  $('r-sample').hidden = !ok || S.items.every(x => x.edited);
  $('credit-note').textContent = CALC.creditNote;
  const max = Math.max(save, credit, 1);
  $('bars').innerHTML = [['ค่าไฟและน้ำมันที่ลดลง', Math.max(0, save)], ['ขายคาร์บอนเครดิต', credit]].map(([l, v]) => `<div class="m-bar"><span>${l}</span><b>${baht(v)}</b><i style="width:${v / max * 100}%"></i></div>`).join('');
  $('how').innerHTML = how.join('') || '<li>เลือกโครงการแล้วกรอกตัวเลขก่อนนะ</li>';
}
function drawCalc() { drawVerdict(); drawPicks(); drawItems(); drawPrices(); showResult(); }

/* ---------- 5 ส่งผล ---------- */
function shortResult() {
  showResult();
  const L = [], names = [...new Set(S.items.map(x => byId(x.p).name))];
  if (S.other && S.otherText.trim()) names.push('อย่างอื่น: ' + S.otherText.trim());
  if (S.done) L.push('ผลการเช็ก: ' + CALC.results[judge().kind].h);
  if (names.length) L.push('โครงการที่สนใจ: ' + names.join(', '));
  if (total.ok) {
    L.push(`ประหยัดได้ประมาณ ${baht(total.save)}/ปี`, `ลดคาร์บอนได้ประมาณ ${ton(total.ton)}/ปี`);
    if (!S.items.every(x => x.edited)) L.push('หมายเหตุ: คำนวณจากตัวเลขตัวอย่าง');
  }
  return L.join('\n');
}
const message = () => ['ขอส่งผลประเมินเบื้องต้น เพื่อขอคำแนะนำเพิ่มเติม',
  $('s-company').value.trim() && 'บริษัท: ' + $('s-company').value.trim(), $('s-person').value.trim() && 'ผู้ติดต่อ: ' + $('s-person').value.trim(),
  $('s-more').value.trim() && 'ต้องการเพิ่มเติม: ' + $('s-more').value.trim(), shortResult()].filter(Boolean).join('\n');
function fullMessage() {
  const L = [message(), '', 'รายละเอียดที่กรอก'];
  if (S.done) for (const q of activeQuiz()) { const c = chosen(q); if (c.length) L.push(`- ${q.q} ${c.map(o => o.l).join(', ')}`); }
  for (const x of S.items) { const p = byId(x.p); L.push(`• ${p.name}${x.edited ? '' : ' (ตัวเลขตัวอย่าง)'}`); for (const f of p.fields) L.push(`   ${f.q}: ${x.v[f.n]}${f.t === 'pct' ? '%' : ''}`); }
  if (Number(S.invest) > 0) L.push('เงินลงทุน ' + baht(Number(S.invest)));
  return L.join('\n');
}
async function copy(text) {
  try { await navigator.clipboard.writeText(text); return true; } catch {
    const t = Object.assign(document.createElement('textarea'), { value: text }); $('sheet').append(t); t.select();
    const ok = document.execCommand('copy'); t.remove(); return ok;
  }
}
async function channel(kind) {
  const c = CALC.contact;
  if (kind === 'copy') return appToast(await copy(T(fullMessage())) ? 'คัดลอกข้อความเรียบร้อยแล้ว' : 'คัดลอกไม่สำเร็จ กรุณาลองอีกครั้ง');
  if (!c[kind]) return appToast('ยังไม่ได้ตั้งค่าช่องทางนี้');
  if (kind === 'line') window.open(`https://line.me/R/oaMessage/${encodeURIComponent(c.line)}/?${encodeURIComponent(T(message()))}`, '_blank', 'noopener');
  if (kind === 'mail') location.href = `mailto:${c.mail}?subject=${encodeURIComponent(T('ขอคำแนะนำจากผลประเมินคาร์บอน'))}&body=${encodeURIComponent(T(message()))}`;
  if (kind === 'tel') location.href = 'tel:' + c.tel.replace(/[^\d+]/g, '');
}
let opener;
function sheet(open) { $('sheet').hidden = !open; if (open) { opener = document.activeElement; $('sheet').querySelector('[data-act=close]').focus(); } else opener?.focus(); }

/* ---------- เปลี่ยนหน้า ---------- */
function route() {
  let h = location.hash.slice(1) || 'home';
  if (h === 'result' && !S.done) h = 'check';
  if (!['home', 'check', 'calc', 'result', 'send'].includes(h)) h = 'home';
  if (h === 'check' && ['calc', 'send'].includes(view) && !S.done && S.items.length) { S.skipped = true; S.plan = [...new Set(S.items.map(x => x.p))]; S.step = 0; }
  if (h === 'check' && S.done) S.done = false;
  view = h;
  const show = h === 'result' ? 'calc' : h;
  document.querySelectorAll('[data-view]').forEach(v => { v.hidden = v.dataset.view !== show; });
  $('bar').hidden = show !== 'calc'; $('sheet').hidden = true;
  if (h === 'home') drawDemo();
  if (h === 'check') drawCheck();
  if (show === 'calc') drawCalc();
  if (h === 'send') { $('s-result').textContent = T(shortResult()) || 'ยังไม่มีตัวเลข ทีมงานจะสอบถามเพิ่มเติม'; $('send-back').href = S.done ? '#result' : '#calc'; }
  $('screen').scrollTop = 0;
}

/* ---------- เหตุการณ์ ---------- */
document.addEventListener('click', ev => {
  if (ev.target === $('sheet')) return sheet(false);
  const b = ev.target.closest('button'); if (!b) return;
  const d = b.dataset;
  if (d.opt) { S.answers[askList()[S.step].id] = Number(d.opt); nextQuestion(); }
  else if (d.plan) { S.answers.plan = undefined; S.plan = S.plan.includes(d.plan) ? S.plan.filter(x => x !== d.plan) : [...S.plan, d.plan]; redrawKeepScroll(drawCheck); }
  else if (d.noplan) { S.plan = []; S.answers.plan = S.answers.plan === d.noplan ? undefined : d.noplan; redrawKeepScroll(drawCheck); }
  else if (d.pick) { if (S.items.some(x => x.p === d.pick)) S.items = S.items.filter(x => x.p !== d.pick); else addItem(d.pick); redrawKeepScroll(drawCalc); }
  else if (d.more) { addItem(d.more); redrawKeepScroll(drawCalc); }
  else if (d.remove) { S.items = S.items.filter(x => x.id !== Number(d.remove)); redrawKeepScroll(drawCalc); }
  else if (d.channel) channel(d.channel);
  else if (d.act === 'other') { S.other = !S.other; redrawKeepScroll(drawCalc); }
  else if (d.act === 'prev') { S.step--; drawCheck(); }
  else if (d.act === 'next') nextQuestion();
  else if (d.act === 'again') { S = fresh(); location.hash = 'check'; }
  else if (d.act === 'reset') { const { done, answers, plan } = S; S = { ...fresh(), done, answers, plan }; redrawKeepScroll(drawCalc); }
  else if (d.act === 'sheet') sheet(true);
  else if (d.act === 'close') sheet(false);
});
function redrawKeepScroll(fn) {
  const a = document.activeElement, attr = a && [...a.attributes].find(x => x.name.startsWith('data-')), y = $('screen').scrollTop;
  fn(); $('screen').scrollTop = y;
  if (attr) document.querySelector(`[${attr.name}="${attr.value}"]`)?.focus({ preventScroll: true });
}
document.addEventListener('input', ev => {
  const t = ev.target, d = t.dataset;
  if (t.id === 'demo-kw') return drawDemo();
  if (d.item) {
    const x = S.items.find(i => i.id === Number(d.item)), f = byId(x.p).fields[d.i];
    x.v[f.n] = t.value; x.edited = true; document.querySelector(`[data-sample="${x.id}"]`).hidden = true;
    if (f.t === 'pct') { paint(t); t.nextElementSibling.textContent = t.value + '%'; }
    if (f.t === 'list') drawPrices();
  } else if (d.price) S.prices[d.price] = t.value;
  else if (t.id === 'credit') S.credit = t.value;
  else if (t.id === 'invest') S.invest = t.value;
  else if (t.id === 'other-text') { S.otherText = t.value; return; }
  else return;
  showResult();
});
document.addEventListener('keydown', ev => {
  if ($('sheet').hidden) return;
  if (ev.key === 'Escape') sheet(false);
  if (ev.key === 'Tab') { const f = $('sheet').querySelectorAll('button'), first = f[0], last = f[f.length - 1]; if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); } else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); } }
});
window.addEventListener('hashchange', route);
route();
})();
