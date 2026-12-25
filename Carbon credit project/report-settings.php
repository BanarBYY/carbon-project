<?php
require_once 'functions.php';
require_login();
$pageTitle = 'ตั้งค่าองค์กร';
$activeNav = 'report';
$hideNav = true;
require 'app-header.php';
?>
<main class="screen form-page">
  <form id="form" novalidate>
    <header><?= bell() ?><h1>ตั้งค่าองค์กร</h1><p>ข้อมูลนี้จะอยู่ในหน้าแรกของไฟล์ Excel</p></header>
    <label class="f">ชื่อองค์กร<input data-org="name" maxlength="100"></label>
    <label class="f">สถานที่<input data-org="site" maxlength="100"></label>
    <div class="two">
      <label class="f">เป้าหมายต่อปี (ตัน)<input data-org="target" type="number" min="0" step="any" inputmode="decimal"></label>
      <label class="f">จำนวนพนักงาน<input data-org="staff" type="number" min="0" step="1" inputmode="numeric"></label>
    </div>
    <div class="two">
      <label class="f">ปีฐาน (พ.ศ.)<input data-org="baseYear" type="number" min="2500" step="1" inputmode="numeric"></label>
      <label class="f">ยอดปล่อยปีฐาน<input data-org="base" type="number" min="0" step="any" inputmode="decimal"></label>
    </div>
    <label class="f wide-f">ผู้อนุมัติข้อมูล<input data-org="approver" maxlength="100"></label>
    <section class="rename">
      <h2>เปลี่ยนชื่อแผนก</h2>
      <p>ข้อมูลเดิมทั้งหมดจะย้ายไปอยู่ใต้ชื่อใหม่ ทั้งแดชบอร์ด รายการ และไฟล์ดาวน์โหลด ตัวเลขไม่เปลี่ยน</p>
      <label class="f">ชื่อปัจจุบัน<select id="old"></select></label>
      <label class="f">ชื่อใหม่<input id="new" maxlength="60"></label>
      <button type="button" class="btn" id="rename">เปลี่ยนชื่อ</button>
    </section>
    <div class="manage"><button type="button" class="btn" id="clear">ล้างรายการทั้งหมด</button></div>
    <p class="error" id="error" role="alert" hidden></p>
    <div class="form-end"><a class="btn" href="report.php">ยกเลิก</a><button class="btn btn-main">บันทึก</button></div>
  </form>
</main>
<script>const REPORT_USER = <?= json_encode((string) $_SESSION['user_id']) ?>;</script>
<script src="<?= asset('report-store.js') ?>"></script>
<script>
(() => {
  const $ = id => document.getElementById(id), R = REPORT, S = () => R.state;
  const inputs = [...document.querySelectorAll('[data-org]')];
  const fill = () => inputs.forEach(i => { i.value = S().org[i.dataset.org] || ''; });
  const drawDepartments = pick => { $('old').innerHTML = S().departments.filter(d => !d.off).map(d => `<option value="${d.id}"${d.id === pick ? ' selected' : ''}>${R.esc(d.name)}</option>`).join(''); };
  const fail = (text, el) => { $('error').textContent = text; $('error').hidden = !text; el?.focus(); };
  fill(); drawDepartments(); R.guard($('form'));

  $('rename').addEventListener('click', async () => {
    const d = R.department($('old').value), name = R.clean($('new').value);
    if (!d) return appToast('กรุณาเลือกแผนกที่ต้องการเปลี่ยนชื่อ');
    if (!name) { $('new').focus(); return appToast('กรุณาพิมพ์ชื่อใหม่'); }
    if (name === d.name) return appToast('ชื่อใหม่เหมือนชื่อปัจจุบัน');
    if (S().departments.some(x => x !== d && R.same(x.name, name))) return appToast('มีแผนกชื่อนี้อยู่แล้ว กรุณาใช้ชื่ออื่น');
    const n = R.count('dept', d), tons = S().records.filter(r => r.dept === d.id && R.scope(r.activity) !== 'T').reduce((t, r) => t + (R.tons(r) || 0), 0);
    if (!await R.ask(`เปลี่ยนชื่อ "${d.name}" เป็น "${name}" ใช่ไหม`, n ? `ข้อมูล ${n} รายการ รวม ${R.num(tons, 1)} ตัน จะแสดงเป็น "${name}" ทั้งหมด ตัวเลขเท่าเดิม` : 'แผนกนี้ยังไม่มีข้อมูลที่บันทึกไว้', 'เปลี่ยนชื่อ')) return;
    d.name = name; R.save(); drawDepartments(d.id); $('new').value = '';
    appToast('เปลี่ยนชื่อแผนกเรียบร้อยแล้ว');
  });
  $('clear').addEventListener('click', async () => {
    const n = S().records.length;
    if (!n) return appToast('ยังไม่มีรายการที่บันทึกไว้');
    if (!await R.ask('ล้างรายการทั้งหมดใช่ไหม', `${n} รายการจะหายไปและนำกลับมาไม่ได้`, 'ล้างทั้งหมด', true)) return;
    S().records = []; S().lastNo = 0; R.save(); appToast('ล้างรายการเรียบร้อยแล้ว');
  });
  $('form').addEventListener('submit', ev => {
    ev.preventDefault();
    const wrong = inputs.find(i => i.type === 'number' && !(Number(i.value) >= 0));
    if (wrong) return fail('ตัวเลขต้องไม่ติดลบ', wrong);
    inputs.forEach(i => { S().org[i.dataset.org] = i.type === 'number' ? Number(i.value) : R.clean(i.value); });
    if (!R.save()) return fail('บันทึกไม่สำเร็จ เบราว์เซอร์นี้ไม่อนุญาตให้เก็บข้อมูล');
    R.flash('บันทึกการตั้งค่าแล้ว');
    location.href = 'report.php';
  });
})();
</script>
<?php require 'app-footer.php'; ?>
