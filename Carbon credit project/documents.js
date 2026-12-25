// หน้าเอกสาร T-VER: ข้อมูลอยู่ใน MySQL ผ่าน documents-api.php
// รายชื่อเรื่อง เอกสาร และคำถาม อยู่ใน documents-data.json
(() => {
  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  const own = s => `<span translate="no">${esc(s)}</span>`; // ข้อความที่ผู้ใช้พิมพ์เอง ไม่แปลเป็นอังกฤษ
  const STATUS = ['ยังไม่เริ่ม', 'รอลูกค้าส่งไฟล์', 'กำลังเตรียม', 'ยื่นแล้ว', 'รอตรวจ (อบก. / VVB)', 'ต้องแก้ / ส่งใหม่', 'ผ่านแล้ว', 'ไม่ใช้ในเรื่องนี้'];
  const [NEW, WAIT, PREP, SENT, REVIEW, FIX, OK, SKIP] = STATUS;
  const KIND = { [SENT]: 'info', [REVIEW]: 'info', [FIX]: 'warn', [OK]: 'ok' };
  const SHORT = { [REVIEW]: 'รอตรวจ', [FIX]: 'ต้องแก้' };
  const TYPE = { std: ['1–12', 7], agri: ['13 เกษตร', 7], forest: ['13 ป่าไม้', 10], t14: ['14', 10] };
  const CAT = { 3: 'เพิ่มโครงการย่อย (CPA)', 5: 'เปลี่ยนแปลงหลังขึ้นทะเบียน' }, SUB = { '2.2': 'แบบควบรวม (Bundling)' }; // ชื่อสั้นตามดีไซน์
  const M = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
  const MONTH = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];

  // ---------- วันที่ (เก็บเป็น 'YYYY-MM-DD') ----------
  const pad = n => String(n).padStart(2, '0');
  const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const thai = s => { const [y, m, d] = s.split('-').map(Number); return `${d} ${M[m - 1]} ${y + 543}`; };
  const thaiShort = s => thai(s).replace(/ \d+$/, '');
  const addDays = (s, n) => { const d = parse(s); d.setDate(d.getDate() + n); return iso(d); };
  const addYears = (s, n) => { const d = parse(s), m = d.getMonth(); d.setFullYear(d.getFullYear() + n); if (d.getMonth() !== m) d.setDate(0); return iso(d); };
  const addWorkdays = (s, n) => { const d = parse(s); while (n > 0) { d.setDate(d.getDate() + 1); if (d.getDay() % 6) n--; } return iso(d); };
  const today = () => iso(new Date());
  const left = s => Math.round((parse(s) - parse(today())) / 864e5);
  const leftText = n => n < 0 ? `ผ่านมา ${-n} วัน` : n === 0 ? 'วันนี้' : `อีก ${n} วัน`;

  // ---------- ไอคอน ----------
  const svg = (path, size = 18, width = 2) => `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${width}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${path}</svg>`;
  const I = {
    down: svg('<path d="m6 9 6 6 6-6"/>'), right: svg('<path d="m9 6 6 6-6 6"/>'), back: svg('<path d="m15 18-6-6 6-6"/>', 20), check: svg('<path d="m5 12.5 4.5 4.5L19 7.5"/>', 14, 3),
    clock: svg('<circle cx="12" cy="13" r="8"/><path d="M12 9v4l3 2M9 3h6"/>'), file: svg('<path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7l5 5v11a2 2 0 0 1-2 2z"/>', 16),
    send: svg('<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/>', 18, 2.2), search: svg('<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>', 20), done: svg('<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>', 22, 2.2), info: svg('<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>'),
  };

  // ---------- ข้อมูล ----------
  let D, S = { companies: [], cases: [], items: [] };
  const topic = id => { for (const c of D.cats) for (const s of c.subs) if (s.id === id) return { cat: c, sub: s }; };
  const catName = c => CAT[c.id] || c.name, subName = s => `${s.id} ${SUB[s.id] || s.name}`;
  const company = id => S.companies.find(c => c.id === id);
  const caseByNo = no => S.cases.find(c => c.no === no);
  const item = (cs, doc) => S.items.find(i => i.case_id === cs.id && i.doc_id === doc.id) || { status: NEW, files: [], log: [], note: '' };
  const docNo = (cs, doc) => `${cs.no}-${doc.id}`;
  const touched = () => S.items.map(it => { const cs = S.cases.find(c => c.id === it.case_id), doc = topic(cs.sub).sub.docs.find(d => d.id === it.doc_id); return doc && { it, cs, doc }; }).filter(Boolean);
  const lastLog = it => [...it.log].reverse().find(l => l.status === it.status);

  async function api(fields) {
    let body;
    if (fields) { body = fields instanceof FormData ? fields : new FormData(); if (body !== fields) for (const k in fields) body.append(k, fields[k] ?? ''); body.append('csrf_token', DOCS.csrf); }
    let r, text;
    try { r = await fetch('documents-api.php', fields ? { method: 'POST', body } : {}); text = await r.text(); }
    catch { throw new Error('ติดต่อเซิร์ฟเวอร์ไม่ได้ กรุณาตรวจว่าเปิด Apache อยู่'); }
    let j;
    try { j = JSON.parse(text); } catch { throw new Error('อ่านข้อมูลไม่ได้ กรุณาตรวจ config.php และเปิด MySQL'); }
    if (r.status === 401) { location.href = 'index.php'; throw new Error(j.error); }
    if (j.error) throw Object.assign(new Error(j.error), j);
    // รหัสจาก MySQL บางเครื่องมาเป็นตัวเลข บางเครื่องเป็นข้อความ ทำให้เหมือนกัน
    for (const c of j.companies) c.id = String(c.id);
    for (const c of j.cases) { c.id = String(c.id); c.company_id = String(c.company_id); }
    for (const i of j.items) i.case_id = String(i.case_id);
    S = j;
    return j;
  }
  let busy = false;
  async function save(fields, done) {
    if (busy) return false;
    busy = true;
    try { const j = await api(fields); if (done) appToast(done); return j; }
    catch (err) { appToast(err.message); return false; }
    finally { busy = false; }
  }

  // ---------- เอกสารไหนต้องใช้ในเรื่องนี้ ----------
  function condKey(doc) {
    const n = doc.name, rules = [[/bua เป็นผู้ทำธุรกรรม/, 'ก3'], [/กรณีผู้รับมอบอำนาจ|^สำเนาหนังสือมอบอำนาจ|^หนังสือมอบอำนาจ$/, 'ก1'], [/bua ดำเนินการแทน/, 'ก2'], [/เอกสารแสดงสิทธิ/, 'ข1'], [/คนต่างด้าว/, 'ข3'], [/หลักฐานสิทธิใช้ที่ดิน/, 'ค1'], [/^EIA/, 'ค2'], [/ใบอนุญาตที่กฎหมาย/, 'ค3'], [/หลักฐานสิทธิใช้พื้นที่ตั้ง/, 'ค4'], [/USB/, 'ฉ1']];
    const hit = rules.find(r => r[0].test(n));
    if (hit) return hit[1];
    return doc.req === '○' ? (/PoA/.test(doc.note) ? 'POA' : /เดี่ยว/.test(doc.note) ? 'SB' : null) : null;
  }
  const condition = id => D.conds.flatMap(g => g.items).find(i => i.id === id);
  // บางข้อถามกลับด้าน: ตอบ "ไม่ใช่" จึงเข้าเงื่อนไข
  const hitBy = c => /ตอบ '(ไม่ใช่|ยังไม่มี)' = เข้าเงื่อนไข/.test(c?.q || '') ? 'n' : 'y';
  const VAGUE = ['ก3', 'ข4', 'ง1', 'จ3', 'จ4', 'ฉ1']; // คำถามที่ตอบใช่/ไม่ใช่ตรงๆ ไม่ได้ ให้บอกว่ากด "ใช่" เมื่อไหร่
  const structure = cs => cs.structure || (/^(2\.3|3\.|4\.2)/.test(cs.sub) ? 'POA' : /^(2\.1|2\.2|4\.1)/.test(cs.sub) ? 'SB' : '');
  function need(cs, doc) {
    const k = condKey(doc);
    if (k === 'POA' || k === 'SB') { const s = structure(cs), only = k === 'POA' ? 'เฉพาะแบบแผนงาน (PoA)' : 'เฉพาะแบบเดี่ยว / ควบรวม'; return !s ? { st: 'cond', why: only } : s === k ? { st: 'req' } : { st: 'na', why: only }; }
    const a = k && cs.conds[k], c = k && condition(k);
    if (doc.req === '●') return { st: 'req' };
    // ค4: ถึงเป็นที่ของบริษัทเองก็ยังควรมีโฉนด จึงไม่ตัดออก
    if (a) return { st: a === hitBy(c) ? 'req' : k === 'ค4' ? 'rec' : 'na', why: `ตอบ "${a === 'y' ? 'ใช่' : 'ไม่ใช่'}" ข้อ ${k}` };
    if (doc.req === '★') return { st: 'rec', why: c ? `ตอบคำถามข้อ ${k} เพื่อยืนยัน` : '' };
    return { st: 'cond', why: c ? 'ใช้เมื่อ: ' + c.cond : 'ใช้บางกรณี' };
  }
  function stats(cs) {
    const r = { n: 0, ok: 0, info: 0, warn: 0 };
    for (const doc of topic(cs.sub).sub.docs) {
      const a = need(cs, doc), it = item(cs, doc);
      if (a.st === 'na' || it.status === SKIP || (a.st !== 'req' && !it.files.length && it.status === NEW)) continue;
      r.n++; if (KIND[it.status]) r[KIND[it.status]]++;
    }
    return r;
  }
  // พร้อมส่ง = มีไฟล์แล้วและยังไม่ได้ยื่น ถ้าเป็นฉบับแก้ต้องมีไฟล์ใหม่หลังถูกส่งกลับ
  function ready(cs, doc) {
    const it = item(cs, doc);
    if (need(cs, doc).st === 'na' || !it.files.length || ![NEW, WAIT, PREP, FIX].includes(it.status)) return false;
    return it.status !== FIX || it.files.some(f => f.created_at >= (lastLog(it)?.created_at || ''));
  }
  const readyDocs = cs => topic(cs.sub).sub.docs.filter(d => ready(cs, d));
  // วันหมดอายุ: ใช้วันที่กรอกเอง ถ้าไม่มีให้คิดจากวันเริ่มคิดเครดิตกับอายุโครงการ
  const endOf = cs => cs.credit_end || (cs.credit_start && TYPE[cs.proj_type] ? addDays(addYears(cs.credit_start, TYPE[cs.proj_type][1]), -1) : '');
  const renewBy = cs => { const e = endOf(cs); return e ? addDays(e, -60) : ''; };

  // ---------- เหตุการณ์ในปฏิทินและวันครบกำหนด (กติกาจาก Guideline for Standard T-VER v7.0) ----------
  function events() {
    const ev = [];
    for (const { it, cs, doc } of touched()) {
      const add = (d, kind, title, more) => ev.push({ d, kind, title, cs, doc, no: docNo(cs, doc), ...more });
      for (const l of it.log) if (KIND[l.status]) add(l.log_date, KIND[l.status], `${SHORT[l.status] || l.status} · ${doc.name}`, { status: l.status });
      if (it.due_date && it.status === FIX) add(it.due_date, 'warn', `ส่งฉบับแก้ · ${doc.name}`, { due: 1, status: FIX, why: 'วันที่ตั้งไว้ว่าต้องส่งเอกสารที่แก้แล้วกลับไป' });
      const sent = [...it.log].reverse().find(l => l.status === SENT);
      if (sent && /F007|F008|F009|F011|F012|F013/.test(doc.code) && [SENT, REVIEW].includes(it.status)) add(addWorkdays(sent.log_date, 60), 'off', `ครบ 60 วันทำการ อบก. ควรแจ้งผล · ${doc.name}`, { due: 1, status: it.status, why: `อบก. พิจารณาคำขอภายใน 60 วันทำการนับจากวันที่ยื่น (${thai(sent.log_date)}) ถ้าถึงวันนี้ยังไม่มีผล ควรโทรถาม อบก. ยังไม่หักวันหยุดราชการ` });
    }
    for (const cs of S.cases) {
      const end = endOf(cs), add = (d, kind, title, why, last) => ev.push({ d, kind, title, why, cs, no: cs.no, due: 1, last });
      if (cs.reg_date && !cs.credit_start) add(addYears(cs.reg_date, 2), 'off', 'ต้องเริ่มโครงการภายในวันนี้', `โครงการที่ยังไม่เริ่ม ต้องเริ่มภายใน 2 ปีนับจากวันขึ้นทะเบียน (${thai(cs.reg_date)})`);
      if (!end) continue;
      add(addDays(end, -180), 'red', 'เริ่มยื่นต่ออายุโครงการได้', `ยื่นคำขอต่ออายุได้ตั้งแต่ 180 วันก่อนโครงการหมดอายุ (${thai(end)})`);
      add(addDays(end, -60), 'red', 'วันสุดท้าย! ยื่นต่ออายุโครงการ', `ต้องยื่นต่ออายุก่อนโครงการหมดอายุไม่น้อยกว่า 60 วัน (หมดอายุ ${thai(end)})`, 1);
      add(end, 'red', 'โครงการหมดอายุ', 'ระยะเวลาคิดเครดิตสิ้นสุดวันนี้ ถ้าจะทำต่อต้องยื่นต่ออายุ');
      add(addYears(end, 1), 'off', 'ยื่นต่ออายุแบบล่าช้าได้ถึงวันนี้', 'เลยกำหนดยื่นต่ออายุแล้ว ยังยื่นได้ภายใน 1 ปีหลังหมดอายุ ถ้าไม่ยื่นถือว่าไม่ต่ออายุ');
      add(addYears(end, 2), 'off', 'วันสุดท้ายขอรับรองเครดิตรอบนี้', `ต้องขอรับรองคาร์บอนเครดิตของรอบนี้ให้เสร็จภายใน 2 ปีหลังโครงการหมดอายุ (${thai(end)})`);
    }
    ev.sort((a, b) => a.d.localeCompare(b.d) || a.no.localeCompare(b.no));
    ev.forEach((e, i) => { e.i = i; });
    return EV = ev;
  }
  let EV = [];

  // ---------- ชิ้นส่วนที่ใช้ซ้ำ ----------
  const chip = (kind, text, dot = true) => `<span class="chip ${kind}">${dot ? '<i></i>' : ''}${esc(text)}</span>`;
  const option = (list, now) => list.map(([v, t]) => `<option value="${esc(v)}"${v === now ? ' selected' : ''}>${esc(t)}</option>`).join('');
  const input = (name, label, value = '', more = '') => `<label class="f">${label}<input name="${name}" value="${esc(value)}" ${more}></label>`;
  const dateInput = (name, label, value = '', more = '') => `<label class="f">${label}<span class="date"><input type="date" name="${name}" value="${esc(value || '')}" ${more}><span></span>${I.down}</span></label>`;
  const drawDates = root => root.querySelectorAll('.date input').forEach(i => { const f = () => { i.nextElementSibling.textContent = i.value ? thai(i.value) : 'เลือกวันที่'; }; f(); i.addEventListener('change', f); i.addEventListener('click', () => { try { i.showPicker(); } catch { /* เบราว์เซอร์เก่าใช้ช่องเดิม */ } }); });
  const empty = (text, link = '') => `<p class="d-empty">${text}${link}</p>`;

  // แผ่นเลื่อนจากล่าง (จอคอมเป็นกล่องกลางจอ)
  function sheet(html, cls = '') {
    const d = document.createElement('dialog');
    d.className = 'd-sheet ' + cls;
    d.innerHTML = html;
    d.setAttribute('aria-labelledby', 'sheet-title');
    document.querySelector('.app').append(d);
    drawDates(d);
    const close = () => { if (d.isConnected) { d.close(); d.remove(); } };
    d.addEventListener('click', ev => { if (ev.target === d || ev.target.closest('[data-close]')) close(); });
    d.addEventListener('cancel', ev => { ev.preventDefault(); close(); });
    d.shut = close;
    d.showModal();
    return d;
  }
  const sheetForm = (title, note, body, action) => `<form novalidate><i class="grip"></i><header><h2 id="sheet-title">${title}</h2>${note ? `<p>${note}</p>` : ''}</header><div class="d-form">${body}</div><p class="error" role="alert" hidden></p><div class="d-acts"><button type="button" class="b2" data-close>ยกเลิก</button><button class="b1">${action}</button></div></form>`;
  function onSubmit(d, build, after) {
    const form = d.querySelector('form'), error = d.querySelector('.error');
    form.addEventListener('input', () => { error.hidden = true; });
    form.addEventListener('submit', async ev => {
      ev.preventDefault();
      if (busy) return;
      busy = true; error.hidden = true;
      try { const j = await api(build(Object.fromEntries(new FormData(form)))); d.shut(); after(j); }
      catch (err) { error.textContent = err.message; error.hidden = false; }
      finally { busy = false; }
    });
  }

  // ---------- 1 ยื่นเอกสาร ----------
  let coId = '', picked = new Set(), openCats = new Set();
  const nextNos = n => { const p = `TV-${new Date().getFullYear() + 543}-`, last = Math.max(0, ...S.cases.filter(c => c.no.startsWith(p)).map(c => Number(c.no.slice(p.length)))), f = i => p + String(last + i).padStart(4, '0'); return n > 1 ? `${f(1)} ถึง ${String(last + n).padStart(4, '0')}` : f(1); };
  function drawSubmit() {
    if (!company(coId)) coId = '';
    const mine = S.cases.filter(c => c.company_id === coId), step = coId ? 2 : 1;
    const steps = ['บริษัท', 'เลือกเรื่อง', 'เปิดเรื่อง'].map((t, i) => `<li class="${i + 1 < step ? 'done' : i + 1 === step ? 'now' : ''}"${i + 1 === step ? ' aria-current="step"' : ''}><span>${i + 1 < step ? I.check : i + 1}</span>${t}</li>`).join('');
    $('screen').innerHTML = `<header class="d-head"><p class="brand">เอกสาร <b>T-VER</b></p><h1>ยื่นเอกสาร</h1><p class="sub">ทำ 3 ขั้น แล้วระบบออกเลขเคสให้อัตโนมัติ</p></header>
      <ol class="steps">${steps}</ol>
      <div class="split"><div class="col"><section class="dc pick-co"><label for="co">① ยื่นให้บริษัทไหน</label><select id="co" class="co-select"><option value="">${S.companies.length ? 'เลือกบริษัท' : 'ยังไม่มีบริษัท'}</option>${option(S.companies.map(c => [c.id, c.name]), coId).replace(/<option/g, '<option translate="no"')}</select>
        <div class="co-more"><span>${!coId ? '' : mine.length ? `มีอยู่แล้ว ${mine.length} เรื่อง · ${mine.map((c, i) => `<a href="#case-${c.no}" aria-label="${c.no}">${i ? c.no.slice(-4) : c.no}</a>`).join(', ')}` : 'ยังไม่มีเรื่องที่เปิดไว้'}</span><span class="links">${coId ? '<button type="button" data-act="edit-co">แก้ไข</button>' : ''}<button type="button" data-act="new-co">+ บริษัทใหม่</button></span></div></section>
        <section class="dc side-act" data-bar></section></div>
      <section class="dc topics"><div class="row-head"><h2>② ติ๊กเรื่องที่จะยื่น</h2><small>ติ๊กได้หลายเรื่อง</small></div>${D.cats.map(c => {
        const n = c.subs.filter(s => picked.has(s.id)).length, open = openCats.has(c.id);
        return `<div class="topic${open ? ' open' : ''}"><button type="button" class="topic-head" data-cat="${c.id}" aria-expanded="${open}"><span><b>${c.id}</b>${esc(catName(c))}</span>${n ? `<em>${n}</em>` : I.down}</button>${open ? c.subs.map(s => `<label class="tick"><input type="checkbox" value="${s.id}"${picked.has(s.id) ? ' checked' : ''}><i>${I.check}</i><span>${esc(subName(s))}</span></label>`).join('') : ''}</div>`;
      }).join('')}</section></div>`;
    bar(`<div><b>${picked.size ? `เลือกแล้ว ${picked.size} เรื่อง` : 'ยังไม่ได้เลือกเรื่อง'}</b><small>${picked.size ? 'จะได้เลข ' + nextNos(picked.size) : 'ติ๊กอย่างน้อย 1 เรื่อง'}</small></div><button type="button" class="b1" data-act="open">③ เปิดเรื่อง</button>`);
  }
  function companyForm(c, after) {
    const d = sheet(sheetForm(c ? 'แก้ไขบริษัท' : 'เพิ่มบริษัท', '', input('name', 'ชื่อบริษัท / ผู้ยื่น', c?.name, 'maxlength="150" autocomplete="organization"')
      + `<label class="f">ประเภทผู้ยื่น<select name="kind">${option(['นิติบุคคล', 'กลุ่มบุคคล / คณะบุคคล', 'บุคคลธรรมดา'].map(x => [x, x]), c?.kind)}</select></label>` + input('tax', 'เลขนิติบุคคล (ไม่บังคับ)', c?.tax, 'maxlength="20" inputmode="numeric"')
      + input('person', 'ผู้ประสานงาน (ไม่บังคับ)', c?.person, 'maxlength="100"') + input('phone', 'เบอร์โทร (ไม่บังคับ)', c?.phone, 'type="tel" maxlength="40"') + input('email', 'อีเมล (ไม่บังคับ)', c?.email, 'type="email" maxlength="190"'), 'บันทึกบริษัท'));
    onSubmit(d, v => ({ action: 'company', id: c?.id || '', ...v }), after);
  }

  // ---------- 2 แฟ้มเรื่อง ----------
  let caseTab = 'docs';
  function drawCase(cs) {
    const { cat, sub } = topic(cs.sub), st = stats(cs), end = endOf(cs), by = renewBy(cs), n = by && left(by), send = readyDocs(cs), w = x => st.n ? x / st.n * 100 : 0;
    const alert = !by ? '' : n >= 0 && n <= 180 ? `ต้องยื่นต่ออายุภายใน ${thai(by)} · ${leftText(n)}` : n < 0 && left(addYears(end, 1)) >= 0 ? `เลยกำหนดยื่นต่ออายุแล้ว ยื่นล่าช้าได้ถึง ${thai(addYears(end, 1))}` : '';
    const row = (k, v) => `<dt>${k}</dt><dd>${v}</dd>`;
    $('screen').innerHTML = `<div class="d-links"><a href="#submit">${I.back}ยื่นเอกสาร</a><a href="#tracking" class="go">ดูใน Tracking</a></div>
      <header class="d-head case-head"><span class="case-no">${cs.no}</span><h1>${esc(subName(sub))}</h1><p class="sub">${own(company(cs.company_id)?.name)} · ${esc(catName(cat))}</p></header>
      <div class="split case"><div class="col"><section class="dc"><div class="row-head"><h2>ความคืบหน้า</h2><small>ต้องใช้ ${st.n} ฉบับ</small></div>
        <div class="progress" role="img" aria-label="ผ่าน ${st.ok} ยื่นแล้ว ${st.info} ต้องแก้ ${st.warn} จาก ${st.n} ฉบับ"><i class="ok" style="width:${w(st.ok)}%"></i><i class="info" style="width:${w(st.info)}%"></i><i class="warn" style="width:${w(st.warn)}%"></i></div>
        <div class="chips-row">${chip('ok', 'ผ่าน ' + st.ok)}${chip('info', 'ยื่นแล้ว ' + st.info)}${chip('warn', 'ต้องแก้ ' + st.warn)}${chip('off', 'ยังไม่ส่ง ' + (st.n - st.ok - st.info - st.warn))}</div></section>
        <section class="dc project"><div class="row-head"><h2>ข้อมูลโครงการ</h2><button type="button" class="link" data-act="project">แก้ไข</button></div><dl>${row('ประเภท', TYPE[cs.proj_type] ? `${TYPE[cs.proj_type][0]} · อายุ ${TYPE[cs.proj_type][1]} ปี` : 'ยังไม่ระบุ')}${row('เลขคำขอ อบก.', esc(cs.tgo_no) || 'ยังไม่ระบุ')}${row('หมดอายุ', end ? thai(end) : 'ยังไม่ระบุ')}</dl>${alert ? `<p class="red-note">${I.clock}${alert}</p>` : ''}</section>
        <section class="dc side-act" data-bar></section></div>
      <div class="col"><div class="seg" role="tablist">${[['docs', 'เอกสาร ' + st.n], ['conds', 'ข้อมูลเพิ่มเติม'], ['answers', 'การประสานงาน']].map(([k, t]) => `<button type="button" role="tab" aria-selected="${k === caseTab}" data-casetab="${k}">${t}</button>`).join('')}</div>
        <div class="col" role="tabpanel">${caseTab === 'docs' ? docList(cs, sub) : caseTab === 'conds' ? condList(cs) : answerList(cs, sub)}</div></div></div>`;
    bar(`<div><b class="big">พร้อมส่ง ${send.length} ฉบับ</b><small>${send.length ? 'แนบไฟล์แล้ว รอกดส่ง' : 'แนบไฟล์ก่อน จึงกดส่งได้'}</small></div><button type="button" class="b1" data-act="send"${send.length ? '' : ' disabled'}>${I.send}ส่งเอกสาร (${send.length})</button>`);
  }
  function docList(cs, sub) {
    const order = { req: 0, rec: 1, cond: 2, na: 3 }, label = { req: ['need', 'ต้องใช้'], rec: ['off', 'ควรมี'], cond: ['off', 'ใช้บางกรณี'], na: ['off', 'ไม่ต้องใช้'] };
    return `<p class="hint">กดป้ายสถานะของแต่ละฉบับ เพื่อดูรายละเอียดหรือเปลี่ยนสถานะ</p>` + sub.docs.map(doc => ({ doc, a: need(cs, doc), it: item(cs, doc) })).map(x => ({ ...x, st: x.it.status === SKIP ? 'na' : x.a.st })).sort((x, y) => order[x.st] - order[y.st]).map(({ doc, a, it, st }) => {
      const kind = KIND[it.status], na = st === 'na', files = it.files;
      const [c, t] = na ? label.na : kind ? [kind, it.status === REVIEW ? 'รอตรวจ' : it.status] : ready(cs, doc) ? ['off d-dot', 'พร้อมส่ง'] : it.status === WAIT || it.status === PREP ? ['off d-dot', it.status] : label[st];
      const line = it.status === FIX ? [it.due_date && `ส่งฉบับแก้ภายใน ${thai(it.due_date)}`, it.note && `หมายเหตุ: ${it.note}`].filter(Boolean).join(' · ') : files.length || na ? '' : `ใครทำ: ${doc.who} · ยังไม่มีไฟล์`;
      const up = extra => `<label class="attach${extra}">+ แนบไฟล์<input type="file" multiple accept=".pdf,image/jpeg,image/png,image/webp,.doc,.docx,.xls,.xlsx,.csv,.txt,.kml,.kmz,.zip" data-up="${doc.id}" aria-label="แนบไฟล์ ${esc(doc.name)}"></label>`;
      return `<article class="dc doc ${na ? 'na' : kind || ''}" id="doc-${doc.id}"><div class="doc-top"><span class="no">${docNo(cs, doc)}</span><button type="button" class="chip ${c}" data-doc="${doc.id}" aria-label="สถานะ ${t} กดเพื่อดูรายละเอียดหรือเปลี่ยน">${kind || /dot/.test(c) ? '<i></i>' : ''}${t}</button></div><h3>${esc(doc.name)}</h3>
        ${line ? `<p class="d-line">${esc(line)}</p>` : ''}${a.why && !kind ? `<p class="d-line">${esc(a.why)}</p>` : ''}${files.length ? `<div class="files">${files.map(f => `<a class="d-file" href="documents-file.php?id=${f.id}" target="_blank" rel="noopener">${I.file}<span translate="no">${esc(f.name)}</span></a>`).join('')}${na || [SENT, REVIEW, OK].includes(it.status) ? '' : up('')}</div>` : na || [SENT, REVIEW, OK].includes(it.status) ? '' : up(' wide')}</article>`;
    }).join('');
  }
  const condsFor = sub => D.conds.flatMap(g => g.items).filter(i => String(i.cats).split(',').map(x => x.trim()).some(t => t === sub.split('.')[0] || t === sub || sub.startsWith(t + '.')));
  function condList(cs) {
    const list = condsFor(cs.sub), more = (t, v) => v && v !== '–' ? `<p class="d-line"><b>${t}</b> <span translate="no">${esc(v)}</span></p>` : '';
    if (!list.length) return empty('เรื่องนี้ไม่มีคำถามเพิ่ม');
    return `<section class="dc"><p class="hint">ตอบแล้วระบบเพิ่มหรือตัดเอกสารในแท็บเอกสารให้เอง กดซ้ำเพื่อยกเลิกคำตอบ</p>${list.map(i => `<div class="cond"><p><b>${esc(i.id)}</b> ${esc(i.q)}</p>${VAGUE.includes(i.id) ? `<p class="d-line">กด "ใช่" ถ้า: ${esc(i.cond)}</p>` : ''}<div class="yn" role="group" aria-label="ข้อ ${esc(i.id)}">${[['y', 'ใช่'], ['n', 'ไม่ใช่']].map(([v, t]) => `<button type="button" data-cond="${esc(i.id)}" data-v="${v}" aria-pressed="${cs.conds[i.id] === v}">${t}</button>`).join('')}</div>${cs.conds[i.id] === hitBy(i) ? `<div class="then">${more('ต้องเตรียมเพิ่ม:', i.docs)}${more('ถามเพิ่ม:', i.ask)}${more('ต้องเปิดเรื่องอื่นเพิ่ม:', i.also)}</div>` : ''}</div>`).join('')}</section>`;
  }
  function answerList(cs, sub) {
    let n = 0;
    const html = (sub.q || '').split('\n').map(l => l.trim()).filter(Boolean).map(l => /^(A?\d+\.)/.test(l) ? `<label class="f" translate="no">${esc(l)}<textarea data-answer="q${n}" maxlength="5000" rows="2">${esc(cs.answers['q' + n++])}</textarea></label>` : `<h3 translate="no">${esc(l)}</h3>`).join('');
    return html ? `<section class="dc answers"><p class="hint">ถามลูกค้าแล้วพิมพ์คำตอบ ระบบบันทึกเมื่อออกจากช่อง</p>${html}</section>` : empty('เรื่องนี้ไม่มีข้อมูลที่ต้องถามเพิ่ม');
  }
  function projectForm(cs) {
    const d = sheet(sheetForm('ข้อมูลโครงการ', 'ใส่แล้วระบบคำนวณวันหมดอายุและวันต่ออายุให้', `<label class="f">ประเภทโครงการ<select name="proj_type">${option([['', 'ยังไม่ระบุ'], ['std', 'ประเภท 1–12 (อายุ 7 ปี ต่อได้ 1 ครั้ง)'], ['agri', 'ประเภท 13 เกษตร (7 ปี ต่อไม่จำกัด)'], ['forest', 'ประเภท 13 ป่าไม้ (10 ปี ต่อไม่จำกัด)'], ['t14', 'ประเภท 14 (10 ปี ต่อไม่จำกัด)']], cs.proj_type)}</select></label>
      <label class="f">รูปแบบโครงการ<select name="structure">${option([['', 'ตามเรื่องที่เลือก'], ['SB', 'เดี่ยว / ควบรวม'], ['POA', 'แบบแผนงาน (PoA)']], cs.structure)}</select></label>` + input('tgo_no', 'เลขคำขอ อบก. (ใส่เมื่อได้รับ)', cs.tgo_no, 'maxlength="60"')
      + dateInput('reg_date', 'วันที่ขึ้นทะเบียน', cs.reg_date) + dateInput('credit_start', 'วันเริ่มคิดเครดิต', cs.credit_start) + dateInput('credit_end', 'วันหมดอายุ (เว้นว่างให้ระบบคำนวณ)', cs.credit_end), 'บันทึก'));
    onSubmit(d, v => ({ action: 'project', case: cs.id, ...v }), () => { draw(true); appToast('บันทึกข้อมูลโครงการแล้ว'); });
  }
  function docForm(cs, doc) {
    const it = item(cs, doc), info = (k, v) => v && v !== '–' ? `<dt>${k}</dt><dd${k === 'ใครทำ' ? '' : ' translate="no"'}>${esc(v)}</dd>` : '';
    const d = sheet(sheetForm(esc(doc.name), docNo(cs, doc), `<dl class="wide-f">${info('แบบฟอร์ม', doc.code)}${info('ใครทำ', doc.who)}${info('ต้องส่งอะไร', doc.send)}${info('กำหนดเวลา', doc.life)}</dl>
      <label class="f">สถานะ<select name="status">${option(STATUS.map(s => [s, s]), it.status)}</select></label>` + dateInput('date', 'วันที่ของสถานะนี้', lastLog(it)?.log_date || today(), `max="${today()}"`)
      + `<div data-fix>${dateInput('due', 'ต้องส่งใหม่ภายใน', it.due_date)}</div>` + input('note', 'หมายเหตุ (ไม่บังคับ)', it.note, 'maxlength="500"')
      + (it.files.length ? `<div class="wide-f files-edit"><b>ไฟล์</b>${it.files.map(f => `<div><span>${esc(f.name)}</span><button type="button" data-delfile="${f.id}" aria-label="ลบไฟล์ ${esc(f.name)}">ลบ</button></div>`).join('')}</div>` : ''), 'บันทึก'));
    const f = d.querySelector('form').elements, fix = () => { d.querySelector('[data-fix]').hidden = f.status.value !== FIX; };
    fix();
    f.status.addEventListener('change', () => { fix(); f.date.value = f.status.value === it.status ? lastLog(it)?.log_date || today() : today(); f.date.dispatchEvent(new Event('change')); });
    d.addEventListener('click', async ev => {
      const b = ev.target.closest('[data-delfile]'); if (!b) return;
      if (b.dataset.sure) { if (await save({ action: 'file_delete', id: b.dataset.delfile }, 'ลบไฟล์แล้ว')) { b.parentElement.remove(); draw(true); } }
      else { b.dataset.sure = 1; b.textContent = 'ยืนยันลบ'; }
    });
    onSubmit(d, v => ({ action: 'status', case: cs.id, doc: doc.id, ...v }), () => { draw(true); appToast('บันทึกแล้ว'); });
  }
  let sentInfo = null;
  function sendSheet(cs) {
    const list = readyDocs(cs); if (!list.length) return;
    const d = sheet(`<div class="body"><i class="grip"></i><header><h2 id="sheet-title">ยืนยันส่ง ${list.length} ฉบับนี้?</h2><p>เลขเคส ${cs.no} · ${own(company(cs.company_id)?.name)}</p></header>
      <ol class="send-list">${list.map((doc, i) => { const it = item(cs, doc); return `<li><span>${i + 1}</span><div><small class="no">${docNo(cs, doc)}</small><b>${esc(doc.name)}${it.status === FIX ? ' (ฉบับแก้)' : ''}</b><small>${esc(it.files.map(f => f.name).join(', '))}</small></div></li>`; }).join('')}</ol>
      <p class="blue-note">${I.info}<span>กดแล้วสถานะจะเป็น "ยื่นแล้ว" และลงปฏิทินวันนี้ (${thai(today())}) ให้อัตโนมัติ</span></p>
      <div class="d-stack"><button type="button" class="b1" data-yes>ยืนยันส่ง ${list.length} ฉบับ</button><button type="button" class="b2" data-close>ยกเลิก</button></div></div>`);
    d.querySelector('[data-yes]').addEventListener('click', async ev => {
      ev.target.disabled = true;
      const j = await save({ action: 'send', case: cs.id, docs: list.map(x => x.id).join(',') });
      if (!j) { ev.target.disabled = false; return; }
      d.shut(); sentInfo = j.sent; filter = ''; query = ''; location.hash = 'tracking';
    });
  }

  // ---------- 3 Tracking ----------
  let filter = '', query = '';
  function drawTracking() {
    const all = touched().filter(r => ![NEW, SKIP].includes(r.it.status)), n = k => all.filter(r => KIND[r.it.status] === k).length;
    const stat = (k, v, t) => `<div class="${k}"><b>${v}</b><span>${t}</span></div>`;
    const f = (k, cls, t, v) => `<button type="button" class="${cls}" data-filter="${k}" aria-pressed="${filter === k}">${t} ${v}</button>`;
    $('screen').innerHTML = `<header class="d-head line-head"><h1>Tracking</h1><small>ทุกบริษัท · ${S.cases.length} เรื่อง</small></header>
      ${sentInfo ? `<div class="green-note" role="status">${I.done}<div><b>ส่งแล้ว ${sentInfo.n} ฉบับ · ${sentInfo.no}</b><span>${thai(sentInfo.at.slice(0, 10))} ${sentInfo.at.slice(11, 16)} · ลงปฏิทินแล้ว</span></div></div>` : ''}
      <div class="stats4">${stat('', S.cases.length, 'เรื่อง')}${stat('info', n('info'), 'ยื่นแล้ว')}${stat('warn', n('warn'), 'ต้องแก้')}${stat('ok', n('ok'), 'ผ่านแล้ว')}</div>
      <label class="d-search">${I.search}<input type="search" id="q" value="${esc(query)}" placeholder="ชื่อเอกสาร หรือเลข TV-…" aria-label="ค้นหาเอกสาร" autocomplete="off"></label>
      <div class="d-filters" role="group" aria-label="กรองสถานะ">${f('', '', 'ทั้งหมด', all.length)}${f('warn', 'warn', 'ต้องแก้', n('warn'))}${f('info', 'info', 'ยื่นแล้ว', n('info'))}${f('ok', 'ok', 'ผ่าน', n('ok'))}</div><div class="d-rows" id="rows"></div>`;
    trackRows(all);
  }
  function trackRows(all = touched().filter(r => ![NEW, SKIP].includes(r.it.status))) {
    const t = query.trim().toLowerCase();
    const rows = all.filter(r => (!filter || KIND[r.it.status] === filter) && (!t || [r.doc.name, docNo(r.cs, r.doc), r.cs.tgo_no, company(r.cs.company_id)?.name].join(' ').toLowerCase().includes(t)))
      .sort((a, b) => (KIND[a.it.status] === 'warn' ? 0 : 1) - (KIND[b.it.status] === 'warn' ? 0 : 1) || b.it.updated_at.localeCompare(a.it.updated_at));
    $('rows').innerHTML = rows.map(({ it, cs, doc }) => `<a class="dc d-row ${KIND[it.status] === 'warn' ? 'warn' : ''}" href="#case-${cs.no}/${doc.id}"><span class="doc-top"><span class="no">${docNo(cs, doc)}</span>${chip(KIND[it.status] || 'off', SHORT[it.status] || it.status)}</span><b>${esc(doc.name)}</b><small>${own(company(cs.company_id)?.name)} · ${it.status === FIX && it.due_date ? 'ส่งใหม่ภายใน ' + thaiShort(it.due_date) : thai(lastLog(it)?.log_date || it.updated_at.slice(0, 10))}</small></a>`).join('')
      || empty(all.length ? 'ไม่พบเอกสารที่ค้นหา' : 'ยังไม่มีเอกสาร เริ่มที่ยื่นเอกสาร แล้วแนบไฟล์', all.length ? '' : '<a class="b1" href="#submit">ยื่นเอกสาร</a>');
  }

  // ---------- 4 ปฏิทิน ----------
  let month = today().slice(0, 7), chosen = today();
  function drawCalendar() {
    const ev = events(), first = parse(month + '-01'), start = addDays(month + '-01', -first.getDay()), t = today(), days = first.getDay() + new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate() > 35 ? 42 : 35;
    const cells = Array.from({ length: days }, (_, i) => { const d = addDays(start, i), list = ev.filter(e => e.d === d), kinds = [...new Set(list.map(e => e.kind))].sort((a, b) => 'info warn ok red off'.indexOf(a) - 'info warn ok red off'.indexOf(b)); return `<button type="button" data-day="${d}" class="${d.slice(0, 7) !== month ? 'other' : ''}${d === t ? ' today' : ''}" aria-pressed="${d === chosen}" aria-label="${thai(d)} ${list.length} รายการ"><b>${Number(d.slice(8))}</b><span>${kinds.map(k => `<i class="${k}"></i>`).join('')}</span></button>`; }).join('');
    const legend = [['info', 'ยื่นแล้ว'], ['warn', 'ต้องแก้'], ['ok', 'ผ่านแล้ว'], ['red', 'หมดอายุ / ต่ออายุ'], ...(ev.some(e => e.kind === 'off') ? [['off', 'อื่นๆ']] : [])];
    const next = ev.find(e => e.kind === 'red' && e.d >= t && left(e.d) <= 90), list = ev.filter(e => e.d === chosen);
    $('screen').innerHTML = `<header class="d-head"><h1>ปฏิทิน</h1></header><div class="split cal-split"><section class="dc cal"><div class="cal-head"><button type="button" data-month="-1" aria-label="เดือนก่อน">${I.back}</button><h2 aria-live="polite">${MONTH[first.getMonth()]} ${first.getFullYear() + 543}</h2><button type="button" data-month="1" aria-label="เดือนถัดไป">${svg('<path d="m9 6 6 6-6 6"/>', 20)}</button></div>
      <div class="cal-grid"><em>อา</em><em>จ</em><em>อ</em><em>พ</em><em>พฤ</em><em>ศ</em><em>ส</em>${cells}</div><div class="legend">${legend.map(([k, x]) => `<span><i class="${k}"></i>${x}</span>`).join('')}</div></section>
      <div class="col">${next ? `<button type="button" class="big-event" data-ev="${next.i}"><span class="when"><b>${Number(next.d.slice(8))}</b>${M[next.d.slice(5, 7) - 1]}</span><span><b>${next.title}</b><small>${next.no} · ${leftText(left(next.d))}</small></span>${I.right}</button>` : ''}
      <div class="row-head day-head"><h2>${thai(chosen)}${chosen === t ? ' · วันนี้' : ''}</h2><small>${list.length ? 'กดเพื่อดูรายละเอียด' : ''}</small></div>
      ${list.map(e => `<button type="button" class="dc event" data-ev="${e.i}"><i class="${e.kind}"></i><span><b>${esc(e.title)}</b><small class="no">${e.no}</small></span>${I.right}</button>`).join('') || empty('ไม่มีรายการในวันนี้')}</div></div>`;
  }

  // ---------- 4.1 รายละเอียด ----------
  function detail(e) {
    const { cs, doc } = e, n = left(e.d), it = doc && item(cs, doc), kind = e.kind, dl = [], add = (k, v) => v && dl.push(`<dt>${k}</dt><dd>${v}</dd>`);
    if (doc) add('เลขเอกสาร', docNo(cs, doc));
    add('เลขเคส', cs.no); add('เลขคำขอ อบก.', esc(cs.tgo_no) || 'ยังไม่ระบุ'); add('บริษัท', own(company(cs.company_id)?.name));
    if (!doc) { add('เรื่อง', esc(subName(topic(cs.sub).sub))); add('หมดอายุ', endOf(cs) && thai(endOf(cs))); }
    if (e.why) add('หมายความว่า', esc(e.why));
    if (doc) { add('สถานะตอนนี้', it.status === e.status ? '' : esc(it.status)); add('หมายเหตุ', it.note && own(it.note)); add('ไฟล์', it.files.map(f => `<a href="documents-file.php?id=${f.id}" target="_blank" rel="noopener">${esc(f.name)}</a>`).join('<br>') || 'ยังไม่มีไฟล์'); }
    const due = doc && !e.due && it.status === FIX && e.status === FIX && it.due_date ? ` · ส่งฉบับแก้ภายใน ${thaiShort(it.due_date)} (${leftText(left(it.due_date))})` : '';
    sheet(`<div class="detail-head ${kind}"><i class="grip"></i><span class="chip"><i></i>${esc(e.status || (kind === 'red' ? 'หมดอายุ / ต่ออายุ' : 'ครบกำหนด'))}</span><h2 id="sheet-title">${esc(doc ? (e.due ? e.title : doc.name) : e.title)}</h2><p>${thai(e.d)} · ${leftText(n)}${due}</p></div>
      <div class="body"><dl>${dl.join('')}</dl>${it?.log.length ? `<div class="history"><h3>ประวัติสถานะ</h3><ol>${[...it.log].reverse().slice(0, 8).map(l => `<li><i class="${KIND[l.status] || 'off'}"></i><span>${thaiShort(l.log_date)}</span>${esc(l.status)}</li>`).join('')}</ol></div>` : ''}
      <div class="d-acts"><button type="button" class="b2" data-close>ปิด</button><a class="b1" data-close href="#case-${cs.no}${doc ? '/' + doc.id : ''}">เปิดแฟ้มเรื่องนี้</a></div></div>`, 'detail');
  }

  // ---------- 5 วันครบกำหนด ----------
  let showAll = false;
  function drawDeadlines() {
    const ev = events().filter(e => e.due), y = new Date().getFullYear();
    const row = e => { const n = left(e.d), cls = n < 0 ? 'past' : n <= 90 ? (e.last ? 'solid' : e.kind === 'red' || e.kind === 'warn' ? e.kind : '') : ''; return `<button type="button" class="dc deadline ${cls}" data-ev="${e.i}"><span class="when"><b>${Number(e.d.slice(8))}</b>${M[e.d.slice(5, 7) - 1]}${Number(e.d.slice(0, 4)) === y ? '' : ' ' + String(Number(e.d.slice(0, 4)) + 543).slice(2)}</span><span class="what"><b>${esc(e.title)}</b><small class="no">${e.no}</small></span><span class="left">${n > 90 ? n + ' วัน' : leftText(n)}</span></button>`; };
    const group = (t, cls, list) => list.length ? `<h2 class="group ${cls}">${t}</h2><div class="d-rows">${list.map(row).join('')}</div>` : '';
    const soon = ev.filter(e => left(e.d) >= 0 && left(e.d) <= 90), later = ev.filter(e => left(e.d) > 90), past = ev.filter(e => left(e.d) < 0).reverse();
    $('screen').innerHTML = `<header class="d-head"><h1>วันครบกำหนด</h1><p class="sub small">ระบบคำนวณจากข้อมูลโครงการ ตามกฎ อบก. (Guideline v7.0)</p></header><div class="seg" role="tablist"><button type="button" role="tab" data-all="" aria-selected="${!showAll}">ยังไม่ถึง</button><button type="button" role="tab" data-all="1" aria-selected="${showAll}">ทั้งหมด</button></div>
      ${group('ภายใน 90 วัน', 'red', soon)}${group('ถัดไป', '', later)}${showAll ? group('ผ่านมาแล้ว', '', past) : ''}${soon.length + later.length + (showAll ? past.length : 0) ? '' : empty('ยังไม่มีวันครบกำหนด เปิดแฟ้มเรื่อง แล้วใส่ประเภทโครงการและวันเริ่มคิดเครดิต ระบบจะคำนวณให้')}`;
  }

  // ---------- 6 บริษัท ----------
  let coQuery = '';
  function drawCompanies() {
    $('screen').innerHTML = `<header class="d-head line-head"><h1>บริษัท</h1><button type="button" class="b1" data-act="add-co">+ เพิ่มบริษัท</button></header>
      <label class="d-search">${I.search}<input type="search" id="cq" value="${esc(coQuery)}" placeholder="ชื่อบริษัท หรือเลขนิติบุคคล" aria-label="ค้นหาบริษัท" autocomplete="off"></label><p class="sub small" id="co-count"></p><div class="d-rows co-rows" id="rows"></div>`;
    companyRows();
  }
  function companyRows() {
    const due = events().filter(e => e.due && e.d >= today()), t = coQuery.trim().toLowerCase();
    const list = S.companies.filter(c => !t || (c.name + ' ' + c.tax).toLowerCase().includes(t)).map(c => ({ c, next: due.find(e => e.cs.company_id === c.id), cases: S.cases.filter(x => x.company_id === c.id) })).sort((a, b) => (a.next?.d || '9').localeCompare(b.next?.d || '9') || a.c.name.localeCompare(b.c.name, 'th'));
    $('co-count').textContent = `${list.length} บริษัท · เรียงตามงานที่ใกล้ครบกำหนด`;
    $('rows').innerHTML = list.map(({ c, next, cases }) => {
      const its = touched().filter(r => r.cs.company_id === c.id && r.it.status !== SKIP), n = s => its.filter(r => s.includes(r.it.status)).length, renew = cases.map(renewBy).filter(d => d && left(d) >= 0 && left(d) <= 90).sort()[0], started = its.some(r => r.it.status !== NEW);
      const target = next?.cs || cases[cases.length - 1], chips = [chip('off', cases.length + ' เรื่อง', false), n([FIX]) && chip('warn', 'ต้องแก้ ' + n([FIX]), false), n([SENT]) && chip('info', 'ยื่นแล้ว ' + n([SENT]), false), n([REVIEW]) && chip('info', 'รอตรวจ ' + n([REVIEW]), false), n([OK]) && chip('ok', 'ผ่าน ' + n([OK]), false), cases.length && !started && chip('off', 'ยังไม่เริ่ม', false)].filter(Boolean).join('');
      return `<a class="dc company${renew ? ' red' : ''}" href="${target ? '#case-' + target.no : '#submit'}" data-co="${c.id}"><span class="co-name"><b translate="no">${esc(c.name)}</b>${I.right}</span><small>${esc([c.kind, c.person && 'ผู้ประสานงาน: ' + c.person, c.phone].filter(Boolean).join(' · '))}</small><span class="chips-row">${chips}</span>${renew ? `<span class="red-note">ยื่นต่ออายุภายใน ${thai(renew)} · ${leftText(left(renew))}</span>` : next ? `<small>ครบกำหนดถัดไป: ${thai(next.d)}</small>` : ''}</a>`;
    }).join('') || empty(S.companies.length ? 'ไม่พบบริษัทที่ค้นหา' : 'ยังไม่มีบริษัท กด "+ เพิ่มบริษัท" เพื่อเริ่ม');
  }

  // ---------- เปลี่ยนหน้า ----------
  function bar(html) { $('bar').innerHTML = html; $('bar').hidden = false; document.querySelectorAll('[data-bar]').forEach(el => { el.innerHTML = html; }); }
  let where = '';
  const route = () => { let h = decodeURIComponent(location.hash.slice(1)) || 'submit', m = h.match(/^case-(TV-\d{4}-\d{4,})(?:\/([\d.]+))?$/); return m ? { view: 'case', no: m[1], doc: m[2] } : { view: ['submit', 'tracking', 'calendar', 'deadlines', 'companies'].includes(h) ? h : 'submit' }; };
  function draw(stay = false) {
    const r = route(), el = $('screen'), y = el.scrollTop, key = r.view + (r.no || '');
    $('bar').hidden = true;
    const cs = r.no && caseByNo(r.no);
    if (r.view === 'case' && !cs) el.innerHTML = empty('ไม่พบเรื่องนี้', '<a class="b1" href="#submit">กลับไปยื่นเอกสาร</a>');
    else ({ submit: drawSubmit, case: () => drawCase(cs), tracking: drawTracking, calendar: drawCalendar, deadlines: drawDeadlines, companies: drawCompanies })[r.view]();
    document.querySelectorAll('[data-tab]').forEach(a => { if (a.dataset.tab === (r.view === 'case' ? 'submit' : r.view)) { a.setAttribute('aria-current', 'page'); a.scrollIntoView({ block: 'nearest', inline: 'nearest' }); } else a.removeAttribute('aria-current'); });
    el.dataset.view = r.view;
    el.scrollTop = stay || key === where ? y : 0;
    where = key;
    if (r.doc && !stay) { const c = $('doc-' + r.doc); if (c) c.scrollIntoView({ block: 'center' }); }
  }
  addEventListener('hashchange', () => {
    document.querySelectorAll('dialog.d-sheet').forEach(d => d.shut());
    const r = route();
    if (r.view === 'case') { if (where !== 'case' + r.no || r.doc) caseTab = 'docs'; }
    if (r.view !== 'tracking') sentInfo = null;
    draw();
    $('screen').focus({ preventScroll: true });
  });

  document.addEventListener('click', async ev => {
    const b = ev.target.closest('button,a[data-co]'); if (!b || b.closest('dialog')) return;
    const d = b.dataset, r = route(), cs = r.no && caseByNo(r.no);
    if (d.co) { coId = d.co; return; }
    if (d.act === 'new-co') companyForm(null, j => { coId = String(j.id); draw(true); appToast('เพิ่มบริษัทแล้ว'); });
    else if (d.act === 'edit-co') companyForm(company(coId), () => { draw(true); appToast('บันทึกบริษัทแล้ว'); });
    else if (d.act === 'add-co') { location.hash = 'submit'; setTimeout(() => document.querySelector('[data-act=new-co]')?.click(), 60); }
    else if (d.act === 'open') {
      if (!coId) { appToast('กรุณาเลือกบริษัทก่อน'); $('co').focus(); return; }
      if (!picked.size) return appToast('กรุณาติ๊กอย่างน้อย 1 เรื่อง');
      const j = await save({ action: 'open', company: coId, subs: D.cats.flatMap(c => c.subs).map(s => s.id).filter(id => picked.has(id)).join(',') });
      if (!j) return;
      picked.clear(); openCats.clear(); location.hash = 'case-' + j.opened[0]; appToast(`เปิดเรื่องแล้ว ${j.opened.join(', ')}`);
    }
    else if (d.act === 'project') projectForm(cs);
    else if (d.act === 'send') sendSheet(cs);
    else if (d.cat) { openCats.has(d.cat) ? openCats.delete(d.cat) : openCats.add(d.cat); draw(true); document.querySelector(`[data-cat="${d.cat}"]`).focus({ preventScroll: true }); }
    else if (d.casetab) { caseTab = d.casetab; draw(true); document.querySelector(`[data-casetab="${d.casetab}"]`).focus({ preventScroll: true }); }
    else if (d.doc) docForm(cs, topic(cs.sub).sub.docs.find(x => x.id === d.doc));
    else if (d.cond) { if (await save({ action: 'cond', case: cs.id, key: d.cond, value: cs.conds[d.cond] === d.v ? '' : d.v })) draw(true); }
    else if (d.filter != null) { filter = d.filter; document.querySelectorAll('[data-filter]').forEach(x => x.setAttribute('aria-pressed', x === b)); trackRows(); }
    else if (d.month) { const m = parse(month + '-01'); m.setMonth(m.getMonth() + Number(d.month)); month = iso(m).slice(0, 7); chosen = month === today().slice(0, 7) ? today() : month + '-01'; draw(true); document.querySelector(`[data-month="${d.month}"]`).focus(); }
    else if (d.day) { chosen = d.day; month = chosen.slice(0, 7); draw(true); document.querySelector(`[data-day="${chosen}"]`).focus({ preventScroll: true }); }
    else if (d.ev) detail(EV[d.ev]);
    else if (d.all != null) { showAll = !!d.all; draw(true); }
  });
  document.addEventListener('change', async ev => {
    const el = ev.target, r = route(), cs = r.no && caseByNo(r.no);
    if (el.id === 'co') { coId = el.value; draw(true); $('co').focus(); }
    else if (el.closest('.tick')) { el.checked ? picked.add(el.value) : picked.delete(el.value); draw(true); document.querySelector(`.tick input[value="${el.value}"]`).focus({ preventScroll: true }); }
    else if (el.dataset.answer) { const k = el.dataset.answer, value = el.value; if (await save({ action: 'answer', case: cs.id, key: k, value }, 'บันทึกคำตอบแล้ว')) caseByNo(cs.no).answers[k] = value.trim(); }
    else if (el.dataset.up && el.files.length) {
      const big = [...el.files].find(f => f.size > 20 * 1024 * 1024);
      if (big) { appToast(`${big.name} ใหญ่เกิน 20 MB`); el.value = ''; return; }
      const f = new FormData(); f.append('action', 'upload'); f.append('case', cs.id); f.append('doc', el.dataset.up);
      for (const x of el.files) f.append('files[]', x);
      const n = el.files.length, box = el.parentElement; box.classList.add('busy'); box.firstChild.textContent = 'กำลังแนบไฟล์';
      const ok = await save(f, `แนบไฟล์แล้ว ${n} ไฟล์`); if (route().no === cs.no || !ok) draw(true);
    }
  });
  document.addEventListener('input', ev => { if (ev.target.id === 'q') { query = ev.target.value; trackRows(); } else if (ev.target.id === 'cq') { coQuery = ev.target.value; companyRows(); } });

  Promise.all([fetch(DOCS.data).then(r => r.json()), api()]).then(([data]) => { D = data; if (S.companies.length === 1) coId = S.companies[0].id; draw(); })
    .catch(err => { $('screen').innerHTML = err.setup ? empty('ยังไม่มีตารางของหน้าเอกสาร เปิด phpMyAdmin เลือกแท็บ Import แล้วเลือกไฟล์ <b>documents.sql</b> 1 ครั้ง จากนั้นโหลดหน้านี้ใหม่') : empty(esc(err.message)); });
})();
