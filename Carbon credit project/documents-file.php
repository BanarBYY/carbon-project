<?php
// เปิดไฟล์แนบ: ต้อง Login และเป็นเจ้าของเรื่องเท่านั้น
require_once __DIR__ . '/functions.php';
require_login();
require __DIR__ . '/config.php';
$s = $pdo->prepare('SELECT f.name, f.stored FROM doc_files f JOIN doc_items i ON i.id = f.item_id JOIN doc_cases c ON c.id = i.case_id WHERE f.id = ? AND c.user_id = ?');
$s->execute([(int) ($_GET['id'] ?? 0), $_SESSION['user_id']]);
$f = $s->fetch();
$path = $f ? __DIR__ . '/documents-files/' . $f['stored'] : '';
if (!$f || !is_file($path)) {
    http_response_code(404);
    exit('ไม่พบไฟล์นี้');
}
session_write_close();
// เปิดดูในเบราว์เซอร์ได้เฉพาะ PDF และรูป ชนิดอื่นให้ดาวน์โหลด
$view = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
header('Content-Type: ' . ($view[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: ' . (isset($view[$ext]) ? 'inline' : 'attachment') . "; filename=\"document." . preg_replace('/[^a-z0-9]/', '', $ext) . "\"; filename*=UTF-8''" . rawurlencode($f['name']));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
while (ob_get_level()) ob_end_clean();
readfile($path);
