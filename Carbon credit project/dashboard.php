<?php
require_once 'functions.php';
require_login();
$pageTitle = 'หน้าหลัก';
$activeNav = 'home';
// ข่าวตัวอย่างตามดีไซน์ — แก้หรือเพิ่มข่าวได้ที่นี่
$news = [
    ['กฎหมาย', 'พ.ร.บ.การเปลี่ยนแปลง', 'สภาพภูมิอากาศ: ความคืบหน้า'],
    ['T-VER',  'แนวทางขึ้นทะเบียนโครงการ', 'ป่าไม้และเกษตร'],
    ['ตลาด',   'ETS ระบบซื้อขายสิทธิ์การปล่อย', 'ก๊าซเรือนกระจก'],
    ['ทั่วไป', '[หัวข้อข่าว]', '[บรรทัดที่ 2]'],
    ['ทั่วไป', '[หัวข้อข่าว]', '[บรรทัดที่ 2]'],
];
require 'app-header.php';
?>
<main class="screen home">
  <header class="home-head">
    <?= bell() ?>
    <h1>สวัสดี</h1>
    <p>ที่ปรึกษา T-VER · ป่าไม้และเกษตร (FOR/AGR)</p>
  </header>
  <section class="home-top">
    <div class="goal-card">
      <div class="goal-meta"><span class="pill">เฟส 1 · เริ่มต้น</span><span>ตอนนี้ ~ ~2570</span></div>
      <h2>เป้าหมายแรก: หาลูกค้าหลัก 3 ราย<br>แล้วจดทะเบียนบริษัท</h2>
      <div class="goal-bar"></div>
      <p>ลูกค้าหลัก 0 / 3 ราย · เป็นบุคคลธรรมดา รับงานที่ปรึกษา</p>
    </div>
    <h2 class="news-title">ข่าวสาร Carbon Credit</h2>
    <div class="chips">
      <?php foreach (['ทั้งหมด', 'กฎหมาย', 'ตลาด', 'T-VER'] as $i => $chip): ?>
      <button type="button" data-filter="<?= $chip ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"><?= $chip ?></button>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="news-list">
    <?php foreach ($news as [$cat, $line1, $line2]): ?>
    <article class="news" data-cat="<?= e($cat) ?>">
      <div class="thumb"></div>
      <div>
        <span class="cat"><?= e($cat) ?></span>
        <h3><?= e($line1) ?><br><?= e($line2) ?></h3>
        <small>[แหล่งข่าว] · [วันที่]</small>
      </div>
    </article>
    <?php endforeach; ?>
  </section>
</main>
<script>
document.querySelectorAll('[data-filter]').forEach(btn => btn.addEventListener('click', () => {
  document.querySelectorAll('[data-filter]').forEach(b => b.setAttribute('aria-pressed', b === btn));
  document.querySelectorAll('.news').forEach(n => {
    n.hidden = btn.dataset.filter !== 'ทั้งหมด' && n.dataset.cat !== btn.dataset.filter;
  });
}));
</script>
<?php require 'app-footer.php'; ?>
