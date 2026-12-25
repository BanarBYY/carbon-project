<?php
// การตั้งค่าของผู้ใช้ที่ Login อยู่: ภาษา แจ้งเตือน รูปโปรไฟล์ (ตาราง user_settings)
require_once __DIR__ . '/functions.php';

function db() {
    static $db;
    if (!$db) {
        require __DIR__ . '/config.php';
        $db = $pdo;
    }
    return $db;
}
function settings() {
    static $settings;
    if ($settings === null) {
        $settings = ['lang' => 'th', 'notify' => 1, 'photo' => ''];
        try {
            $s = db()->prepare('SELECT lang, notify, photo FROM user_settings WHERE user_id = ?');
            $s->execute([$_SESSION['user_id'] ?? 0]);
            $settings = $s->fetch() ?: $settings;
        } catch (PDOException $err) { /* ยังไม่ได้ Import profile.sql: ใช้ค่าเริ่มต้น */ }
    }
    return $settings;
}
// $key มาจากโค้ดเท่านั้น ห้ามส่งค่าจากผู้ใช้เข้ามา
function save_setting($key, $value) {
    db()->prepare("INSERT INTO user_settings (user_id, $key) VALUES (?, ?) ON DUPLICATE KEY UPDATE $key = VALUES($key)")->execute([$_SESSION['user_id'], $value]);
}
// ตรวจรหัสผ่านปัจจุบัน ใส่ผิด 5 ครั้งต้องรอ 5 นาที คืนข้อความผิดพลาด หรือ '' ถ้าถูกต้อง
function check_password($password) {
    $tries = array_filter($_SESSION['password_tries'] ?? [], fn($t) => $t > time() - 300);
    if (count($tries) >= 5) return 'ใส่รหัสผ่านผิดหลายครั้ง กรุณารอ 5 นาทีแล้วลองใหม่';
    $s = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $s->execute([$_SESSION['user_id']]);
    if (password_verify($password, (string) $s->fetchColumn())) {
        unset($_SESSION['password_tries']);
        return '';
    }
    $_SESSION['password_tries'] = array_merge($tries, [time()]);
    return 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
}
