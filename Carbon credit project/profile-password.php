<?php
require_once 'settings.php';
require_login();
$error = $bad = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$now, $new, $again] = array_map(fn($k) => (string) ($_POST[$k] ?? ''), ['now', 'new', 'again']);
    if (!verify_csrf()) $error = 'คำขอไม่ถูกต้อง กรุณาลองใหม่';
    elseif (strlen($new) < 8) [$bad, $error] = ['new', 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร'];
    elseif ($new !== $again) [$bad, $error] = ['again', 'รหัสผ่านใหม่และการยืนยันไม่ตรงกัน'];
    elseif ($error = check_password($now)) $bad = 'now';
    elseif ($new === $now) [$bad, $error] = ['new', 'รหัสผ่านใหม่ต้องไม่ซ้ำรหัสเดิม'];
    else {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        session_regenerate_id(true);
        $_SESSION['flash'] = 'เปลี่ยนรหัสผ่านแล้ว';
        header('Location: profile.php');
        exit;
    }
}
$pageTitle = 'เปลี่ยนรหัสผ่าน';
$activeNav = 'profile';
$hideNav = true;
require 'app-header.php';
?>
<main class="screen form-page">
  <form method="post" novalidate>
    <header><?= bell() ?><h1>เปลี่ยนรหัสผ่าน</h1><p>รหัสใหม่ใช้กับการเข้าสู่ระบบครั้งถัดไป</p></header>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php foreach (['now' => ['รหัสผ่านปัจจุบัน', 'current-password'], 'new' => ['รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร)', 'new-password'], 'again' => ['ยืนยันรหัสผ่านใหม่', 'new-password']] as $k => [$label, $auto]): ?>
    <label class="f<?= $k === 'now' ? ' wide-f' : '' ?>"><?= $label ?><input type="password" name="<?= $k ?>" autocomplete="<?= $auto ?>"<?= $bad === $k ? ' aria-invalid="true" autofocus' : '' ?>></label>
    <?php endforeach; ?>
    <label class="show-pass"><input type="checkbox" id="show"><span>แสดงรหัสผ่าน</span></label>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <div class="form-end"><a class="btn" href="profile.php">ยกเลิก</a><button class="btn btn-main">บันทึก</button></div>
  </form>
</main>
<script>
const boxes = document.querySelectorAll('[type=password]');
document.getElementById('show').addEventListener('change', ev => boxes.forEach(b => { b.type = ev.target.checked ? 'text' : 'password'; }));
document.querySelector('[autofocus]')?.focus();
</script>
<?php require 'app-footer.php'; ?>
