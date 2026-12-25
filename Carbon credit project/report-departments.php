<?php
require_once 'functions.php';
require_login();
$pageTitle = 'แผนกและกิจกรรม';
$activeNav = 'report';
$hideNav = true;
require 'app-header.php';
?>
<main class="screen form-page lists">
  <div class="form">
    <header><?= bell() ?><h1>แผนกและกิจกรรม</h1><p>ลบแล้วจะไม่ขึ้นให้เลือกตอนบันทึก แต่ข้อมูลที่เคยบันทึกยังอยู่ครบ ทั้งในระบบและใน Excel</p></header>
    <section>
      <h2>แผนก</h2>
      <form class="add" id="add-dept"><input name="name" maxlength="60" placeholder="ชื่อแผนกใหม่" aria-label="ชื่อแผนกใหม่"><button class="btn btn-main">เพิ่ม</button></form>
      <div id="departments"></div>
    </section>
    <section>
      <h2>กิจกรรม</h2>
      <form class="add" id="add-act"><input name="name" maxlength="60" placeholder="ชื่อกิจกรรม" aria-label="ชื่อกิจกรรมใหม่"><input name="unit" maxlength="15" placeholder="หน่วย" aria-label="หน่วย"><button class="btn btn-main">เพิ่ม</button></form>
      <div id="activities"></div>
    </section>
    <div class="form-end"><a class="btn" href="report.php">ปิด</a></div>
  </div>
</main>
<script>const REPORT_USER = <?= json_encode((string) $_SESSION['user_id']) ?>;</script>
<script src="<?= asset('report-store.js') ?>"></script>
<script>
(() => {
  const $ = id => document.getElementById(id), R = REPORT, S = R.state;
  const KIND = { dept: ['departments', 'แผนก'], activity: ['activities', 'กิจกรรม'] };
  function draw() {
    for (const [kind, [list]] of Object.entries(KIND)) {
      $(list).innerHTML = [...S[list]].sort((a, b) => !!a.off - !!b.off).map(x => `<div class="line${x.off ? ' off' : ''}"><div>${R.esc(x.name)}<small>${R.num(R.count(kind, x))} รายการ${x.off ? ' · ลบแล้ว ข้อมูลเดิมยังอยู่' : ''}</small></div><button type="button" class="btn" data-kind="${kind}" data-id="${x.id}" aria-label="${x.off ? 'นำกลับมาใช้' : 'ลบ'} ${R.esc(x.name)}">${x.off ? 'นำกลับมาใช้' : 'ลบ'}</button></div>`).join('');
    }
  }
  draw();
  document.addEventListener('click', async ev => {
    const b = ev.target.closest('[data-kind]'); if (!b) return;
    const [list, label] = KIND[b.dataset.kind], x = S[list].find(i => i.id === b.dataset.id);
    if (x.off) delete x.off;
    else {
      const n = R.count(b.dataset.kind, x);
      if (!await R.ask(`ลบ${label} "${x.name}" ใช่ไหม`, n ? `ข้อมูลเดิม ${n} รายการจะยังอยู่ครบ แต่จะเลือก${label}นี้ในรายการใหม่ไม่ได้` : 'ยังไม่มีข้อมูลที่บันทึกไว้', 'ลบ', true)) return;
      x.off = true;
    }
    R.save(); draw();
  });
  function add(form, kind, extra) {
    const f = form.elements, [list, label] = KIND[kind], name = R.clean(f.name.value), unit = extra ? R.clean(f.unit.value) : '';
    if (!name || (extra && !unit)) return appToast(extra ? 'กรุณาพิมพ์ชื่อกิจกรรมและหน่วย' : 'กรุณาพิมพ์ชื่อแผนก');
    const old = S[list].find(x => R.same(x.name, name));
    if (old && !old.off) return appToast(`มี${label} ${old.name} อยู่แล้ว`);
    if (old) delete old.off;
    else S[list].push({ id: 'u' + Date.now().toString(36), name, ...(extra ? { unit, ef: null, doc: '' } : { usual: [] }) });
    R.save(); form.reset(); draw(); appToast(`เพิ่ม${label} ${old ? old.name : name} แล้ว`);
  }
  $('add-dept').addEventListener('submit', ev => { ev.preventDefault(); add(ev.target, 'dept'); });
  $('add-act').addEventListener('submit', ev => { ev.preventDefault(); add(ev.target, 'activity', true); });
})();
</script>
<?php require 'app-footer.php'; ?>
