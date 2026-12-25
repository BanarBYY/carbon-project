<?php
// อ่านและบันทึกข้อมูลหน้าเอกสาร ทุกคำสั่งเห็นเฉพาะข้อมูลของผู้ใช้ที่ Login อยู่
require_once __DIR__ . '/functions.php';
date_default_timezone_set('Asia/Bangkok');
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const DOC_DIR = __DIR__ . '/documents-files/';
const DOC_TYPES = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'kml', 'kmz', 'zip'];
const DOC_MAX = 20 * 1024 * 1024;
const DOC_STATUS = ['ยังไม่เริ่ม', 'รอลูกค้าส่งไฟล์', 'กำลังเตรียม', 'ยื่นแล้ว', 'รอตรวจ (อบก. / VVB)', 'ต้องแก้ / ส่งใหม่', 'ผ่านแล้ว', 'ไม่ใช้ในเรื่องนี้'];
const DOC_SENDABLE = ['ยังไม่เริ่ม', 'รอลูกค้าส่งไฟล์', 'กำลังเตรียม', 'ต้องแก้ / ส่งใหม่'];

function out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail($text, $code = 400) { out(['error' => $text], $code); }

if (empty($_SESSION['user_id'])) fail('หมดเวลาการใช้งาน กรุณาเข้าสู่ระบบใหม่', 401);
$uid = (int) $_SESSION['user_id'];
require __DIR__ . '/config.php';

function q($sql, $args = []) {
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($args);
    return $s;
}
function post($key, $max = 255) {
    $v = trim(preg_replace('/\s+/u', ' ', (string) ($_POST[$key] ?? '')));
    if (mb_strlen($v) > $max) fail('ข้อความยาวเกินไป กรุณาย่อให้สั้นลง');
    return $v;
}
function day($key) {
    $v = (string) ($_POST[$key] ?? '');
    if ($v === '') return null;
    if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) fail('วันที่ไม่ถูกต้อง');
    return $v;
}
function my_case() {
    global $uid;
    $c = q('SELECT * FROM doc_cases WHERE id = ? AND user_id = ?', [(int) ($_POST['case'] ?? 0), $uid])->fetch();
    return $c ?: fail('ไม่พบเรื่องนี้', 404);
}
function topics() {
    $all = [];
    foreach (json_decode(file_get_contents(__DIR__ . '/documents-data.json'), true)['cats'] as $cat)
        foreach ($cat['subs'] as $sub) $all[$sub['id']] = array_column($sub['docs'], 'id');
    return $all;
}
function my_item($case, $doc) {
    if (!in_array($doc, topics()[$case['sub']] ?? [], true)) fail('ไม่พบเอกสารนี้', 404);
    q('INSERT IGNORE INTO doc_items (case_id, doc_id, status, updated_at) VALUES (?, ?, ?, ?)', [$case['id'], $doc, DOC_STATUS[0], date('Y-m-d H:i:s')]);
    return q('SELECT * FROM doc_items WHERE case_id = ? AND doc_id = ? FOR UPDATE', [$case['id'], $doc])->fetch();
}
function set_status($item, $status, $date) {
    q('UPDATE doc_items SET status = ?, updated_at = ? WHERE id = ?', [$status, date('Y-m-d H:i:s'), $item['id']]);
    q('INSERT INTO doc_logs (item_id, status, log_date, created_at) VALUES (?, ?, ?, ?)', [$item['id'], $status, $date, date('Y-m-d H:i:s')]);
}
function state() {
    global $uid;
    $cases = q('SELECT id, company_id, no, sub, proj_type, structure, reg_date, credit_start, credit_end, tgo_no, conds, answers, created_at FROM doc_cases WHERE user_id = ? ORDER BY id', [$uid])->fetchAll();
    foreach ($cases as &$c) foreach (['conds', 'answers'] as $k) $c[$k] = (object) (json_decode($c[$k] ?? '', true) ?: []);
    unset($c);
    $items = [];
    foreach (q('SELECT i.* FROM doc_items i JOIN doc_cases c ON c.id = i.case_id WHERE c.user_id = ?', [$uid]) as $i) $items[$i['id']] = $i + ['files' => [], 'log' => []];
    foreach (q('SELECT f.id, f.item_id, f.name, f.created_at FROM doc_files f JOIN doc_items i ON i.id = f.item_id JOIN doc_cases c ON c.id = i.case_id WHERE c.user_id = ? ORDER BY f.id', [$uid]) as $f) $items[$f['item_id']]['files'][] = $f;
    foreach (q('SELECT l.item_id, l.status, l.log_date, l.created_at FROM doc_logs l JOIN doc_items i ON i.id = l.item_id JOIN doc_cases c ON c.id = i.case_id WHERE c.user_id = ? ORDER BY l.id', [$uid]) as $l) $items[$l['item_id']]['log'][] = $l;
    $companies = q('SELECT id, name, tax, kind, person, phone, email FROM doc_companies WHERE user_id = ? ORDER BY name', [$uid])->fetchAll();
    return ['companies' => $companies, 'cases' => $cases, 'items' => array_values($items), 'today' => date('Y-m-d')];
}

// คำสั่งที่ไม่สำเร็จ: ลบไฟล์ที่เพิ่งวางไว้ ส่วนฐานข้อมูลจะย้อนกลับเอง
$written = [];
register_shutdown_function(function () { global $written; foreach ($written as $stored) @unlink(DOC_DIR . $stored); });

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(state());
    // ไฟล์ใหญ่เกินค่าใน php.ini: PHP จะทิ้งข้อมูลทั้งก้อน
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) fail('ไฟล์ใหญ่เกินไป ไฟล์ละไม่เกิน 20 MB', 413);
    if (!verify_csrf()) fail('คำขอไม่ถูกต้อง กรุณาโหลดหน้านี้ใหม่', 403);
    $now = date('Y-m-d H:i:s');
    $extra = [];
    $remove = [];
    $pdo->beginTransaction();

    switch ($_POST['action'] ?? '') {
        case 'company':
            $v = [post('name', 150), post('tax', 20), post('kind', 40), post('person', 100), post('phone', 40), post('email', 190)];
            if ($v[0] === '') fail('กรุณากรอกชื่อบริษัทหรือผู้ยื่น');
            if (!in_array($v[2], ['นิติบุคคล', 'กลุ่มบุคคล / คณะบุคคล', 'บุคคลธรรมดา'], true)) fail('กรุณาเลือกประเภทผู้ยื่น');
            if ($v[5] !== '' && !filter_var($v[5], FILTER_VALIDATE_EMAIL)) fail('อีเมลไม่ถูกต้อง');
            $id = (int) ($_POST['id'] ?? 0);
            if (q('SELECT 1 FROM doc_companies WHERE user_id = ? AND name = ? AND id <> ?', [$uid, $v[0], $id])->fetch()) fail('มีบริษัทชื่อนี้อยู่แล้ว');
            if ($id) q('UPDATE doc_companies SET name = ?, tax = ?, kind = ?, person = ?, phone = ?, email = ? WHERE id = ? AND user_id = ?', array_merge($v, [$id, $uid]));
            else {
                q('INSERT INTO doc_companies (name, tax, kind, person, phone, email, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array_merge($v, [$uid, $now]));
                $id = (int) $pdo->lastInsertId();
            }
            $extra['id'] = $id;
            break;

        case 'open':
            $company = (int) ($_POST['company'] ?? 0);
            if (!q('SELECT 1 FROM doc_companies WHERE id = ? AND user_id = ?', [$company, $uid])->fetch()) fail('กรุณาเลือกบริษัท');
            $subs = array_values(array_unique(array_filter(explode(',', (string) ($_POST['subs'] ?? '')))));
            if (!$subs || array_diff($subs, array_map('strval', array_keys(topics())))) fail('กรุณาเลือกอย่างน้อย 1 เรื่อง');
            q('SELECT id FROM users WHERE id = ? FOR UPDATE', [$uid]); // กันออกเลขซ้ำเมื่อกดพร้อมกันหลายแท็บ
            $prefix = 'TV-' . (date('Y') + 543) . '-';
            $last = (int) q('SELECT MAX(CAST(SUBSTRING(no, 9) AS UNSIGNED)) FROM doc_cases WHERE user_id = ? AND no LIKE ?', [$uid, $prefix . '%'])->fetchColumn();
            foreach ($subs as $sub) {
                $extra['opened'][] = $no = $prefix . str_pad(++$last, 4, '0', STR_PAD_LEFT);
                q('INSERT INTO doc_cases (user_id, company_id, no, sub, created_at) VALUES (?, ?, ?, ?, ?)', [$uid, $company, $no, $sub, $now]);
            }
            break;

        case 'project':
            $c = my_case();
            $type = post('proj_type', 10);
            $structure = post('structure', 5);
            if (!in_array($type, ['', 'std', 'agri', 'forest', 't14'], true) || !in_array($structure, ['', 'SB', 'POA'], true)) fail('ข้อมูลไม่ถูกต้อง');
            $start = day('credit_start');
            $end = day('credit_end');
            if ($start && $end && $end <= $start) fail('วันหมดอายุต้องอยู่หลังวันเริ่มคิดเครดิต');
            q('UPDATE doc_cases SET proj_type = ?, structure = ?, reg_date = ?, credit_start = ?, credit_end = ?, tgo_no = ? WHERE id = ?', [$type, $structure, day('reg_date'), $start, $end, post('tgo_no', 60), $c['id']]);
            break;

        case 'cond':
            $c = my_case();
            $all = json_decode($c['conds'] ?? '', true) ?: [];
            $key = post('key', 5);
            $value = post('value', 1);
            if (!preg_match('/^[ก-ฮ]\d+$/u', $key) || !in_array($value, ['', 'y', 'n'], true)) fail('ข้อมูลไม่ถูกต้อง');
            if ($value === '') unset($all[$key]); else $all[$key] = $value;
            q('UPDATE doc_cases SET conds = ? WHERE id = ?', [json_encode($all, JSON_UNESCAPED_UNICODE), $c['id']]);
            break;

        case 'answer':
            $c = my_case();
            $all = json_decode($c['answers'] ?? '', true) ?: [];
            $key = post('key', 5);
            $value = trim((string) ($_POST['value'] ?? ''));
            if (!preg_match('/^q\d+$/', $key)) fail('ข้อมูลไม่ถูกต้อง');
            if (mb_strlen($value) > 5000) fail('คำตอบยาวเกินไป');
            if ($value === '') unset($all[$key]); else $all[$key] = $value;
            q('UPDATE doc_cases SET answers = ? WHERE id = ?', [json_encode($all, JSON_UNESCAPED_UNICODE), $c['id']]);
            break;

        case 'status':
            $c = my_case();
            $item = my_item($c, post('doc', 20));
            $status = post('status', 40);
            $date = day('date') ?: date('Y-m-d');
            if (!in_array($status, DOC_STATUS, true)) fail('กรุณาเลือกสถานะ');
            if ($date > date('Y-m-d')) fail('วันที่ของสถานะต้องไม่เกินวันนี้');
            if ($status !== $item['status']) set_status($item, $status, $date);
            else q('UPDATE doc_logs SET log_date = ? WHERE item_id = ? AND status = ? ORDER BY id DESC LIMIT 1', [$date, $item['id'], $status]);
            q('UPDATE doc_items SET due_date = ?, note = ?, updated_at = ? WHERE id = ?', [$status === 'ต้องแก้ / ส่งใหม่' ? day('due') : null, post('note', 500), $now, $item['id']]);
            break;

        case 'upload':
            $c = my_case();
            $item = my_item($c, post('doc', 20));
            $files = $_FILES['files'] ?? null;
            if (!$files || !is_array($files['name'])) fail('กรุณาเลือกไฟล์');
            foreach ($files['name'] as $i => $raw) {
                $name = trim(preg_replace('/[\x00-\x1f\x7f\/\\\\]+/u', '_', (string) $raw));
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $error = $files['error'][$i];
                if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $files['size'][$i] > DOC_MAX) fail("ไฟล์ $name ใหญ่เกินไป ไฟล์ละไม่เกิน 20 MB", 413);
                if ($error !== UPLOAD_ERR_OK) fail("อัปโหลด $name ไม่สำเร็จ กรุณาลองใหม่");
                if (!in_array($ext, DOC_TYPES, true)) fail("แนบไฟล์ $name ไม่ได้ รองรับ PDF รูปภาพ Word Excel CSV TXT KML KMZ และ ZIP");
                if ($files['size'][$i] === 0) fail("ไฟล์ $name ว่างเปล่า");
                if (class_exists('finfo') && ($ext === 'pdf' || in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true))) {
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($files['tmp_name'][$i]);
                    if ($ext === 'pdf' ? $mime !== 'application/pdf' : strpos((string) $mime, 'image/') !== 0) fail("ไฟล์ $name ไม่ใช่ไฟล์ $ext จริง");
                }
                if (mb_strlen($name) > 200) $name = mb_substr($name, 0, 195 - strlen($ext)) . '.' . $ext;
                $stored = bin2hex(random_bytes(16));
                if (!is_dir(DOC_DIR) || !move_uploaded_file($files['tmp_name'][$i], DOC_DIR . $stored)) fail('เก็บไฟล์ไม่สำเร็จ กรุณาตรวจว่ามีโฟลเดอร์ documents-files และเขียนไฟล์ได้', 500);
                $written[] = $stored;
                q('INSERT INTO doc_files (item_id, name, stored, size, created_at) VALUES (?, ?, ?, ?, ?)', [$item['id'], $name, $stored, $files['size'][$i], $now]);
            }
            if (in_array($item['status'], ['ยังไม่เริ่ม', 'รอลูกค้าส่งไฟล์'], true)) set_status($item, 'กำลังเตรียม', date('Y-m-d'));
            else q('UPDATE doc_items SET updated_at = ? WHERE id = ?', [$now, $item['id']]);
            break;

        case 'file_delete':
            $f = q('SELECT f.id, f.stored FROM doc_files f JOIN doc_items i ON i.id = f.item_id JOIN doc_cases c ON c.id = i.case_id WHERE f.id = ? AND c.user_id = ?', [(int) ($_POST['id'] ?? 0), $uid])->fetch();
            if (!$f) fail('ไม่พบไฟล์นี้', 404);
            q('DELETE FROM doc_files WHERE id = ?', [$f['id']]);
            $remove[] = $f['stored'];
            break;

        case 'send':
            $c = my_case();
            $docs = array_unique(array_filter(explode(',', (string) ($_POST['docs'] ?? ''))));
            if (!$docs) fail('ยังไม่มีเอกสารที่พร้อมส่ง');
            foreach ($docs as $doc) {
                $item = my_item($c, $doc);
                if (!in_array($item['status'], DOC_SENDABLE, true) || !q('SELECT 1 FROM doc_files WHERE item_id = ? LIMIT 1', [$item['id']])->fetch()) fail('มีเอกสารที่ยังไม่พร้อมส่ง กรุณาโหลดหน้านี้ใหม่');
                set_status($item, 'ยื่นแล้ว', date('Y-m-d'));
                q('UPDATE doc_items SET due_date = NULL WHERE id = ?', [$item['id']]);
            }
            $extra['sent'] = ['n' => count($docs), 'no' => $c['no'], 'at' => $now];
            break;

        default:
            fail('ไม่รู้จักคำสั่งนี้');
    }
    $pdo->commit();
    $written = [];
    foreach ($remove as $stored) @unlink(DOC_DIR . $stored);
    out($extra + state());
} catch (PDOException $err) {
    error_log('documents-api: ' . $err->getMessage());
    if (($err->errorInfo[1] ?? 0) === 1146) out(['error' => 'ยังไม่มีตารางของหน้าเอกสาร', 'setup' => true], 500);
    fail('บันทึกไม่สำเร็จ กรุณาลองใหม่', 500);
}
