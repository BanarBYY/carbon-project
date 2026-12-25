<?php
require_once 'settings.php';
require_login();
$s = db()->prepare('SELECT full_name, email, employee_code, company_address FROM users WHERE id = ?');
$s->execute([$_SESSION['user_id']]);
$user = $s->fetch();
if (!$user) { header('Location: logout.php'); exit; }
$form = $user;
$error = $bad = '';
$max = ['full_name' => 150, 'email' => 190, 'employee_code' => 50, 'company_address' => 255];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($max as $k => $n) $form[$k] = trim((string) ($_POST[$k] ?? ''));
    $changed = strcasecmp($form['email'], $user['email']) !== 0;
    foreach ($max as $k => $n) {
        if ($bad) break;
        if ($form[$k] === '') [$bad, $error] = [$k, 'กรุณากรอกข้อมูลให้ครบ'];
        elseif (mb_strlen($form[$k]) > $n) [$bad, $error] = [$k, 'ข้อความยาวเกินไป กรุณาย่อให้สั้นลง'];
    }
    if (!verify_csrf()) $error = 'คำขอไม่ถูกต้อง กรุณาลองใหม่';
    elseif (!$error && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) [$bad, $error] = ['email', 'อีเมลไม่ถูกต้อง'];
    elseif (!$error && $changed) {
        $password = (string) ($_POST['password'] ?? '');
        $error = $password === '' ? 'กรุณาใส่รหัสผ่านปัจจุบันเพื่อเปลี่ยนอีเมล' : check_password($password);
        if ($error) $bad = 'password';
    }
    if (!$error) {
        try {
            db()->prepare('UPDATE users SET full_name = ?, email = ?, employee_code = ?, company_address = ? WHERE id = ?')->execute([$form['full_name'], $form['email'], $form['employee_code'], $form['company_address'], $_SESSION['user_id']]);
            $_SESSION['user_name'] = $form['full_name'];
            $_SESSION['user_email'] = $form['email'];
            $_SESSION['flash'] = 'บันทึกข้อมูลส่วนตัวแล้ว';
            header('Location: profile.php');
            exit;
        } catch (PDOException $err) {
            if (($err->errorInfo[1] ?? 0) !== 1062) $error = 'บันทึกไม่สำเร็จ กรุณาลองใหม่';
            elseif (strpos($err->getMessage(), "employee_code'") !== false) [$bad, $error] = ['employee_code', 'รหัสพนักงานนี้มีผู้ใช้แล้ว'];
            else [$bad, $error] = ['email', 'อีเมลนี้มีผู้ใช้แล้ว'];
        }
    }
}
$fields = ['full_name' => ['ชื่อ-นามสกุล', 'name'], 'employee_code' => ['รหัสพนักงาน', 'off'], 'email' => ['อีเมล (ใช้เข้าสู่ระบบ)', 'email'], 'company_address' => ['ที่อยู่บริษัท', 'off']];
$pageTitle = 'แก้ไขข้อมูลส่วนตัว';
$activeNav = 'profile';
$hideNav = true;
require 'app-header.php';
?>
<main class="screen form-page">
  <form method="post" id="form" novalidate>
    <header><?= bell() ?><h1>แก้ไขข้อมูลส่วนตัว</h1><p>ชื่อและอีเมลนี้จะแสดงในหน้าข้อมูลส่วนตัว</p></header>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php foreach ($fields as $k => [$label, $auto]): ?>
    <label class="f"><?= $label ?><input name="<?= $k ?>"<?= $k === 'email' ? ' type="email"' : '' ?> value="<?= e($form[$k]) ?>" maxlength="<?= $max[$k] ?>" autocomplete="<?= $auto ?>"<?= $bad === $k ? ' aria-invalid="true" autofocus' : '' ?>></label>
    <?php endforeach; ?>
    <label class="f wide-f" id="password-row" hidden>รหัสผ่านปัจจุบัน (ใส่เมื่อเปลี่ยนอีเมล)<input type="password" name="password" autocomplete="current-password"<?= $bad === 'password' ? ' aria-invalid="true" autofocus' : '' ?>></label>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <div class="form-end"><a class="btn" href="profile.php">ยกเลิก</a><button class="btn btn-main">บันทึก</button></div>
  </form>
</main>
<script>
// ช่องรหัสผ่านขึ้นเฉพาะตอนเปลี่ยนอีเมล
const email = document.querySelector('[name=email]'), old = <?= json_encode($user['email']) ?>;
const drawPassword = () => { document.getElementById('password-row').hidden = email.value.trim().toLowerCase() === old.toLowerCase(); };
email.addEventListener('input', drawPassword);
drawPassword();
document.querySelector('[autofocus]')?.focus();
</script>
<?php require 'app-footer.php'; ?>
