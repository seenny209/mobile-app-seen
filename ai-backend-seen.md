1. วิเคราะห์โครงสร้างไฟล์เดิม

โปรเจกต์เดิมใน c:\xampp\htdocs\seen-mba เป็น Frontend Prototype ที่ทำงานบนเบราว์เซอร์ล้วน ประกอบด้วย:

index.html — หน้าเว็บหลัก มี 2 ฟอร์มสำคัญคือ:
#diary-form (ฟอร์มบันทึกอาการและไดอารี่รูปถ่าย)
#plant-form (ฟอร์ม Modal สำหรับเพิ่ม/แก้ไขต้นไม้)
css/variables.css, css/base.css, css/components.css — ไฟล์ตกแต่งหน้าตา UI (ไม่ต้องแก้ไข)
js/mockData.js — ข้อมูลจำลองสำหรับแสดงผลบนหน้าเว็บ
js/validation.js — ตรวจสอบฟอร์มฝั่งเบราว์เซอร์ (Client-side Validation)
js/app.js — เดิมใช้ e.preventDefault() เพื่อดักการส่งฟอร์มทั้งหมดไว้ในหน่วยความจำของเบราว์เซอร์ ทำให้ข้อมูลไม่ถูกส่งไปยัง Server
2. ส่วนที่ปรับเปลี่ยนเพื่อเชื่อมต่อ PHP
กำหนดปลายทางให้ <form> ใน index.html:
#diary-form เพิ่ม action="process_diary.php" method="POST" enctype="multipart/form-data" และเพิ่ม <input type="hidden" id="diary-plant-name" name="plantName"> เพื่อส่งชื่อต้นไม้ที่กำลังดูอยู่ไปด้วย
#plant-form เพิ่ม action="process_plant.php" method="POST"
ปรับพฤติกรรมการ Submit ใน js/app.js:
ใน renderPlantDetail() ให้เติมค่า plant.name ลงใน #diary-plant-name
ใน Event submit ของทั้ง plantForm และ diaryForm เปลี่ยนมาเรียก e.preventDefault() เฉพาะตอนที่ Client-side Validation ไม่ผ่าน เพื่อให้เมื่อข้อมูลถูกต้อง ฟอร์มจะถูกส่งไปยังไฟล์ .php ตามปกติ
สร้างไฟล์ PHP ฝั่ง Server (Vanilla PHP) แยกเป็น 3 ไฟล์เพื่อให้โค้ดอ่านง่ายและไม่ซ้ำซ้อน:
includes/form_helpers.php — ฟังก์ชันกลางสำหรับป้องกัน XSS (e()) และสร้างหน้าแสดงผลลัพธ์ที่ใช้ CSS เดิมของเว็บ
process_plant.php — ตัวรับและตรวจสอบข้อมูลจาก #plant-form
process_diary.php — ตัวรับและตรวจสอบข้อมูลจาก #diary-form
3–6. คำอธิบายไฟล์ทุกไฟล์ที่แก้ไขและสร้างใหม่ (สำหรับผู้เริ่มต้น)
1) index.html
เพิ่ม action="..." เพื่อบอกว่าเมื่อกดปุ่ม Submit ให้ส่งข้อมูลไปที่ไฟล์ PHP ไหน
เพิ่ม method="POST" เพื่อส่งข้อมูลผ่าน HTTP POST (ไม่ให้ข้อมูลไปโผล่บน URL เหมือน GET)
ใน #diary-form เพิ่ม enctype="multipart/form-data" เพราะฟอร์มนี้มีช่องอัปโหลดไฟล์รูปภาพ (<input type="file">)
2) js/app.js
เดิมมีคำสั่ง e.preventDefault() อยู่บรรทัดแรกของ submit ทำให้เบราว์เซอร์หยุดส่งฟอร์มไปที่ Server
แก้ไขให้ e.preventDefault() ทำงานเฉพาะตอนที่ validatePlantForm(...) หรือ validateDiaryForm(...) คืนค่า false เท่านั้น
3) includes/form_helpers.php
e(string $value): เรียกใช้ htmlspecialchars($value, ENT_QUOTES, 'UTF-8') เพื่อแปลงอักขระอันตราย เช่น <, >, " ให้กลายเป็นตัวอักษรธรรมดา ป้องกันการฝังโค้ด JavaScript (XSS) เวลานำข้อความของผู้ใช้มาแสดงใน HTML
mapHealthLabel(string $status): แปลงค่าสถานะภาษาอังกฤษ (healthy, watch, issue) เป็นภาษาไทยให้อ่านง่าย
renderResultPage(...): สร้างหน้า HTML แสดงรายการข้อผิดพลาด (ถ้าตรวจไม่ผ่าน) หรือตารางสรุปข้อมูลที่ผู้ใช้ส่งมา (ถ้าตรวจผ่าน) พร้อมป้ายแจ้งเตือนชัดเจนว่า ยังไม่มีการบันทึกลงฐานข้อมูลจริง
4) process_plant.php
ตรวจสอบ Method: เช็ก $_SERVER['REQUEST_METHOD'] === 'POST' เพื่อป้องกันการเปิดไฟล์นี้ตรงๆ ผ่าน URL
รับข้อมูลและตัดช่องว่าง: อ่านค่าจาก $_POST และใช้ trim() ตัดช่องว่างหัว-ท้าย
Server-side Validation (ตรวจสอบข้อมูลฝั่ง Server):
name และ species: ต้องไม่ว่าง และยาวอย่างน้อย 2 ตัวอักษร (mb_strlen(..., 'UTF-8'))
location: ต้องเป็นหนึ่งในตัวเลือกที่กำหนดไว้ในรายการ (in_array)
acquiredDate: ต้องเป็นวันที่รูปแบบ Y-m-d ที่ถูกต้อง (DateTime::createFromFormat) และไม่เกินวันปัจจุบัน
waterIntervalDays: ต้องเป็นจำนวนเต็มระหว่าง 1–90 (filter_var + FILTER_VALIDATE_INT)
fertilizeIntervalDays: ถ้ากรอกมา ต้องเป็นจำนวนเต็มระหว่าง 1–180
healthStatus: ต้องเป็น healthy, watch หรือ issue เท่านั้น
แสดงผล: ส่งข้อมูลที่ผ่านการตรวจสอบไปแสดงผ่าน renderResultPage() โดยทุกค่าจากผู้ใช้จะถูก Escape ด้วย htmlspecialchars
5) process_diary.php
ตรวจสอบ Method: เช็ก $_SERVER['REQUEST_METHOD'] === 'POST'
ตรวจสอบข้อมูลข้อความ:
note: ต้องไม่ว่าง และยาวอย่างน้อย 3 ตัวอักษร
health: ต้องอยู่ในกลุ่ม healthy, watch, issue
ตรวจสอบไฟล์แนบ ($_FILES['photo']):
ถ้าผู้ใช้ไม่ได้แนบไฟล์ (UPLOAD_ERR_NO_FILE) ระบบอนุญาตให้ผ่านได้
ถ้ามีการแนบไฟล์ จะตรวจว่าอัปโหลดสมบูรณ์ (UPLOAD_ERR_OK), ขนาดไม่เกิน 5 MB, และตรวจ MIME Type จริงของไฟล์ฝั่ง Server ด้วย finfo_open(FILEINFO_MIME_TYPE) ว่าเป็นไฟล์ภาพ (image/jpeg, image/png, image/webp, image/gif) เท่านั้น
หมายเหตุ: ยังไม่มีการย้ายไฟล์เก็บลงดิสก์หรือฐานข้อมูลจริง แสดงเพียงข้อมูลสรุปของไฟล์ที่ส่งมาเท่านั้น
ผลการตรวจสอบหลังแก้ไข
ตรวจสอบไวยากรณ์ PHP (php -l) ด้วย PHP 8.2.12 บนเครื่อง: ผ่านทั้ง 3 ไฟล์ (includes/form_helpers.php, process_plant.php, process_diary.php) ไม่พบ Syntax Error
ทดสอบจำลองส่ง POST ผ่าน PHP CLI:
process_plant.php (ข้อมูลถูกต้อง + ทดสอบส่ง <script>alert(1)</script>): ผ่านการตรวจสอบและ Escape เป็น &lt;script&gt;alert(1)&lt;/script&gt;
process_plant.php (ข้อมูลไม่ถูกต้อง): ตรวจจับ Error ฝั่ง Server และแสดงสถานะ ไม่ผ่านการตรวจสอบ
process_diary.php (ข้อมูลถูกต้อง + ทดสอบแท็ก HTML): ผ่านการตรวจสอบและ Escape ข้อความเรียบร้อย
7. ขั้นตอนทดสอบด้วย XAMPP
เปิด XAMPP Control Panel แล้วกด Start ที่โมดูล Apache (ยังไม่ต้องเปิด MySQL)
ตรวจสอบว่าไฟล์โปรเจกต์อยู่ในโฟลเดอร์ C:\xampp\htdocs\seen-mba
เปิดเบราว์เซอร์แล้วเข้าไปที่: http://localhost/seen-mba/index.html
ทดสอบฟอร์มเพิ่มต้นไม้:
กดปุ่ม + เพิ่มต้นไม้ กรอกข้อมูลให้ครบแล้วกดส่ง ระบบจะพาไปที่ http://localhost/seen-mba/process_plant.php และแสดงข้อมูลที่ส่งมา
ทดสอบฟอร์มไดอารี่:
ไปที่เมนู ต้นไม้ของฉัน → เลือกต้นไม้สักต้น → กรอกรายละเอียดในฟอร์ม "บันทึกอาการและไดอารี่รูปถ่าย" (ลองแนบหรือไม่แนบรูปก็ได้) แล้วกดส่ง ระบบจะพาไปที่ http://localhost/seen-mba/process_diary.php
ทดสอบ Server-side Validation & XSS:
ลองเปิด http://localhost/seen-mba/process_plant.php โดยตรง (GET) จะพบข้อความแจ้งเตือนว่าต้องส่งผ่าน POST
ลองกรอก <script>alert('test')</script> ในช่องชื่อหรือหมายเหตุ ระบบจะแสดงผลเป็นตัวอักษรธรรมดาโดยไม่รันสคริปต์