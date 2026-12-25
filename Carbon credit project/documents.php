<?php
require_once 'functions.php';
require_login();
$pageTitle = 'เอกสาร';
$activeNav = 'documents';
$mobileBar = true; // หน้านี้มีแถบหัวสีเข้มบนมือถือด้วย
require 'app-header.php';
?>
<link rel="stylesheet" href="<?= asset('documents.css') ?>">
<nav class="d-tabs" aria-label="เมนูเอกสาร">
  <?php foreach (['submit' => 'ยื่นเอกสาร', 'tracking' => 'Tracking', 'calendar' => 'ปฏิทิน', 'deadlines' => 'วันครบกำหนด', 'companies' => 'บริษัท'] as $k => $t): ?>
  <a href="#<?= $k ?>" data-tab="<?= $k ?>"><?= $t ?></a>
  <?php endforeach; ?>
</nav>
<main class="screen docs" id="screen" tabindex="-1"><p class="d-empty">กำลังโหลด</p></main>
<div class="d-bar" id="bar" hidden></div>
<script>const DOCS = <?= json_encode(['csrf' => csrf_token(), 'data' => asset('documents-data.json')]) ?>;</script>
<script src="<?= asset('documents.js') ?>"></script>
<?php require 'app-footer.php'; ?>
