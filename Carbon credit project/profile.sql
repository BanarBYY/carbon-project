-- ตารางการตั้งค่าของผู้ใช้ (ภาษา แจ้งเตือน รูปโปรไฟล์): Import ไฟล์นี้ 1 ครั้งใน phpMyAdmin (ไม่กระทบตารางอื่น)
USE company_portal;

CREATE TABLE IF NOT EXISTS user_settings (
  user_id INT UNSIGNED PRIMARY KEY,
  lang CHAR(2) NOT NULL DEFAULT 'th',
  notify TINYINT(1) NOT NULL DEFAULT 1,
  photo CHAR(32) NOT NULL DEFAULT '',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
