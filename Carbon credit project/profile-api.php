<?php
// ปุ่มภาษา แจ้งเตือน และรูปโปรไฟล์ ในหน้าข้อมูลส่วนตัว
require_once __DIR__ . '/settings.php';
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

function out($data, $code = 200) {
    http_response_code($code);
    exit(json_encode($data, JSON_UNESCAPED_UNICODE));
}
if (empty($_SESSION['user_id'])) out(['error' => 'หมดเวลาการใช้งาน กรุณาเข้าสู่ระบบใหม่'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) out(['error' => 'คำขอไม่ถูกต้อง กรุณาโหลดหน้านี้ใหม่'], 403);

const PHOTO_DIR = __DIR__ . '/profile-files/';
$old = settings()['photo'];
try {
    switch ($_POST['action'] ?? '') {
        case 'lang':
            save_setting('lang', ($_POST['value'] ?? '') === 'en' ? 'en' : 'th');
            break;
        case 'notify':
            save_setting('notify', ($_POST['value'] ?? '') === '1' ? 1 : 0);
            break;
        case 'photo': // หน้าเว็บตัดรูปเป็นสี่เหลี่ยมจัตุรัส JPG มาให้แล้ว
            $f = $_FILES['photo'] ?? null;
            $size = $f && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2 * 1024 * 1024 ? @getimagesize($f['tmp_name']) : false;
            if (!$size || $size[2] !== IMAGETYPE_JPEG || $size[0] > 1024 || $size[1] > 1024) out(['error' => 'รูปนี้ใช้ไม่ได้ กรุณาเลือกรูปอื่น'], 400);
            $name = bin2hex(random_bytes(16));
            if (!is_dir(PHOTO_DIR) || !move_uploaded_file($f['tmp_name'], PHOTO_DIR . $name)) out(['error' => 'เก็บรูปไม่สำเร็จ กรุณาตรวจว่ามีโฟลเดอร์ profile-files และเขียนไฟล์ได้'], 500);
            try { save_setting('photo', $name); } catch (PDOException $err) { @unlink(PHOTO_DIR . $name); throw $err; }
            if ($old) @unlink(PHOTO_DIR . $old);
            out(['photo' => 'profile-photo.php?v=' . $name]);
        case 'photo_delete':
            save_setting('photo', '');
            if ($old) @unlink(PHOTO_DIR . $old);
            break;
        default:
            out(['error' => 'ไม่รู้จักคำสั่งนี้'], 400);
    }
    out(['ok' => true]);
} catch (PDOException $err) {
    error_log('profile-api: ' . $err->getMessage());
    out(['error' => ($err->errorInfo[1] ?? 0) === 1146 ? 'ยังไม่มีตารางการตั้งค่า กรุณา Import ไฟล์ profile.sql ใน phpMyAdmin 1 ครั้ง' : 'บันทึกไม่สำเร็จ กรุณาลองใหม่'], 500);
}
