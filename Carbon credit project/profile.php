<?php
require_once 'functions.php';
require_login();
$pageTitle = 'ข้อมูลส่วนตัว';
$activeNav = 'profile';
$groups = [
    [['form', 'แก้ไขข้อมูลส่วนตัว', ''], ['bell', 'การแจ้งเตือน', 'เปิด'], ['globe', 'ภาษา', 'ไทย']],
    [['award', 'ใบรับรองของฉัน', ''], ['shield', 'ความปลอดภัย', ''], ['moon', 'ธีม', 'สว่าง']],
    [['help', 'ช่วยเหลือและสนับสนุน', ''], ['chat', 'ติดต่อเรา', ''], ['lock', 'นโยบายความเป็นส่วนตัว', '']],
];
require 'app-header.php';
?>
<main class="screen profile">
  <header class="profile-head">
    <?= bell() ?>
    <h1>ข้อมูลส่วนตัว</h1>
    <div class="avatar"><?= icon('user', 48) ?>
      <button type="button" class="avatar-edit" aria-label="เปลี่ยนรูปโปรไฟล์" data-soon><?= icon('pen', 16) ?></button>
    </div>
    <h2><?= e($_SESSION['user_name'] ?? '') ?></h2>
    <p><?= e($_SESSION['user_email'] ?? '') ?></p>
  </header>
  <div class="menu">
    <?php foreach ($groups as $g => $rows): ?>
    <section class="menu-card">
      <?php foreach ($rows as [$iconName, $label, $value]): $isTheme = $iconName === 'moon'; ?>
      <button type="button" <?= $isTheme ? 'id="theme-toggle"' : 'data-soon' ?>>
        <?= icon($iconName) ?><span><?= $label ?></span>
        <?php if ($value): ?><em<?= $isTheme ? ' id="theme-value"' : '' ?>><?= $value ?></em><?php endif; ?>
        <?= icon('chevron', 16) ?>
      </button>
      <?php endforeach; ?>
      <?php if ($g === 2): ?><a class="logout" href="logout.php"><?= icon('logout') ?><span>ออกจากระบบ</span></a><?php endif; ?>
    </section>
    <?php endforeach; ?>
  </div>
</main>
<script>
const root = document.documentElement;
const themeValue = document.getElementById('theme-value');
const showTheme = () => { themeValue.textContent = root.dataset.theme === 'dark' ? 'มืด' : 'สว่าง'; };
document.getElementById('theme-toggle').addEventListener('click', () => {
  root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
  try { localStorage.setItem('theme', root.dataset.theme); } catch (err) {}
  showTheme();
});
showTheme();
</script>
<?php require 'app-footer.php'; ?>
