<?php
require_once 'settings.php';
require_login();
$pageTitle = 'ข้อมูลส่วนตัว';
$activeNav = 'profile';
$set = settings();
$english = $set['lang'] === 'en';
// ไอคอน, ชื่อ, ค่าที่แสดง, ลิงก์ หรือ id ของปุ่ม (ว่าง = ยังไม่เปิดใช้งาน)
$groups = [
    [['form', 'แก้ไขข้อมูลส่วนตัว', '', 'profile-edit.php'], ['bell', 'การแจ้งเตือน', $set['notify'] ? 'เปิด' : 'ปิด', '#notify'], ['globe', 'ภาษา', $english ? 'ENG' : 'ไทย', '#lang']],
    [['award', 'ใบรับรองของฉัน', '', ''], ['shield', 'ความปลอดภัย', '', 'profile-password.php'], ['moon', 'ธีม', 'สว่าง', '#theme']],
    [['help', 'ช่วยเหลือและสนับสนุน', '', ''], ['chat', 'ติดต่อเรา', '', ''], ['lock', 'นโยบายความเป็นส่วนตัว', '', '']],
];
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
require 'app-header.php';
?>
<main class="screen profile">
  <header class="profile-head">
    <?= bell() ?>
    <h1>ข้อมูลส่วนตัว</h1>
    <div class="avatar"><?= icon('user', 48) ?><img id="photo" alt="รูปโปรไฟล์"<?= $set['photo'] ? ' src="profile-photo.php?v=' . e($set['photo']) . '"' : ' hidden' ?>>
      <button type="button" class="avatar-edit" id="photo-edit" aria-label="เปลี่ยนรูปโปรไฟล์"><?= icon('pen', 16) ?></button>
      <input type="file" id="photo-file" accept="image/jpeg,image/png,image/webp" hidden>
    </div>
    <h2 translate="no"><?= e($_SESSION['user_name'] ?? '') ?></h2>
    <p translate="no"><?= e($_SESSION['user_email'] ?? '') ?></p>
  </header>
  <div class="menu">
    <?php foreach ($groups as $g => $rows): ?>
    <section class="menu-card">
      <?php foreach ($rows as [$iconName, $label, $value, $to]): $link = $to !== '' && $to[0] !== '#'; ?>
      <<?= $link ? 'a href="' . $to . '"' : 'button type="button" ' . ($to ? 'id="' . substr($to, 1) . '"' : 'data-soon') ?>>
        <?= icon($iconName) ?><span><?= $label ?></span>
        <?php if ($value): ?><em<?= $iconName === 'globe' ? ' translate="no"' : '' ?>><?= $value ?></em><?php endif; ?>
        <?= icon('chevron', 16) ?>
      </<?= $link ? 'a' : 'button' ?>>
      <?php endforeach; ?>
      <?php if ($g === 2): ?><a class="logout" href="logout.php"><?= icon('logout') ?><span>ออกจากระบบ</span></a><?php endif; ?>
    </section>
    <?php endforeach; ?>
  </div>
</main>
<script>const PROFILE = <?= json_encode(['csrf' => csrf_token(), 'flash' => $flash]) ?>;</script>
<script src="<?= asset('profile.js') ?>"></script>
<?php require 'app-footer.php'; ?>
