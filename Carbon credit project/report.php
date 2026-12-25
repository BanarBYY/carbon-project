<?php
require_once 'functions.php';
require_login();
$pageTitle = 'รายงาน';
$activeNav = 'report';
function pick($label, $class = '') {
    return '<button type="button" class="pick ' . $class . '" data-soon><span>' . e($label) . '</span>' . icon('down', 14) . '</button>';
}
require 'app-header.php';
?>
<main class="screen report">
  <header>
    <?= bell() ?>
    <h1>รายงาน</h1>
    <p class="muted">คาร์บอนฟุตพริ้นท์ขององค์กร และข้อมูลสำหรับขอคาร์บอนเครดิต</p>
    <label class="year">ปี <select class="pick" id="year"></select></label>
    <div class="cols"><a class="btn" href="report-departments.php">แผนกและกิจกรรม</a><a class="btn" href="report-settings.php">ตั้งค่าองค์กร</a></div>
  </header>

  <section class="hero">
    <div class="ring">
      <svg viewBox="0 0 116 116" width="116" height="116" aria-hidden="true"><circle cx="58" cy="58" r="52" pathLength="100"/><circle class="value" id="ring" cx="58" cy="58" r="52" pathLength="100" stroke-dasharray="0 100"/></svg>
      <div><b id="total">0</b><small>tCO₂e</small></div>
    </div>
    <div><p>ปล่อยสะสมปี <span class="y"></span></p><h2 id="target"></h2><p id="remain"></p><p id="staff-line">เฉลี่ย <span id="per-staff"></span> ตัน<br>ต่อพนักงาน 1 คน</p></div>
  </section>

  <section class="cols kpis">
    <div class="card"><p>ลดได้จากโครงการ</p><b><span id="reduced">0.0</span> ตัน</b><p>จะเป็นคาร์บอนเครดิตได้<br>เมื่อผู้ตรวจและ อบก.<br>รับรองแล้ว</p></div>
    <div class="card"><p>รายการที่มีหลักฐาน</p><b id="evidence">0%</b><p><span id="approved">0</span> จาก <span id="all">0</span> รายการ<br>อนุมัติแล้ว</p></div>
  </section>

  <section class="follow" id="follow">
    <div><strong>รายการที่ต้องติดตาม</strong><?= pick('', 'follow-month') ?></div>
    <div><span id="missing"></span><button type="button" class="btn" id="see" data-soon>ดูรายการ</button></div>
  </section>

  <a class="primary" href="report-record.php">+ บันทึกกิจกรรม</a>

  <section class="card stats">
    <h2>สถิติการปล่อยคาร์บอน</h2>
    <p class="total"><b>รวม <span id="year-total">0.0</span> ตัน</b> <span class="muted" id="year-range"></span></p>
    <div class="filters"><button type="button" class="btn" data-soon>เลือกวันที่</button><?= pick('ทุกเดือน') ?><?= pick('', 'y-pick') ?></div>
    <div class="back"><span>ย้อนหลัง</span><button type="button" class="btn" data-soon>7 วัน</button><button type="button" class="btn" data-soon>15 วัน</button><button type="button" class="btn" data-soon>30 วัน</button></div>
    <div class="chart" id="chart" role="img"></div>
    <p class="muted" id="chart-note"></p>
  </section>

  <section class="card"><h2>แยกตามแผนก</h2><div id="by-dept"></div></section>
  <section class="card"><h2>แยกตามที่มา</h2><div id="by-source"></div></section>

  <section class="card" id="records">
    <h2>รายการที่บันทึก <small class="muted"><span id="record-count">0</span> รายการ<span id="all-years" hidden> จากทุกปี</span></small></h2>
    <div class="cols grid">
      <select class="pick" id="f-year" aria-label="ปีของรายการ"></select>
      <select class="pick" id="f-month" aria-label="เดือนของรายการ"></select>
      <select class="pick" id="f-dept" aria-label="แผนก"></select>
      <select class="pick" id="f-status" aria-label="สถานะ"><option value="">ทุกสถานะ</option><option value="wait">รอตรวจสอบ</option><option value="noproof">ขาดหลักฐาน</option><option value="ok">อนุมัติแล้ว</option></select>
    </div>
    <input type="search" class="pick search" id="f-text" placeholder="ค้นหาเลขกำกับ แผนก กิจกรรม" aria-label="ค้นหารายการ" autocomplete="off">
    <div id="list"></div>
    <button type="button" class="btn wide" id="more" hidden>แสดงเพิ่ม</button>
  </section>

  <section class="card download">
    <h2>ดาวน์โหลดข้อมูล</h2>
    <p class="muted">ข้อมูลในไฟล์เป็นปัจจุบัน ณ เวลาที่กดดาวน์โหลด</p>
    <label class="field">ช่วงเวลา<select class="pick" id="d-period"><option value="year"></option><option value="date">เลือกวันที่เอง</option><option value="month">เลือกเดือนเอง</option><option value="all">ข้อมูลทั้งหมด</option></select></label>
    <div class="cols" id="d-dates" hidden>
      <?php foreach (['d-from' => 'ตั้งแต่วันที่', 'd-to' => 'ถึงวันที่'] as $id => $label): ?>
      <label class="field"><?= $label ?><span class="date"><input type="date" id="<?= $id ?>"><span></span><?= icon('down', 14) ?></span></label>
      <?php endforeach; ?>
    </div>
    <div class="cols" id="d-months" hidden>
      <label class="field">ตั้งแต่เดือน<select class="pick" id="d-month-from"></select></label>
      <label class="field">ถึงเดือน<select class="pick" id="d-month-to"></select></label>
    </div>
    <label class="field">แผนก<select class="pick" id="d-dept"></select></label>
    <label class="field">รายการที่ต้องการ<select class="pick" id="d-want"><option value="">ทุกรายการ</option><option value="ok">อนุมัติแล้ว</option><option value="wait">รอตรวจสอบ</option></select></label>
    <p id="found" role="status"></p>
    <button type="button" class="primary" id="excel">ดาวน์โหลด Excel</button>
    <p class="muted">มีหน้าสรุปและข้อมูลทั้งหมด เปิดอ่านหรือเสนอผู้บริหารได้ทันที</p>
    <button type="button" class="btn wide" id="csv">ดาวน์โหลดข้อมูลดิบ (CSV)</button>
    <p class="muted">มีเฉพาะตารางข้อมูล สำหรับนำเข้าโปรแกรมทำแดชบอร์ด</p>
  </section>
</main>
<script>const REPORT_USER = <?= json_encode((string) $_SESSION['user_id']) ?>;</script>
<script src="<?= asset('report-store.js') ?>"></script>
<script src="<?= asset('report-export.js') ?>"></script>
<script>
(() => {
  // ทุกตัวเลขในหน้านี้คิดจากรายการที่บันทึกไว้เท่านั้น
  const $ = id => document.getElementById(id), R = REPORT, S = R.state, esc = R.esc;
  const SOURCE = { 1: 'การปล่อยโดยตรง', 2: 'ไฟฟ้าที่ซื้อ', 3: 'ทางอ้อมอื่นๆ' };
  const now = R.today, thai = y => Number(y) + 543;
  const deptName = d => d.name + (d.off ? ' (ลบแล้ว)' : ''), hasProof = R.hasProof;
  let year = now().slice(0, 4), limit = 10;
  // เพิ่งบันทึกรายการของปีอื่น ให้เปิดปีนั้น
  if (location.hash === '#records' && S.records[0]) year = S.records[0].date.slice(0, 4);

  let listYear = year; // ปีของรายการด้านล่าง เปลี่ยนแยกจากปีของหน้าได้

  const yearRecords = () => S.records.filter(r => r.date.startsWith(year));

  // เติมตัวเลือกใหม่โดยคงค่าที่เลือกไว้
  function options(id, list, value = $(id).value) {
    $(id).innerHTML = list.map(([v, text]) => `<option value="${esc(v)}">${esc(text)}</option>`).join('');
    $(id).value = list.some(o => o[0] === value) ? value : list[0][0];
  }
  function drawYear() {
    const years = [...new Set([now().slice(0, 4), year, listYear, ...S.records.map(r => r.date.slice(0, 4))])].sort().reverse();
    $('year').innerHTML = years.map(y => `<option value="${y}"${y === year ? ' selected' : ''}>${thai(y)}</option>`).join('');
    options('f-year', years.map(y => [y, 'ปี ' + thai(y)]), listYear);
    document.querySelectorAll('.y').forEach(el => { el.textContent = thai(year); });
    document.querySelectorAll('.y-pick span').forEach(el => { el.textContent = 'ปี ' + thai(year); });
  }
  function drawSummary() {
    const list = yearRecords(), months = Array(12).fill(0), depts = {}, sources = {};
    let total = 0, reduced = 0;
    for (const r of list) {
      const tons = R.tons(r) || 0, scope = R.scope(r.activity);
      if (scope === 'T') { reduced += tons; continue; } // โครงการลดคาร์บอน ไม่นำไปหักจากยอดปล่อย
      total += tons;
      months[Number(r.date.slice(5, 7)) - 1] += tons;
      depts[r.dept] = (depts[r.dept] || 0) + tons;
      sources[scope] = (sources[scope] || 0) + tons;
    }
    const { target, staff } = S.org, over = target > 0 && total > target;
    $('total').textContent = R.num(total, total > 0 && total < 10 ? 2 : 0);
    $('target').innerHTML = target ? `เป้าหมายไม่เกิน<br>${R.num(target)} ตัน` : 'ยังไม่ได้ตั้ง<br>เป้าหมาย';
    $('remain').textContent = !target ? 'ตั้งได้ที่ปุ่มตั้งค่าองค์กร' : over ? `เกินเป้า ${R.num(total - target)} ตัน` : `เหลืออีก ${R.num(target - total)} ตัน`;
    $('staff-line').hidden = !staff;
    $('per-staff').textContent = staff ? R.num(total / staff, 2) : '';
    $('ring').setAttribute('stroke-dasharray', `${target ? Math.min(100, total / target * 100) : 0} 100`);
    $('ring').classList.toggle('over', over);
    $('reduced').textContent = R.num(reduced, 1);
    $('evidence').textContent = (list.length ? Math.floor(list.filter(hasProof).length / list.length * 100) : 0) + '%';
    $('all').textContent = R.num(list.length);
    $('approved').textContent = R.num(list.filter(r => r.ok).length);
    $('year-total').textContent = R.num(total, total > 0 && total < 10 ? 2 : 1);
    $('year-range').textContent = `1 ม.ค. ${thai(year)} – ${R.thaiDate(year === now().slice(0, 4) ? now() : year + '-12-31')}`;

    const month = now().slice(0, 7), missing = S.records.filter(r => r.date.startsWith(month) && !hasProof(r)).length;
    document.querySelector('.follow-month span').textContent = `${R.MONTHS[Number(month.slice(5)) - 1]} ${thai(month.slice(0, 4))}${missing ? ` (${missing})` : ''}`;
    $('missing').textContent = missing ? `${missing} รายการยังไม่ได้แนบหลักฐาน` : 'เดือนนี้ไม่มีรายการที่ต้องติดตาม';
    $('see').hidden = !missing;
    $('follow').classList.toggle('ok', !missing);

    drawChart(months, target / 12);
    drawBars('by-dept', Object.entries(depts).map(([id, v]) => [deptName(R.department(id)), v]), total);
    drawBars('by-source', Object.entries(sources).map(([k, v]) => [SOURCE[k], v]), total);
  }
  function drawChart(values, goal) {
    // พื้นที่แท่งสูง 184px ถ้ามีเดือนที่สูงมาก กราฟจะย่อลงให้พอดี
    const scale = Math.min(goal ? 150 / goal : Infinity, 172 / (Math.max(...values) || 1)), line = goal * scale, chart = $('chart');
    if (!chart.children.length) chart.innerHTML = R.MONTHS.map(m => `<div><i><b></b></i><span>${m}</span></div>`).join('');
    const label = v => v >= 1000 ? R.num(v / 1000, 1) + 'k' : R.num(v, v < 10 ? 1 : 0);
    [...chart.children].forEach((el, i) => {
      const v = values[i], h = v ? Math.max(2, v * scale) : 0, bar = el.firstChild;
      bar.style.height = h + 'px';
      bar.className = [goal && v > goal ? 'over' : '', h < 30 ? 'low' : ''].join(' ').trim();
      // เลื่อนตัวเลขลงถ้าเส้นเป้าหมายพาดทับ
      bar.style.paddingTop = (h >= 30 && line > h - 28 && line < h - 4 && line > 26 ? h - line + 6 : h < 30 ? 0 : 8) + 'px';
      bar.firstChild.textContent = v ? label(v) : '';
      el.title = `${R.MONTHS[i]} ${R.num(v, 1)} ตัน`;
    });
    chart.style.setProperty('--line', 20 + line + 'px');
    chart.classList.toggle('no-goal', !goal);
    chart.setAttribute('aria-label', 'การปล่อยคาร์บอนรายเดือน: ' + values.map((v, i) => `${R.MONTHS[i]} ${R.num(v, 1)} ตัน`).join(', '));
    $('chart-note').textContent = 'แต่ละแท่งคือ 1 เดือน นับตามวันที่ของกิจกรรม หน่วยเป็นตัน (tCO₂e)' + (goal ? ` เส้นประคือเป้าหมายเฉลี่ย ${R.num(goal, 1)} ตันต่อเดือน สีส้มคือเกินเป้า` : '') + (year === now().slice(0, 4) ? ' เดือนนี้ยังไม่จบเดือน' : '');
  }
  function drawBars(id, rows, sum) {
    rows = rows.filter(r => r[1] > 0).sort((a, b) => b[1] - a[1]);
    $(id).innerHTML = rows.map(([name, v]) => `<div class="bar"><span>${esc(name)}</span><span>${R.num(v, v < 1 ? 2 : 1)} ตัน (${R.num(v / sum * 100)}%)</span><i style="width:${v / rows[0][1] * 100}%"></i></div>`).join('') || '<p class="muted">ยังไม่มีข้อมูล</p>';
  }
  function drawFilters() {
    const used = new Set(S.records.map(r => r.dept)), depts = [['', 'ทุกแผนก'], ...S.departments.filter(d => !d.off || used.has(d.id)).map(d => [d.id, deptName(d)])];
    options('f-dept', depts); options('d-dept', depts);
    const count = Array(12).fill(0);
    S.records.forEach(r => { if (r.date.startsWith(listYear)) count[Number(r.date.slice(5, 7)) - 1]++; });
    options('f-month', [['', 'ทุกเดือน'], ...R.MONTHS.map((m, i) => [String(i + 1).padStart(2, '0'), m + (count[i] ? ` (${count[i]})` : '')])]);
    // ช่วงเดือนของไฟล์ดาวน์โหลด: ตั้งแต่เดือนแรกที่มีข้อมูลถึงเดือนนี้
    const first = S.records.reduce((m, r) => r.date < m ? r.date : m, now()).slice(0, 7), months = [];
    for (let [y, m] = now().split('-').map(Number); `${y}-${String(m).padStart(2, '0')}` >= first; m === 1 ? (y--, m = 12) : m--) months.push([`${y}-${String(m).padStart(2, '0')}`, `${R.MONTHS[m - 1]} ${y + 543}`]);
    options('d-month-from', months); options('d-month-to', months);
    $('d-period').options[0].textContent = 'ปี ' + thai(year);
  }
  function drawList() {
    const month = $('f-month').value, dept = $('f-dept').value, status = $('f-status').value, text = R.clean($('f-text').value).toLowerCase();
    // พิมพ์ค้นหา = หาจากทุกปีทุกเดือน แต่ยังกรองตามแผนกและสถานะ
    const list = S.records.filter(r => (text ? [r.id, R.department(r.dept).name, R.activity(r.activity).name, r.by, r.docNo, r.point, r.note].join(' ').toLowerCase().includes(text) : r.date.startsWith(month ? `${listYear}-${month}` : listYear))
      && (!dept || r.dept === dept) && (!status || (status === 'ok' ? r.ok : status === 'wait' ? !r.ok : !hasProof(r))))
      .sort((a, b) => b.date.localeCompare(a.date) || b.id.localeCompare(a.id));
    $('f-year').disabled = $('f-month').disabled = !!text;
    $('all-years').hidden = !text;
    $('record-count').textContent = R.num(list.length);
    $('more').hidden = list.length <= limit;
    $('list').innerHTML = list.slice(0, limit).map(r => {
      const a = R.activity(r.activity), t = R.tons(r), proof = hasProof(r);
      return `<article class="record"><div class="record-main"><div><p class="muted">เลขกำกับ <b>${r.id}</b></p>
        <h3>${esc(a.name)} <span class="status${r.ok ? ' ok' : ''}">${r.ok ? 'อนุมัติแล้ว' : 'รอตรวจสอบ'}</span>${proof ? '' : ' <span class="status">ขาดหลักฐาน</span>'}</h3>
        <p class="muted">${esc(deptName(R.department(r.dept)))} · ${R.thaiDate(r.date)}</p>
        <p class="muted">บันทึกโดย ${esc(r.by)}${r.ok ? `<br>อนุมัติโดย ${esc(r.okBy)} · ${R.thaiDate(r.okAt)}` : ''}${proof ? `<br>${esc(r.doc)} ${esc(r.docNo || r.file)}` : ''}</p></div>
        <div class="amount"><b>${R.qty(r.qty)} ${esc(a.unit)}</b><span class="muted">${t == null ? 'ยังไม่รวมในยอด' : (R.scope(a.id) === 'T' ? 'ลดได้ ' : '') + R.num(t, 2) + ' ตัน'}</span></div></div>
        <div class="actions">${r.ok ? '' : `<button type="button" class="btn" data-approve="${r.id}">อนุมัติ</button>`}<button type="button" class="btn" data-soon>แก้ไข</button><button type="button" class="btn" data-remove="${r.id}">ลบ</button></div></article>`;
    }).join('') || `<p class="muted none">${text || month || dept || status ? 'ไม่พบรายการตามที่เลือก' : `ยังไม่มีรายการในปี ${thai(listYear)} กด "+ บันทึกกิจกรรม" เพื่อเริ่มบันทึก`}</p>`;
  }

  // ---------- ดาวน์โหลด ----------
  function pickDownload() {
    const kind = $('d-period').value, dept = $('d-dept').value, want = $('d-want').value, monthText = m => `${R.MONTHS[m.slice(5, 7) - 1]} ${thai(m.slice(0, 4))}`;
    const [from, to] = kind === 'year' ? [year + '-01-01', year + '-12-31'] : kind === 'date' ? [$('d-from').value, $('d-to').value] : kind === 'month' ? [$('d-month-from').value + '-01', $('d-month-to').value + '-31'] : ['0', '9'];
    const error = !from || !to ? 'กรุณาเลือกวันที่ให้ครบ' : from > to ? 'ช่วงเริ่มต้นต้องไม่เกินช่วงสิ้นสุด' : '';
    const list = error ? [] : S.records.filter(r => r.date >= from && r.date <= to && (!dept || r.dept === dept) && (!want || !!r.ok === (want === 'ok'))).sort((a, b) => a.date.localeCompare(b.date) || a.id.localeCompare(b.id));
    const span = (a, b) => a === b ? a : `${a} – ${b}`;
    return { list, error, info: {
      period: error ? '' : kind === 'year' ? 'ปี ' + thai(year) : kind === 'all' ? 'ข้อมูลทั้งหมด' : kind === 'month' ? span(monthText(from), monthText(to)) : span(R.thaiDate(from), R.thaiDate(to)),
      file: kind === 'year' ? thai(year) : kind === 'all' ? 'all' : kind === 'month' ? `${from.slice(0, 7)}_${to.slice(0, 7)}` : `${from}_${to}`,
      year: kind === 'year' && !dept && !want ? year : '', dept: dept && deptName(R.department(dept)), want: want && $('d-want').selectedOptions[0].text } };
  }
  function drawDownload() {
    const kind = $('d-period').value;
    $('d-dates').hidden = kind !== 'date'; $('d-months').hidden = kind !== 'month';
    for (const id of ['d-from', 'd-to']) $(id).nextElementSibling.textContent = $(id).value ? R.thaiDate($(id).value) : 'เลือกวันที่';
    const { list, error, info } = pickDownload();
    $('found').textContent = error || `พบ ${R.num(list.length)} รายการ (${info.period})`;
    $('found').classList.toggle('error', !!error);
    if (!busy) $('excel').disabled = $('csv').disabled = !list.length;
  }
  let busy = false;
  async function download(kind) {
    const { list, info } = pickDownload(), button = $(kind), label = button.textContent;
    if (busy || !list.length) return;
    busy = true; button.disabled = true;
    if (kind === 'excel') button.textContent = 'กำลังเตรียมไฟล์';
    try { await REPORT_EXPORT[kind](list, info); appToast(`ดาวน์โหลด ${R.num(list.length)} รายการแล้ว`); }
    catch (err) { console.error(err); appToast('เตรียมไฟล์ไม่สำเร็จ กรุณาลองอีกครั้ง'); }
    button.textContent = label; busy = false; drawDownload();
  }
  $('d-from').value = now().slice(0, 8) + '01'; $('d-to').value = now();

  const drawAll = () => { drawYear(); drawSummary(); drawFilters(); drawList(); drawDownload(); };
  drawAll();
  R.onChange(drawAll);

  $('year').addEventListener('change', () => { year = listYear = $('year').value; limit = 10; $('f-month').value = ''; drawAll(); });
  $('f-year').addEventListener('change', () => { listYear = $('f-year').value; limit = 10; $('f-month').value = ''; drawFilters(); drawList(); });
  for (const id of ['f-month', 'f-dept', 'f-status', 'f-text']) $(id).addEventListener('input', () => { limit = 10; drawList(); });
  for (const id of ['d-period', 'd-dept', 'd-want', 'd-from', 'd-to', 'd-month-from', 'd-month-to']) $(id).addEventListener('change', drawDownload);
  for (const id of ['d-from', 'd-to']) $(id).addEventListener('click', () => { try { $(id).showPicker(); } catch { /* เบราว์เซอร์เก่าใช้ช่องเดิม */ } });
  $('excel').addEventListener('click', () => download('excel'));
  $('csv').addEventListener('click', () => download('csv'));
  $('more').addEventListener('click', () => { limit += 10; drawList(); });
  document.addEventListener('click', async ev => {
    const id = ev.target.closest('[data-remove]')?.dataset.remove; if (!id) return;
    const r = S.records.find(x => x.id === id), a = R.activity(r.activity);
    if (!await R.ask(`ลบรายการ ${id} ใช่ไหม`, `${a.name} ${R.qty(r.qty)} ${a.unit} วันที่ ${R.thaiDate(r.date)} ลบแล้วนำกลับมาไม่ได้`, 'ลบรายการ', true)) return;
    const before = S.records;
    S.records = S.records.filter(x => x.id !== id);
    const saved = R.save();
    if (!saved) S.records = before;
    drawAll(); appToast(saved ? 'ลบรายการแล้ว' : 'ลบไม่สำเร็จ เบราว์เซอร์นี้ไม่อนุญาตให้เก็บข้อมูล');
  });
  // อนุมัติ: ต้องมีหลักฐาน และผู้อนุมัติต้องไม่ใช่คนเดียวกับผู้บันทึก
  document.addEventListener('click', async ev => {
    const id = ev.target.closest('[data-approve]')?.dataset.approve; if (!id) return;
    const r = S.records.find(x => x.id === id), a = R.activity(r.activity), who = R.clean(S.org.approver || '');
    if (!hasProof(r)) return appToast('ต้องมีหลักฐานก่อนอนุมัติ');
    if (!who) return appToast('กรุณาระบุผู้อนุมัติที่ตั้งค่าองค์กรก่อน');
    if (R.same(who, r.by)) return appToast('ผู้อนุมัติต้องไม่ใช่ผู้บันทึก');
    if (!await R.ask(`อนุมัติรายการ ${id} ใช่ไหม`, `${a.name} ${R.qty(r.qty)} ${a.unit} วันที่ ${R.thaiDate(r.date)} อนุมัติในชื่อ ${who}`, 'อนุมัติ')) return;
    Object.assign(r, { ok: true, okBy: who, okAt: now() });
    const saved = R.save();
    if (!saved) { delete r.ok; delete r.okBy; delete r.okAt; }
    drawAll(); appToast(saved ? `อนุมัติ ${id} แล้ว` : 'อนุมัติไม่สำเร็จ เบราว์เซอร์นี้ไม่อนุญาตให้เก็บข้อมูล');
  });
  if (location.hash === '#records') $('records').scrollIntoView();
  addEventListener('load', () => R.showFlash());
})();
</script>
<?php require 'app-footer.php'; ?>
