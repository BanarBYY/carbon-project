<?php
$navItems = [
    ['home',      'dashboard.php', 'home', 'หน้าหลัก'],
    ['report',    'report.php',    'plus', 'รายงาน'],
    ['calculate', 'calculate.php', 'calc', 'คำนวณ'],
    ['documents', 'documents.php', 'file', 'เอกสาร'],
    ['profile',   'profile.php',   'user', 'ข้อมูลส่วนตัว'],
];
?>
<div class="toast" role="status" aria-live="polite"></div>
<nav class="bottom-nav" aria-label="เมนูหลัก">
<?php foreach ($navItems as [$key, $href, $iconName, $label]): ?>
  <a href="<?= $href ?>"<?= ($activeNav ?? '') === $key ? ' class="active" aria-current="page"' : '' ?>><?= icon($iconName, 21) ?><?php if ($key === 'calculate'): ?><i class="fab"><?= icon('calc-big', 34) ?></i><?php endif; ?><span><?= $label ?></span></a>
<?php endforeach; ?>
</nav>
</div>
<script>
// ปุ่มที่ยังไม่มีหน้าปลายทาง: ใส่ data-soon ไว้ พอทำหน้าจริงแล้วให้ลบออกและใส่ลิงก์แทน
let toastTimer;
function appToast(text) {
  const toast = document.querySelector('.toast');
  toast.textContent = text;
  toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('show'), 1800);
}
document.addEventListener('click', ev => {
  if (ev.target.closest('[data-soon]')) appToast('ส่วนนี้ยังไม่เปิดใช้งาน');
});
</script>
</body>
</html>
