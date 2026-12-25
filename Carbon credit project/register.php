<?php
require_once 'config.php';
require_once 'functions.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) $error = 'คำขอไม่ถูกต้อง กรุณาลองใหม่';
    else {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $employee = trim($_POST['employee_code'] ?? '');
        $company = trim($_POST['company_address'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$employee || !$company) {
            $error = 'กรุณากรอกข้อมูลให้ครบและตรวจสอบอีเมล';
        } elseif (strlen($password) < 8) {
            $error = 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร';
        } elseif ($password !== $confirm) {
            $error = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';
        } elseif (empty($_POST['pdpa'])) {
            $error = 'กรุณายอมรับนโยบายข้อมูลส่วนบุคคล (PDPA)';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO users (full_name,email,employee_code,company_address,password_hash,pdpa_accepted_at) VALUES (?,?,?,?,?,NOW())');
                $stmt->execute([$name,$email,$employee,$company,password_hash($password, PASSWORD_DEFAULT)]);
                header('Location: index.php?registered=1');
                exit;
            } catch (PDOException $ex) {
                $error = $ex->getCode() === '23000' ? 'อีเมลหรือรหัสพนักงานนี้มีในระบบแล้ว' : 'ไม่สามารถสร้างบัญชีได้ กรุณาลองใหม่';
            }
        }
    }
}
$pageTitle = 'ลงทะเบียน';
require 'header.php';
?>
<main class="auth-shell">
<section class="auth-card register-card">
<a class="back" href="index.php">‹</a>
<h1>ลงทะเบียน</h1>
<p class="subtitle">สร้างบัญชีเพื่อเข้าใช้งานระบบของบริษัท</p>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>ชื่อ-นามสกุล</label><input name="full_name" placeholder="สมชาย ใจดี" required>
<label>อีเมลบริษัท</label><input name="email" type="email" placeholder="name@company.com" required>
<label>รหัสพนักงาน</label><input name="employee_code" placeholder="เช่น EMP-0001" required>
<label>ที่อยู่บริษัท</label><input name="company_address" placeholder="เลขที่ ถนน ตำบล อำเภอ จังหวัด" required>
<label>รหัสผ่าน</label>
<div class="password-wrap"><input id="password" name="password" type="password" placeholder="อย่างน้อย 8 ตัวอักษร" minlength="8" required><button class="eye" type="button" data-toggle-password="password">◉</button></div>
<label>ยืนยันรหัสผ่าน</label>
<div class="password-wrap"><input id="confirm_password" name="confirm_password" type="password" placeholder="กรอกรหัสผ่านอีกครั้ง" required><button class="eye" type="button" data-toggle-password="confirm_password">◉</button></div>
<label class="check-row"><input type="checkbox" name="pdpa" value="1" required><span>ฉันยอมรับนโยบายข้อมูลส่วนบุคคล (PDPA) และเงื่อนไขการใช้งาน</span></label>
<button class="primary-btn" type="submit">สร้างบัญชี</button>
</form>
<p class="switch-text">มีบัญชีอยู่แล้ว? <a href="index.php">เข้าสู่ระบบ</a></p>
</section>
</main>
<?php require 'footer.php'; ?>
