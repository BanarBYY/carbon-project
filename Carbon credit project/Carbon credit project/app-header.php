<?php
// ส่วนหัวของหน้าในแอป (หลัง Login) — ตั้งค่า $pageTitle และ $activeNav ก่อน require ไฟล์นี้
require_once __DIR__ . '/functions.php';

function icon($name, $size = 22) {
    static $paths = [
        'home'     => '<path d="M3 10.6 12 3l9 7.6V19a1.8 1.8 0 0 1-1.8 1.8h-3.7v-4.6a1.5 1.5 0 0 0-1.5-1.5h-4a1.5 1.5 0 0 0-1.5 1.5v4.6H4.8A1.8 1.8 0 0 1 3 19z"/>',
        'calc'     => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M8 8h8M8 12.5h2M13 12.5h3M8 16.5h2M13 16.5h3"/>',
        'plus'     => '<circle cx="12" cy="12" r="9.5"/><path d="M12 8v8M8 12h8"/>',
        'file'     => '<path d="M14 3H6.5A1.5 1.5 0 0 0 5 4.5v15A1.5 1.5 0 0 0 6.5 21h11a1.5 1.5 0 0 0 1.5-1.5V8z"/><path d="M14 3v5h5"/>',
        'bell'     => '<path d="M6 9a6 6 0 0 1 12 0c0 5 1.5 6.5 2.5 8h-17C4.5 15.5 6 14 6 9z"/><path d="M10 20.5a2.3 2.3 0 0 0 4 0"/>',
        'user'     => '<circle cx="12" cy="7.5" r="4"/><path d="M4.5 20.5v-1a5 5 0 0 1 5-5h5a5 5 0 0 1 5 5v1"/>',
        'form'     => '<rect x="4" y="3.5" width="16" height="17" rx="1.5"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c5 5 5 13 0 18M12 3c-5 5-5 13 0 18"/>',
        'award'    => '<circle cx="12" cy="9" r="6"/><path d="m8.8 14.2-1.3 7 4.5-2.5 4.5 2.5-1.3-7"/>',
        'shield'   => '<path d="M12 3 4.5 5.5V12c0 4.5 3.2 7.5 7.5 9 4.3-1.5 7.5-4.5 7.5-9V5.5z"/>',
        'moon'     => '<path d="M20.5 14.5A8.5 8.5 0 1 1 9.5 3.5a7 7 0 0 0 11 11z"/>',
        'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.3 9.3a2.8 2.8 0 0 1 5.4.9c0 1.8-2.7 2.3-2.7 3.8M12 17h.01"/>',
        'chat'     => '<path d="M4 4h16v13H8.5L4 21z"/>',
        'lock'     => '<rect x="5" y="10.5" width="14" height="10" rx="1.5"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5M12 14.5v2"/>',
        'logout'   => '<path d="M9 3.5H4v17h5M10 12h11M17 8l4 4-4 4"/>',
        'pen'      => '<path d="M4 20h16M6 15.5 16 5.5l2.5 2.5-10 10H6z"/>',
        'chevron'  => '<path d="m9 6 6 6-6 6"/>',
        'down'     => '<path d="m6 9 6 6 6-6"/>',
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}
?>
<!doctype html>
<html lang="th" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle ?? 'Company Portal') ?></title>
<script>
// ตั้งธีมก่อนวาดหน้าจอ เพื่อไม่ให้หน้าขาวแวบตอนเปลี่ยนหน้าในธีมมืด
try { if (localStorage.getItem('theme') === 'dark') document.documentElement.dataset.theme = 'dark'; } catch (err) {}
</script>
<link rel="stylesheet" href="app.css">
</head>
<body>
<div class="app<?= !empty($hideNav) ? ' no-nav' : '' ?>">
