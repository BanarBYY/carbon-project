<?php
require_once 'functions.php';
require_login();
$pageTitle = 'เอกสาร';
$activeNav = 'documents';
require 'app-header.php';
?>
<main class="screen soon">
  <h1>เอกสาร</h1>
  <div><?= icon('file', 48) ?><p>กำลังพัฒนา</p></div>
</main>
<?php require 'app-footer.php'; ?>
