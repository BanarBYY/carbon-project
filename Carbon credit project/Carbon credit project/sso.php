<?php
require_once 'functions.php';
$pageTitle = 'เข้าสู่ระบบด้วยบัญชีบริษัท';
require 'header.php';
?>
<main class="auth-shell"><section class="auth-card">
<a class="back" href="index.php">‹</a>
<h1>เข้าสู่ระบบด้วยบัญชีบริษัท</h1>
<p class="subtitle">ใช้บัญชีที่บริษัทกำหนดเพื่อเข้าสู่ระบบ</p>
<form onsubmit="event.preventDefault(); alert('ตัวอย่างหน้าจอเท่านั้น: ต้องตั้งค่า Microsoft Entra ID หรือ Google OAuth ก่อนใช้งาน SSO จริง');">
<label>อีเมลบริษัท หรือ รหัสองค์กร</label>
<input type="email" placeholder="name@company.com" required>
<button class="primary-btn" type="submit">ดำเนินการต่อ</button>
</form>
<div class="or"><span>หรือเข้าสู่ระบบด้วย</span></div>
<button class="social-btn" type="button" onclick="alert('ต้องตั้งค่า Microsoft Entra ID OAuth ก่อนใช้งานจริง')"><b class="social-icon">M</b> Microsoft (ตัวอย่าง)</button>
<button class="social-btn" type="button" onclick="alert('ต้องตั้งค่า Google OAuth ก่อนใช้งานจริง')"><b class="social-icon google">G</b> Google Workspace (ตัวอย่าง)</button>
<div class="security-note">▣ &nbsp; ปลอดภัยด้วยการยืนยันตัวตนของบริษัท<br><small>ปุ่ม SSO เป็นตัวอย่าง UI ยังไม่เชื่อม OAuth</small></div>
<p class="switch-text"><a href="index.php">กลับไปเข้าสู่ระบบด้วยรหัสผ่าน</a></p>
</section></main>
<?php require 'footer.php'; ?>
