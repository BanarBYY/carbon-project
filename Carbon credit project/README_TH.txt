# Company Login System (PHP + MySQL)

## ความต้องการ
- XAMPP (Apache + MySQL)
- PHP 7.4+ (แนะนำ PHP 8+)
- เว็บเบราว์เซอร์

## วิธีติดตั้ง
1. แตกไฟล์โฟลเดอร์ `company_login_system` ไปไว้ที่ `C:\xampp\htdocs\`
2. เปิด XAMPP Control Panel แล้ว Start `Apache` และ `MySQL`
3. เปิด `http://localhost/phpmyadmin`
4. เลือกแท็บ Import แล้วเลือกไฟล์ `database.sql` จากโฟลเดอร์นี้ จากนั้นกด Import
   - หรือเปิดแท็บ SQL แล้ววางคำสั่งใน `database.sql`
   - ทำแบบเดียวกันกับ `documents.sql` (ตารางของหน้าเอกสาร) และ `profile.sql` (ภาษา แจ้งเตือน รูปโปรไฟล์) อย่างละ 1 ครั้ง
5. ตรวจสอบ `config.php` ให้ตรงกับ MySQL ของเครื่อง (XAMPP ค่าเริ่มต้น: user=root, password ว่าง)
6. เปิด `http://localhost/company_login_system/`
7. กดลงทะเบียนเพื่อสร้างบัญชี แล้วกลับมา Login

## หน้าในระบบ
- `index.php` — เข้าสู่ระบบ
- `register.php` — ลงทะเบียน
- `sso.php` — หน้าตัวอย่าง SSO
- `forgot-password.php` — หน้าตัวอย่างลืมรหัสผ่าน
- `dashboard.php` — หน้าหลัก (หน้าแรกหลัง Login)
- `calculate.php` — คำนวณ: เช็กธุรกิจ → ดูผล → คำนวณ → ส่งผลให้ทีมงาน (`calculate.js`, `calculate.css`)
- `calculate-data.js` — ราคา สูตร คำถาม และช่องทางติดต่อของหน้าคำนวณ แก้ที่ไฟล์นี้
- `report.php` — รายงาน (คิดจากรายการที่บันทึกจริง เริ่มจาก 0)
- `report-record.php` — บันทึกกิจกรรม และแก้ไขรายการ (`?edit=เลขกำกับ`), `report-settings.php` — ตั้งค่าองค์กร, `report-departments.php` — แผนกและกิจกรรม
- `report-store.js` — ค่า EF รายชื่อแผนก/กิจกรรม และที่เก็บข้อมูล (ตอนนี้เก็บในเบราว์เซอร์ ยังไม่เชื่อม MySQL)
- `report-export.js` — สร้างไฟล์ Excel/CSV ของหน้ารายงาน ใช้ `exceljs.min.js` (ExcelJS 4.4.0, MIT) ไม่ต้องต่ออินเทอร์เน็ต
- `documents.php` — เอกสาร T-VER: ยื่นเอกสาร แฟ้มเรื่อง Tracking ปฏิทิน วันครบกำหนด บริษัท (`documents.js`, `documents.css`)
- `documents.sql` — ตารางของหน้าเอกสาร ต้อง Import 1 ครั้ง
- `documents-api.php`, `documents-file.php` — บันทึกข้อมูล และเปิดไฟล์แนบ (ต้อง Login)
- `documents-data.json` — รายชื่อเรื่อง เอกสารที่ต้องใช้ และคำถาม
- `documents-files/` — ไฟล์ที่แนบ ห้ามลบโฟลเดอร์นี้และไฟล์ .htaccess ข้างใน สำรองข้อมูลให้เก็บทั้งโฟลเดอร์นี้และฐานข้อมูล
- `notifications.php` — แจ้งเตือน (ข้อมูลตัวอย่าง)
- `profile.php` — ข้อมูลส่วนตัว: รูป แจ้งเตือน ภาษา ธีม (`profile.js`, `profile-api.php`, `profile-photo.php`)
- `profile-edit.php`, `profile-password.php` — แก้ไขข้อมูลส่วนตัว และเปลี่ยนรหัสผ่าน
- `profile.sql`, `settings.php` — ตารางและตัวอ่านการตั้งค่าของแต่ละบัญชี
- `profile-files/` — รูปโปรไฟล์ ห้ามลบโฟลเดอร์นี้และไฟล์ .htaccess ข้างใน
- `lang-en.js` — คำแปลภาษาอังกฤษ แก้คำแปลที่ไฟล์นี้ ชื่อเอกสารและคำถาม T-VER คงเป็นภาษาไทย
- `app-header.php`, `app-footer.php`, `app.css` — ส่วนหัว เมนูล่าง และสีของทั้งสองธีม
- `logout.php` — ออกจากระบบ

## หมายเหตุสำคัญ
- Login/สมัครสมาชิก/Session/Logout เชื่อม MySQL และทำงานได้จริง
- ปุ่ม Microsoft และ Google ใน `sso.php` เป็นเพียงหน้าตัวอย่าง ยังไม่ได้เชื่อม OAuth/SSO จริง ต้องมีการตั้งค่า Microsoft Entra ID หรือ Google Workspace OAuth และ Client ID/Secret ขององค์กรก่อน
- หน้าลืมรหัสผ่านเป็น UI ตัวอย่าง ยังไม่ได้ส่งอีเมลหรือสร้างลิงก์รีเซ็ตรหัสผ่าน
- ก่อนนำขึ้นใช้งานจริง ควรเปิด HTTPS, จำกัดสิทธิ์สมัครสมาชิกตามโดเมนบริษัท, เพิ่ม rate limit/ล็อกอินผิดหลายครั้ง, และทบทวน PDPA/นโยบายความปลอดภัย
