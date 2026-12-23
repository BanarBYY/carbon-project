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
    <div class="card"><p>รายการที่มีหลักฐาน</p><b id="evidence">0%</b><p>0 จาก <span id="all">0</span> รายการ<br>อนุมัติแล้ว</p></div>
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
    <h2>รายการที่บันทึก <small class="muted"><span id="record-count">0</span> รายการ</small></h2>
    <div class="cols grid"><?= pick('', 'y-pick') ?><?= pick('ทุกเดือน') ?><?= pick('ทุกแผนก') ?><?= pick('ทุกสถานะ') ?></div>
    <button type="button" class="pick search" data-soon><span class="muted">ค้นหาเลขกำกับ แผนก กิจกรรม</span></button>
    <div id="list"></div>
    <button type="button" class="btn wide" id="more" hidden>แสดงเพิ่ม</button>
  </section>

  <section class="card download">
    <h2>ดาวน์โหลดข้อมูล</h2>
    <p class="muted">ข้อมูลในไฟล์เป็นปัจจุบัน ณ เวลาที่กดดาวน์โหลด</p>
    <div class="field">ช่วงเวลา<?= pick('', 'y-pick') ?></div>
    <div class="field">แผนก<?= pick('ทุกแผนก') ?></div>
    <div class="field">รายการที่ต้องการ<?= pick('ทุกรายการ') ?></div>
    <p>พบ <span id="found">0</span> รายการ (ปี <span class="y"></span>)</p>
    <button type="button" class="primary" data-soon>ดาวน์โหลด Excel</button>
    <p class="muted">มีหน้าสรุปและข้อมูลทั้งหมด เปิดอ่านหรือเสนอผู้บริหารได้ทันที</p>
    <button type="button" class="btn wide" data-soon>ดาวน์โหลดข้อมูลดิบ (CSV)</button>
    <p class="muted">มีเฉพาะตารางข้อมูล สำหรับนำเข้าโปรแกรมทำแดชบอร์ด</p>
  </section>
</main>
<script>const REPORT_USER = <?= json_encode((string) $_SESSION['user_id']) ?>;</script>
<script src="report-store.js"></script>
<script>
(() => {
  // ทุกตัวเลขในหน้านี้คิดจากรายการที่บันทึกไว้เท่านั้น
  const $ = id => document.getElementById(id), R = REPORT, S = R.state, esc = R.esc;
  const SOURCE = { 1: 'การปล่อยโดยตรง', 2: 'ไฟฟ้าที่ซื้อ', 3: 'ทางอ้อมอื่นๆ' };
  const now = R.today, thai = y => Number(y) + 543;
  const deptName = d => d.name + (d.off ? ' (ลบแล้ว)' : ''), hasProof = r => !!(r.docNo || r.file);
  let year = now().slice(0, 4), limit = 10;
  // เพิ่งบันทึกรายการของปีอื่น ให้เปิดปีนั้น
  if (location.hash === '#records' && S.records[0]) year = S.records[0].date.slice(0, 4);

  const yearRecords = () => S.records.filter(r => r.date.startsWith(year));

  function drawYear() {
    const years = [...new Set([now().slice(0, 4), year, ...S.records.map(r => r.date.slice(0, 4))])].sort().reverse();
    $('year').innerHTML = years.map(y => `<option value="${y}"${y === year ? ' selected' : ''}>${thai(y)}</option>`).join('');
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
    $('all').textContent = $('found').textContent = $('record-count').textContent = R.num(list.length);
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
  function drawList() {
    const list = yearRecords().sort((a, b) => b.date.localeCompare(a.date) || b.id.localeCompare(a.id));
    $('more').hidden = list.length <= limit;
    $('list').innerHTML = list.slice(0, limit).map(r => {
      const a = R.activity(r.activity), t = R.tons(r), proof = hasProof(r);
      return `<article class="record"><div class="record-main"><div><p class="muted">เลขกำกับ <b>${r.id}</b></p>
        <h3>${esc(a.name)} <span class="status">รอตรวจสอบ</span>${proof ? '' : ' <span class="status">ขาดหลักฐาน</span>'}</h3>
        <p class="muted">${esc(deptName(R.department(r.dept)))} · ${R.thaiDate(r.date)}</p>
        <p class="muted">บันทึกโดย ${esc(r.by)}${proof ? `<br>${esc(r.doc)} ${esc(r.docNo || r.file)}` : ''}</p></div>
        <div class="amount"><b>${R.qty(r.qty)} ${esc(a.unit)}</b><span class="muted">${t == null ? 'ยังไม่รวมในยอด' : (R.scope(a.id) === 'T' ? 'ลดได้ ' : '') + R.num(t, 2) + ' ตัน'}</span></div></div>
        <div class="actions"><button type="button" class="btn" data-soon>อนุมัติ</button><button type="button" class="btn" data-soon>แก้ไข</button><button type="button" class="btn" data-remove="${r.id}">ลบ</button></div></article>`;
    }).join('') || `<p class="muted none">ยังไม่มีรายการในปี ${thai(year)} กด "+ บันทึกกิจกรรม" เพื่อเริ่มบันทึก</p>`;
  }
  const drawAll = () => { drawYear(); drawSummary(); drawList(); };
  drawAll();
  R.onChange(drawAll);

  $('year').addEventListener('change', () => { year = $('year').value; limit = 10; drawAll(); });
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
  if (location.hash === '#records') $('records').scrollIntoView();
  addEventListener('load', () => R.showFlash());
})();
</script>
<?php require 'app-footer.php'; ?>
