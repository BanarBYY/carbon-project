<?php
require_once 'functions.php';
require_login();
$pageTitle = 'รายงาน';
$activeNav = 'report';
// ---- ข้อมูลตัวอย่างทั้งหมดตามดีไซน์ ยังไม่ได้เชื่อมฐานข้อมูล ----
$months = ['ม.ค.' => 65, 'ก.พ.' => 53, 'มี.ค.' => 55, 'เม.ย.' => 57, 'พ.ค.' => 64, 'มิ.ย.' => 54, 'ก.ค.' => 66, 'ส.ค.' => 58, 'ก.ย.' => 54, 'ต.ค.' => 65, 'พ.ย.' => 53, 'ธ.ค.' => 41];
$breakdowns = [
    'แยกตามแผนก' => [['ฝ่ายผลิต', '362.6', 53], ['อาคารและซ่อมบำรุง', '217.8', 32], ['ขนส่ง', '90.6', 13], ['ฝ่ายขาย', '13.6', 2]],
    'แยกตามที่มา' => [['ไฟฟ้าที่ซื้อ', '552.3', 81], ['การปล่อยโดยตรง', '127.0', 19], ['ทางอ้อมอื่นๆ', '5.3', 1]],
];
$records = [
    ['CF-2569-0323', 'แก๊สโซฮอล์ 91/95 (E10)', 'ฝ่ายขาย', '23 ธ.ค. 2569', 'ใบเสร็จน้ำมัน E10-2312', '137 ลิตร', '0.28 ตัน'],
    ['CF-2569-0322', 'ดีเซล B7 (รถ)', 'ขนส่ง', '22 ธ.ค. 2569', 'ใบเสร็จน้ำมัน B7-2212', '502 ลิตร', '1.28 ตัน'],
    ['CF-2569-0320', 'ไฟฟ้าจากโซลาร์ที่ใช้เอง', 'อาคารและซ่อมบำรุง', '18 ธ.ค. 2569', 'บันทึกมิเตอร์ SOL-1812', '2,325 kWh', 'ลดได้ 1.09 ตัน'],
    ['CF-2569-0319', 'ไฟฟ้าที่ซื้อ', 'อาคารและซ่อมบำรุง', '18 ธ.ค. 2569', 'ใบแจ้งค่าไฟฟ้า ELE-1812', '7,908 kWh', '3.76 ตัน'],
];
function pick($label, $class = '') {
    return '<button type="button" class="pick ' . $class . '" data-soon><span>' . e($label) . '</span>' . icon('down', 14) . '</button>';
}
require 'app-header.php';
?>
<main class="screen report">
  <header>
    <h1>รายงาน</h1>
    <p class="muted">คาร์บอนฟุตพริ้นท์ขององค์กร และข้อมูลสำหรับขอคาร์บอนเครดิต</p>
    <div class="year">ปี <?= pick('2569') ?></div>
    <div class="cols"><button type="button" class="btn" data-soon>แผนกและกิจกรรม</button><button type="button" class="btn" data-soon>ตั้งค่าองค์กร</button></div>
  </header>
  <p class="muted">ข้อมูลทั้งหมดในหน้านี้เป็นตัวอย่าง</p>

  <section class="hero">
    <div class="ring">
      <svg viewBox="0 0 116 116" width="116" height="116" aria-hidden="true"><circle cx="58" cy="58" r="52" pathLength="100"/><circle class="value" cx="58" cy="58" r="52" pathLength="100" stroke-dasharray="95 100"/></svg>
      <div><b>685</b><small>tCO₂e</small></div>
    </div>
    <div><p>ปล่อยสะสมปี 2569</p><h2>เป้าหมายไม่เกิน<br>720 ตัน</h2><p>เหลืออีก 35 ตัน</p><p>เฉลี่ย 3.80 ตัน<br>ต่อพนักงาน 1 คน</p></div>
  </section>

  <section class="cols kpis">
    <div class="card"><p>ลดได้จากโครงการ</p><b>35.2 ตัน</b><p>จะเป็นคาร์บอนเครดิตได้<br>เมื่อผู้ตรวจและ อบก.<br>รับรองแล้ว</p></div>
    <div class="card"><p>รายการที่มีหลักฐาน</p><b>99%</b><p>276 จาก 317 รายการ<br>อนุมัติแล้ว</p></div>
  </section>

  <section class="follow">
    <div><strong>รายการที่ต้องติดตาม</strong><?= pick('ธ.ค. 2569 (1)') ?></div>
    <div><span>1 รายการยังไม่ได้แนบหลักฐาน</span><button type="button" class="btn" data-soon>ดูรายการ</button></div>
  </section>

  <button type="button" class="primary" data-soon>+ บันทึกกิจกรรม</button>

  <section class="card stats">
    <h2>สถิติการปล่อยคาร์บอน</h2>
    <p class="total"><b>รวม 684.6 ตัน</b> <span class="muted">1 ม.ค. 2569 – 23 ธ.ค. 2569</span></p>
    <div class="filters"><button type="button" class="btn" data-soon>เลือกวันที่</button><?= pick('ทุกเดือน') ?><?= pick('ปี 2569') ?></div>
    <div class="back"><span>ย้อนหลัง</span><button type="button" class="btn" data-soon>7 วัน</button><button type="button" class="btn" data-soon>15 วัน</button><button type="button" class="btn" data-soon>30 วัน</button></div>
    <div class="chart" role="img" aria-label="กราฟการปล่อยคาร์บอนรายเดือน หน่วยตัน">
      <?php foreach ($months as $m => $v): ?><div><i style="height:<?= $v * 2.5 ?>px"<?= $v > 60 ? ' class="over"' : '' ?>><?= $v ?></i><span><?= $m ?></span></div><?php endforeach; ?>
    </div>
    <p class="muted">แต่ละแท่งคือ 1 เดือน นับตามวันที่ของกิจกรรม หน่วยเป็นตัน (tCO₂e) เส้นประคือเป้าหมายเฉลี่ย 60.0 ตันต่อเดือน สีส้มคือเกินเป้า เดือนนี้ยังไม่จบเดือน</p>
  </section>

  <?php foreach ($breakdowns as $title => $rows): $max = max(array_map(fn($r) => (float) $r[1], $rows)); ?>
  <section class="card">
    <h2><?= $title ?></h2>
    <?php foreach ($rows as [$name, $ton, $pct]): ?>
    <div class="bar"><span><?= $name ?></span><span><?= $ton ?> ตัน (<?= $pct ?>%)</span><i style="width:<?= round($ton / $max * 100, 1) ?>%"></i></div>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>

  <section class="card">
    <h2>รายการที่บันทึก <small class="muted">21 รายการ</small></h2>
    <div class="cols grid"><?= pick('ปี 2569') ?><?= pick('ธ.ค. (21)') ?><?= pick('ทุกแผนก') ?><?= pick('ทุกสถานะ') ?></div>
    <button type="button" class="pick search" data-soon><span class="muted">ค้นหาเลขกำกับ แผนก กิจกรรม</span></button>
    <?php foreach ($records as [$id, $name, $dept, $date, $evidence, $amount, $ton]): ?>
    <article class="record">
      <div class="record-main">
        <div>
          <p class="muted">เลขกำกับ <b><?= $id ?></b></p>
          <h3><?= $name ?> <span class="status">รอตรวจสอบ</span></h3>
          <p class="muted"><?= $dept ?> · <?= $date ?></p>
          <p class="muted">บันทึกโดย ธุรการ <?= $dept ?><br><?= $evidence ?></p>
        </div>
        <div class="amount"><b><?= $amount ?></b><span class="muted"><?= $ton ?></span></div>
      </div>
      <div class="actions"><button type="button" class="btn" data-soon>อนุมัติ</button><button type="button" class="btn" data-soon>แก้ไข</button><button type="button" class="btn" data-soon>ลบ</button></div>
    </article>
    <?php endforeach; ?>
    <button type="button" class="btn wide" data-soon>แสดงเพิ่ม</button>
  </section>

  <section class="card download">
    <h2>ดาวน์โหลดข้อมูล</h2>
    <p class="muted">ข้อมูลในไฟล์เป็นปัจจุบัน ณ เวลาที่กดดาวน์โหลด</p>
    <div class="field">ช่วงเวลา<?= pick('ปี 2569') ?></div>
    <div class="field">แผนก<?= pick('ทุกแผนก') ?></div>
    <div class="field">รายการที่ต้องการ<?= pick('ทุกรายการ') ?></div>
    <p>พบ 317 รายการ (ปี 2569)</p>
    <button type="button" class="primary" data-soon>ดาวน์โหลด Excel</button>
    <p class="muted">มีหน้าสรุปและข้อมูลทั้งหมด เปิดอ่านหรือเสนอผู้บริหารได้ทันที</p>
    <button type="button" class="btn wide" data-soon>ดาวน์โหลดข้อมูลดิบ (CSV)</button>
    <p class="muted">มีเฉพาะตารางข้อมูล สำหรับนำเข้าโปรแกรมทำแดชบอร์ด</p>
  </section>
</main>
<?php require 'app-footer.php'; ?>
