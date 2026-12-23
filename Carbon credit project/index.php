<?php
require_once 'config.php';
require_once 'functions.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'คำขอไม่ถูกต้อง กรุณาลองใหม่';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            header('Location: dashboard.php');
            exit;
        }
        $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
    }
}
$pageTitle = 'เข้าสู่ระบบ';
require 'header.php';
?>
<main class="auth-shell">
  <section class="auth-card">
    <div class="brand-mark">♧</div>
    <h1>เข้าสู่ระบบ</h1>
    <p class="subtitle">ที่ปรึกษา T-VER · คาร์บอนเครดิต</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label for="email">อีเมลบริษัท</label>
      <input id="email" name="email" type="email" placeholder="name@company.com" autocomplete="username" required>
      <label for="password">รหัสผ่าน</label>
      <div class="password-wrap">
        <input id="password" name="password" type="password" placeholder="••••••••" autocomplete="current-password" required>
        <button class="eye" type="button" data-toggle-password="password" aria-label="แสดงรหัสผ่าน">◉</button>
      </div>
      <div class="forgot-row"><a href="forgot-password.php">ลืมรหัสผ่าน?</a></div>
      <button class="primary-btn" type="submit">เข้าสู่ระบบ</button>
    </form>
    <div class="or"><span>หรือ</span></div>
    <a class="outline-btn" href="sso.php">เข้าสู่ระบบด้วยบัญชีบริษัท (SSO)</a>
    <p class="switch-text">ยังไม่มีบัญชี? <a href="register.php">ลงทะเบียน</a></p>
    <p class="privacy">การเข้าสู่ระบบถือว่าคุณยอมรับนโยบายข้อมูลส่วนบุคคล (PDPA)</p>
  </section>
</main>
<?php require 'footer.php'; ?>
