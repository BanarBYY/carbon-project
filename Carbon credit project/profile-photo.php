<?php
// รูปโปรไฟล์ของผู้ใช้ที่ Login อยู่
require_once __DIR__ . '/settings.php';
require_login();
$path = __DIR__ . '/profile-files/' . settings()['photo'];
if (!settings()['photo'] || !is_file($path)) {
    http_response_code(404);
    exit;
}
session_write_close();
header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
header('Content-Length: ' . filesize($path));
readfile($path);
