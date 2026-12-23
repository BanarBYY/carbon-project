<?php
require_once 'functions.php';
$pageTitle = 'ลืมรหัสผ่าน';
require 'header.php';
?>
<main class="auth-shell"><section class="auth-card">
<a class="back" href="index.php">‹</a>
<h1>ลืมรหัสผ่าน?</h1>
<p class="subtitle">กรอกอีเมลบริษัทเพื่อขอความช่วยเหลือในการรีเซ็ตรหัสผ่าน</p>
<form onsubmit="event.preventDefault(); alert('ตัวอย่าง UI: ยังไม่ได้เชื่อมระบบส่งอีเมลรีเซ็ตรหัสผ่าน กรุณาติดต่อผู้ดูแลระบบ');">
<label>อีเมลบริษัท</label><input type="email" placeholder="name@company.com" required>
<button class="primary-btn" type="submit">ส่งคำขอ</button>
</form>
<p class="switch-text"><a href="index.php">กลับไปหน้าเข้าสู่ระบบ</a></p>
</section></main>
<?php require 'footer.php'; ?>
