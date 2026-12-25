<?php
require_once 'functions.php';
require_login();
$edit = isset($_GET['edit']);
$pageTitle = $edit ? 'แก้ไขรายการ' : 'บันทึกกิจกรรม';
$activeNav = 'report';
$hideNav = true;
require 'app-header.php';
?>
<main class="screen form-page">
  <form id="form" novalidate>
    <header><?= bell() ?><h1><?= $pageTitle ?></h1><p id="sub"><?= $edit ? '' : 'ระบบออกเลขกำกับเอกสารให้เมื่อบันทึก' ?></p></header>
    <label class="f">แผนก<select id="dept"></select></label>
    <label class="f">กิจกรรม<select id="act"></select></label>
    <label class="f">วันที่ของกิจกรรม<span class="date"><input type="date" id="date" required><span id="date-text"></span><?= icon('down', 14) ?></span></label>
    <label class="f"><span>ปริมาณ <span id="unit"></span></span><input id="qty" inputmode="decimal" autocomplete="off"></label>
    <p class="result" id="result" role="status"></p>
    <fieldset><legend>ได้ตัวเลขมาจาก</legend>
      <?php foreach (['meter' => 'วัดจากมิเตอร์', 'bill' => 'ใบเสร็จ/ใบแจ้งหนี้', 'est' => 'ประมาณการ'] as $k => $t): ?>
      <label class="pill-pick"><input type="radio" name="how" value="<?= $k ?>"<?= $k === 'bill' ? ' checked' : '' ?>><span><?= $t ?></span></label>
      <?php endforeach; ?>
    </fieldset>
    <label class="f">ประเภทหลักฐาน<input id="doc" maxlength="50"></label>
    <label class="f">เลขที่บนหลักฐาน<input id="doc-no" maxlength="60" placeholder="เช่น เลขที่ใบเสร็จ"></label>
    <label class="f">ไฟล์หลักฐาน<span class="file"><input type="file" id="file" accept="image/*,.pdf,.xlsx"><span id="file-text">เลือกไฟล์</span></span></label>
    <label class="f">จุดที่วัด หรือทะเบียนรถ<input id="point" maxlength="80"></label>
    <label class="f">ผู้บันทึก<input id="by" maxlength="60" autocomplete="name" value="<?= e($_SESSION['user_name'] ?? '') ?>"></label>
    <label class="f">หมายเหตุ (ไม่บังคับ)<input id="note" maxlength="200"></label>
    <p class="error" id="error" role="alert" hidden></p>
    <div class="form-end"><a class="btn" id="cancel" href="report.php">ยกเลิก</a><button class="btn btn-main">บันทึก</button></div>
  </form>
</main>
<script>const REPORT_USER = <?= json_encode((string) $_SESSION['user_id']) ?>;</script>
<script src="<?= asset('report-store.js') ?>"></script>
<script>
(() => {
  const $ = id => document.getElementById(id), R = REPORT, S = R.state;
  // แก้ไขรายการเดิม: เปิดด้วย report-record.php?edit=เลขกำกับ
  const editId = new URLSearchParams(location.search).get('edit'), old = editId && S.records.find(r => r.id === editId);
  if (editId != null && !old) { R.flash('ไม่พบรายการนี้ อาจถูกลบไปแล้ว'); location.replace('report.php'); return; }
  const back = 'report.php#records' + (old ? '=' + old.id : '');
  const live = S.departments.filter(d => !d.off || d.id === old?.dept);
  const option = x => `<option value="${x.id}">${R.esc(x.name)}</option>`;
  let autoDoc = '';
  const qty = () => Number($('qty').value.replace(/,/g, ''));

  function drawActivities() {
    const now = $('act').value, all = S.activities.filter(a => !a.off || a.id === old?.activity), usual = R.department($('dept').value)?.usual || [];
    const mine = all.filter(a => usual.includes(a.id)), rest = all.filter(a => !usual.includes(a.id));
    $('act').innerHTML = (mine.length ? `<optgroup label="ที่แผนกนี้มักบันทึก">${mine.map(option).join('')}</optgroup>` : '')
      + (rest.length ? `<optgroup label="${mine.length ? 'กิจกรรมอื่น' : 'กิจกรรม'}">${rest.map(option).join('')}</optgroup>` : '');
    if (mine.some(a => a.id === now)) $('act').value = now;
    drawResult();
  }
  function drawResult() {
    const a = R.activity($('act').value);
    $('unit').textContent = a ? `(${a.unit})` : '';
    if ($('doc').value === autoDoc) $('doc').value = autoDoc = a?.doc || '';
    $('result').innerHTML = !a || a.ef == null ? 'บันทึกปริมาณไว้ได้ก่อน ทีมที่ปรึกษาจะใส่ค่าคำนวณคาร์บอนให้ภายหลัง'
      : `${a.id === 'sol' ? 'ลดได้ประมาณ' : 'ปล่อยประมาณ'} <b>${R.num((qty() || 0) * a.ef / 1000, 3)} ตัน</b> (tCO₂e)`;
  }
  const drawDate = () => { $('date-text').textContent = $('date').value ? R.thaiDate($('date').value) : 'เลือกวันที่'; };

  R.guard($('form'));
  $('dept').innerHTML = live.map(option).join('');
  $('date').max = $('date').value = R.today();
  if (old) {
    $('sub').textContent = `เลขกำกับ ${old.id}` + (old.ok ? ' · อนุมัติแล้ว ถ้าบันทึกการแก้ไขต้องอนุมัติใหม่' : '');
    $('cancel').href = back;
    $('dept').value = old.dept; $('date').value = old.date; $('qty').value = R.qty(old.qty);
    drawActivities(); $('act').value = old.activity;
    for (const [id, v] of [['doc', old.doc], ['doc-no', old.docNo], ['point', old.point], ['by', old.by], ['note', old.note]]) $(id).value = v || '';
    if (old.doc === R.activity(old.activity)?.doc) autoDoc = old.doc;
    document.querySelector(`[name=how][value="${old.how}"]`)?.click();
    if (old.file) { $('file-text').textContent = old.file; $('file-text').classList.add('has'); }
    drawDate(); drawResult();
  } else { drawDate(); drawActivities(); }

  $('dept').addEventListener('change', drawActivities);
  $('act').addEventListener('change', drawResult);
  $('qty').addEventListener('input', drawResult);
  $('qty').addEventListener('blur', () => { if (qty() > 0) $('qty').value = R.qty(qty()); });
  $('date').addEventListener('change', drawDate);
  $('date').addEventListener('click', () => { try { $('date').showPicker(); } catch { /* เบราว์เซอร์เก่าใช้ช่องเดิม */ } });
  $('file').addEventListener('change', () => { $('file-text').textContent = $('file').files[0]?.name || old?.file || 'เลือกไฟล์'; $('file-text').classList.toggle('has', !!($('file').files[0] || old?.file)); });

  $('form').addEventListener('submit', ev => {
    ev.preventDefault();
    const v = id => R.clean($(id).value);
    const r = { dept: $('dept').value, activity: $('act').value, date: $('date').value, qty: qty(), how: document.querySelector('[name=how]:checked').value,
      doc: v('doc'), docNo: v('doc-no'), file: $('file').files[0]?.name || old?.file || '', point: v('point'), by: v('by'), note: v('note'), at: R.today() };
    const bad = !r.dept ? ['dept', 'ยังไม่มีแผนก กรุณาเพิ่มที่หน้าแผนกและกิจกรรมก่อน']
      : !r.activity ? ['act', 'ยังไม่มีกิจกรรม กรุณาเพิ่มที่หน้าแผนกและกิจกรรมก่อน']
      : !r.date ? ['date', 'กรุณาเลือกวันที่ของกิจกรรม']
      : r.date > R.today() ? ['date', 'วันที่ต้องไม่เกินวันนี้']
      : !(r.qty > 0) ? ['qty', 'กรุณาระบุปริมาณเป็นตัวเลขที่มากกว่า 0']
      : !r.by ? ['by', 'กรุณาระบุชื่อผู้บันทึก']
      : S.records.some(x => x.id !== old?.id && x.dept === r.dept && x.activity === r.activity && x.date === r.date && x.point === r.point && (x.qty === r.qty || (x.docNo && x.docNo === r.docNo))) ? ['qty', 'มีรายการเดียวกันนี้อยู่แล้ว กรุณาตรวจสอบเพื่อไม่ให้นับซ้ำ'] : null;
    $('error').hidden = !bad;
    if (bad) { $('error').textContent = bad[1]; $(bad[0]).focus(); return; }
    if (old) {
      // เลขกำกับและวันที่บันทึกคงเดิม รายการที่อนุมัติแล้วกลับไปรอตรวจสอบ
      const i = S.records.findIndex(x => x.id === old.id), before = S.records[i];
      const fail = text => { $('error').textContent = text; $('error').hidden = false; };
      if (i < 0) return fail('ไม่พบรายการนี้ อาจถูกลบไปแล้ว');
      S.records[i] = { ...r, id: old.id, at: before.at };
      if (!R.save()) { S.records[i] = before; return fail('บันทึกไม่สำเร็จ เบราว์เซอร์นี้ไม่อนุญาตให้เก็บข้อมูล'); }
      R.flash(`แก้ไข ${old.id} เรียบร้อยแล้ว`);
      location.href = back;
      return;
    }
    r.id = `CF-${Number(r.date.slice(0, 4)) + 543}-${String(++S.lastNo).padStart(4, '0')}`;
    S.records.unshift(r);
    if (!R.save()) { S.records.shift(); S.lastNo--; $('error').textContent = 'บันทึกไม่สำเร็จ เบราว์เซอร์นี้ไม่อนุญาตให้เก็บข้อมูล'; $('error').hidden = false; return; }
    R.flash(`บันทึก ${r.id} เรียบร้อยแล้ว`);
    location.href = 'report.php#records';
  });
})();
</script>
<?php require 'app-footer.php'; ?>
