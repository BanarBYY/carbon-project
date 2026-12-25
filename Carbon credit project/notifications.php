<?php
require_once 'functions.php';
require_login();
$pageTitle = 'แจ้งเตือน';
$activeNav = 'notifications';
// ข้อความตัวอย่างตามดีไซน์: วัน => [[หัวข้อ, เนื้อหา, เวลา], ...]
$x = str_repeat('x', 53);
$notifications = [
    'new'  => [
        'วันอังคาร'  => [['xxxxxxxxx', str_repeat('x', 46), '10:00']],
        'วันอาทิตย์' => [[str_repeat('x', 17), $x, '05:00'], [str_repeat('x', 17), $x, '04:30']],
    ],
    'read' => [
        'วันจันทร์'  => [[str_repeat('x', 17), $x, '19:00'], [str_repeat('x', 17), $x, '13:30']],
    ],
];
require 'app-header.php';
?>
<main class="screen notif">
  <header class="notif-head"><?= bell() ?><h1>แจ้งเตือน</h1></header>
  <?php if (!settings()['notify']): ?>
  <div class="notif-off"><?= icon('bell', 48) ?><h2>ปิดการแจ้งเตือนอยู่</h2><p>เปิดได้ที่หน้าข้อมูลส่วนตัว</p><a class="btn" href="profile.php">ไปหน้าข้อมูลส่วนตัว</a></div>
  <?php else: ?>
  <div class="segment" role="tablist">
    <button type="button" role="tab" id="tab-new" aria-controls="panel-new" aria-selected="true">แจ้งเตือนใหม่</button>
    <button type="button" role="tab" id="tab-read" aria-controls="panel-read" aria-selected="false">อ่านแล้ว</button>
  </div>
  <?php foreach ($notifications as $tab => $days): ?>
  <div role="tabpanel" id="panel-<?= $tab ?>" aria-labelledby="tab-<?= $tab ?>"<?= $tab === 'read' ? ' hidden' : '' ?>>
    <?php foreach ($days as $day => $items): ?>
    <section class="notif-day">
      <h2><?= e($day) ?></h2>
      <?php foreach ($items as [$title, $body, $time]): ?>
      <article class="notif-item">
        <div class="notif-text"><strong><?= e($title) ?></strong><p><?= e($body) ?></p></div>
        <div class="notif-time"><time><?= e($time) ?></time><?php if ($tab === 'new'): ?><i class="dot" title="ยังไม่ได้อ่าน"></i><?php endif; ?></div>
      </article>
      <?php endforeach; ?>
    </section>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</main>
<script>
const tabs = document.querySelectorAll('[role=tab]');
tabs.forEach(tab => tab.addEventListener('click', () => tabs.forEach(t => {
  t.setAttribute('aria-selected', t === tab);
  document.getElementById(t.getAttribute('aria-controls')).hidden = t !== tab;
})));
</script>
<?php require 'app-footer.php'; ?>
