<?php
// แก้ไขค่าการเชื่อมต่อให้ตรงกับ MySQL ในเครื่องของคุณ
$host = 'localhost';
$db   = 'company_portal';
$user = 'root';
$pass = ''; // XAMPP ค่าเริ่มต้นมักเว้นว่าง
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    exit('เชื่อมต่อฐานข้อมูลไม่สำเร็จ กรุณาตรวจสอบ config.php และ MySQL: ' . htmlspecialchars($e->getMessage()));
}
