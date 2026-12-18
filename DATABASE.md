# DATABASE.md — เอกสารออกแบบฐานข้อมูล BaiMai (Personal Plant Care System)

> เอกสารออกแบบฐานข้อมูลสำหรับระบบดูแลต้นไม้ส่วนตัว (**BaiMai**) รองรับ **MySQL / MariaDB** บน **XAMPP** (`utf8mb4_unicode_ci`)  
> อ้างอิงขอบเขตจาก [Requirements (1).md](doce/พิชชากร%20จงรักจิตต์Requirements%20(1).md), [DESIGN.md](DESIGN.md) และไฟล์ต้นแบบ `process_plant.php`, `process_diary.php`, `js/mockData.js`

---

## 1. การวิเคราะห์ข้อมูลที่ระบบจำเป็นต้องจัดเก็บและสมมติฐาน (Data Analysis & Assumptions)

### 1.1 ขอบเขตข้อมูลที่ต้องจัดเก็บ (อ้างอิง v1.0)
จากเอกสาร Requirements v1.0 (F1–F6, US1–US6, NFR3) ระบบต้องจัดเก็บข้อมูลหลัก 6 ส่วน:
1. **ข้อมูลผู้ใช้งานและการตั้งค่าส่วนตัว (`users`)**: รองรับการยืนยันตัวตน (Authentication), การแยกข้อมูลเป็นส่วนตัวเฉพาะเจ้าของบัญชี (`user_id`), การลบบัญชีพร้อมข้อมูลทั้งหมด (US6) และช่วงเวลาเงียบ (`quiet_start`, `quiet_end`) เพื่อลดความรำคาญจากการแจ้งเตือน
2. **ข้อมูลคำแนะนำพันธุ์ไม้มาตรฐาน (`plant_guides`)**: เก็บค่าเริ่มต้นของรอบรดน้ำ รอบใส่ปุ๋ย แสง ความชื้น และเคล็ดลับตามชนิดต้นไม้ เพื่อเติมค่าอัตโนมัติให้มือใหม่เมื่อเพิ่มต้นไม้ (F4, US1)
3. **ข้อมูลต้นไม้ของผู้ใช้ (`plants`)**: เก็บชื่อเล่น สายพันธุ์ ตำแหน่งที่วาง รูปประจำต้นไม้ วันที่ได้มา สถานะสุขภาพปัจจุบัน (`healthy`, `watch`, `issue`) และหมายเหตุ (F1)
4. **ตารางดูแลและแจ้งเตือน (`care_schedules`)**: เก็บรอบการดูแลแต่ละประเภท (รดน้ำ, ใส่ปุ๋ย, พ่นยา, เปลี่ยนกระถาง) วันครบกำหนดถัดไป เวลาแจ้งเตือน และวันที่เลื่อนเตือน (`snoozed_until`) (F2, F6, US2)
5. **ประวัติการดูแล (`care_logs`)**: เก็บบันทึกทุกครั้งที่ผู้ใช้กด "ทำแล้ว" หรือ "ข้าม" พร้อมวันเวลาจริง เพื่อใช้วิเคราะห์ย้อนหลังและคำนวณรอบถัดไป (F3, US3)
6. **ไดอารี่และอัลบั้มรูป (`diary_entries`)**: เก็บไทม์ไลน์บันทึกอาการ รูปถ่าย และสถานะสุขภาพในแต่ละวันของต้นไม้แต่ละต้น (F5, US4)

### 1.2 สมมติฐานในการออกแบบ (Assumptions)
1. **การเก็บรูปภาพ**: เก็บไฟล์รูปจริงไว้บน Server (เช่น `uploads/plants/`, `uploads/diary/`) และเก็บเฉพาะ **Path (`VARCHAR(255)`)** ลงในฐานข้อมูล ไม่เก็บเป็น `BLOB` เพื่อไม่ให้ขนาดฐานข้อมูลโตเร็วและโหลดช้า
2. **ขอบเขต v1.0**:
   - **F7 (ติดตามปัญหาแบบ Issue Ticket แยก)**: ใน v1.0 ใช้คอลัมน์ `health_status` (`healthy`, `watch`, `issue`) ในตาราง `plants` ร่วมกับ `diary_entries` ซึ่งเพียงพอแล้ว จึงไม่สร้างตาราง Issue แยก
   - **F8 (สภาพอากาศตามตำแหน่ง) และฟีเจอร์นอกขอบเขต (AI, IoT, ชุมชน)**: ยังไม่สร้างตารางรองรับใน v1.0
   - **F9 (สำรอง/ส่งออกข้อมูล)**: ทำได้โดยการ Query ข้อมูลจากตารางที่มีอยู่แล้วแปลงเป็น JSON ไม่ต้องมีตารางแยก
3. **ตำแหน่งที่วางต้นไม้ (`location`)**: เก็บเป็น `VARCHAR(80)` ตามค่าที่มีใน Prototype (`ห้องนั่งเล่น`, `ระเบียง`, `โต๊ะทำงาน`, `ห้องนอน`, `สวนหน้าบ้าน`) เพื่อความยืดหยุ่นและลดจำนวนตาราง Master ที่ไม่จำเป็นสำหรับโปรเจกต์ขนาดเล็ก

---

## 2. Entity, Attribute และเหตุผลของการออกแบบ

| # | Entity (Table) | หน้าที่หลัก | เหตุผลของการออกแบบ |
|---|---|---|---|
| 1 | `users` | บัญชีผู้ใช้และเวลาเงียบ | แยกข้อมูลผู้ใช้แต่ละคนตาม NFR3 และรองรับ `ON DELETE CASCADE` เมื่อผู้ใช้ขอลบบัญชี (US6) |
| 2 | `plant_guides` | คู่มือพันธุ์ไม้แนะนำ | เป็น Master Data ขนาดเล็กสำหรับเติมค่ารอบน้ำ/ปุ๋ยอัตโนมัติ (F4, US1) |
| 3 | `plants` | ต้นไม้แต่ละต้นของผู้ใช้ | เก็บข้อมูลโปรไฟล์ต้นไม้ อ้างอิง `user_id` (เจ้าของ) และ `guide_id` (แบบ `NULL` ได้กรณีกรอกพันธุ์เอง) |
| 4 | `care_schedules` | แผนการดูแลและแจ้งเตือน | **แยกออกจาก `plants`** เพราะต้นไม้ 1 ต้นมีได้หลายกิจกรรม (`water`, `fertilize`, `spray`, `repot`) ลดการซ้ำซ้อน (1NF/3NF) และ Query งานวันนี้/เกินกำหนดได้เร็ว |
| 5 | `care_logs` | ประวัติการรดน้ำ/ใส่ปุ๋ย | แยกประวัติออกจากตารางแผน (`care_schedules`) เพื่อเก็บ Log ย้อนหลังได้ไม่จำกัดโดยไม่ทับค่าล่าสุด |
| 6 | `diary_entries` | บันทึกอาการและรูปภาพ | เก็บไทม์ไลน์พัฒนาการของต้นไม้แต่ละต้นแยกตามวันที่ (F5, US4) |

---

## 3. ER Diagram

```mermaid
erDiagram
    users ||--o{ plants : "owns"
    plant_guides ||--o{ plants : "suggests_defaults"
    plants ||--o{ care_schedules : "has_schedules"
    plants ||--o{ care_logs : "has_care_history"
    care_schedules ||--o{ care_logs : "generates_log"
    users ||--o{ care_logs : "performs"
    plants ||--o{ diary_entries : "has_diary"
    users ||--o{ diary_entries : "writes"

    users {
        int id PK
        varchar email UK
        varchar password_hash
        varchar display_name
        time quiet_start
        time quiet_end
        datetime created_at
        datetime updated_at
    }

    plant_guides {
        int id PK
        varchar slug UK
        varchar species_name
        varchar emoji
        smallint default_water_days
        smallint default_fertilize_days
        varchar light_guide
        varchar humidity_guide
        text care_tip
        datetime created_at
    }

    plants {
        int id PK
        int user_id FK
        int guide_id FK
        varchar name
        varchar species
        varchar emoji
        varchar location
        varchar photo_path
        date acquired_date
        enum health_status
        text notes
        datetime created_at
        datetime updated_at
    }

    care_schedules {
        int id PK
        int plant_id FK
        enum care_type
        smallint interval_days
        date next_due_date
        datetime last_done_at
        date snoozed_until
        time reminder_time
        tinyint is_active
        datetime created_at
        datetime updated_at
    }

    care_logs {
        int id PK
        int plant_id FK
        int schedule_id FK
        int user_id FK
        enum care_type
        enum action_status
        datetime performed_at
        varchar note
    }

    diary_entries {
        int id PK
        int plant_id FK
        int user_id FK
        date entry_date
        enum health_status
        text note
        varchar photo_path
        datetime created_at
    }
```

---

## 4. Database Schema & Data Dictionary

การตั้งค่าระดับฐานข้อมูล:
- **Database Name**: `baimai_db`
- **Storage Engine**: `InnoDB` (รองรับ Foreign Key และ Transaction)
- **Charset / Collation**: `utf8mb4` / `utf8mb4_unicode_ci` (รองรับภาษาไทยและ Emoji เช่น 🌿🪴🌵)

### 4.1 ตาราง `users`
| Column | Data Type | Key | Null | Default | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | PK, AI | NO | - | รหัสผู้ใช้ |
| `email` | `VARCHAR(120)` | UNIQUE | NO | - | อีเมลสำหรับเข้าสู่ระบบ |
| `password_hash` | `VARCHAR(255)` | - | NO | - | รหัสผ่านที่เข้ารหัสด้วย `password_hash()` |
| `display_name` | `VARCHAR(80)` | - | NO | - | ชื่อที่แสดงในระบบ |
| `quiet_start` | `TIME` | - | YES | `'22:00:00'` | เวลาเริ่มงดแจ้งเตือน |
| `quiet_end` | `TIME` | - | YES | `'07:00:00'` | เวลาสิ้นสุดงดแจ้งเตือน |
| `created_at` | `DATETIME` | - | NO | `CURRENT_TIMESTAMP` | วันที่สร้างบัญชี |
| `updated_at` | `DATETIME` | - | NO | `CURRENT_TIMESTAMP` | วันที่แก้ไขล่าสุด |

### 4.2 ตาราง `plant_guides`
| Column | Data Type | Key | Null | Default | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | PK, AI | NO | - | รหัสคู่มือพันธุ์ไม้ |
| `slug` | `VARCHAR(60)` | UNIQUE | NO | - | รหัสอ้างอิงสั้น เช่น `monstera` |
| `species_name` | `VARCHAR(120)` | - | NO | - | ชื่อพันธุ์ไม้ (ไทย/อังกฤษ) |
| `emoji` | `VARCHAR(16)` | - | NO | `'🌿'` | ไอคอน Emoji ประจำพันธุ์ |
| `default_water_days` | `SMALLINT UNSIGNED` | - | NO | - | รอบรดน้ำแนะนำ (วัน) |
| `default_fertilize_days` | `SMALLINT UNSIGNED` | - | YES | `NULL` | รอบใส่ปุ๋ยแนะนำ (วัน) |
| `light_guide` | `VARCHAR(150)` | - | NO | - | คำแนะนำเรื่องแสงแดด |
| `humidity_guide` | `VARCHAR(100)` | - | NO | - | คำแนะนำเรื่องความชื้น |
| `care_tip` | `TEXT` | - | YES | `NULL` | เคล็ดลับการดูแลเบื้องต้น |
| `created_at` | `DATETIME` | - | NO | `CURRENT_TIMESTAMP` | วันที่เพิ่มข้อมูล |

### 4.3 ตาราง `plants`
| Column | Data Type | Key | Null | Default | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | PK, AI | NO | - | รหัสต้นไม้ |
| `user_id` | `INT UNSIGNED` | FK, IDX | NO | - | อ้างอิง `users.id` (`ON DELETE CASCADE`) |
| `guide_id` | `INT UNSIGNED` | FK, IDX | YES | `NULL` | อ้างอิง `plant_guides.id` (`ON DELETE SET NULL`) |
| `name` | `VARCHAR(100)` | - | NO | - | ชื่อเล่นต้นไม้ |
| `species` | `VARCHAR(120)` | - | NO | - | ชนิด/สายพันธุ์ (ผู้ใช้แก้ไขเองได้) |
| `emoji` | `VARCHAR(16)` | - | NO | `'🌿'` | ไอคอน Emoji |
| `location` | `VARCHAR(80)` | - | NO | - | ตำแหน่งที่วางต้นไม้ |
| `photo_path` | `VARCHAR(255)` | - | YES | `NULL` | พาธไฟล์รูปประจำต้นไม้ |
| `acquired_date` | `DATE` | - | NO | - | วันที่ได้ต้นไม้มา |
| `health_status` | `ENUM('healthy','watch','issue')` | IDX | NO | `'healthy'` | สถานะสุขภาพปัจจุบัน |
| `notes` | `TEXT` | - | YES | `NULL` | หมายเหตุเพิ่มเติม |
| `created_at` | `DATETIME` | - | NO | `CURRENT_TIMESTAMP` | วันที่บันทึก |
| `updated_at` | `DATETIME` | - | NO | `CURRENT_TIMESTAMP` | วันที่อัปเดตล่าสุด |

### 4.4 ตาราง `care_schedules`
| Column | Data Type | Key | Null | Default | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | PK, AI | NO | - | รหัสตารางดูแล |
| `plant_id` | `INT UNSIGNED` | FK, UQ | NO | - | อ้างอิง `plants.id` (`ON DELETE CASCADE`) |
| `care_type` | `ENUM('water','fertilize','spray','repot')` | UQ | NO | - | ประเภทการดูแล (Unique คู่กับ `plant_id`) |
| `interval_days` | `SMALLINT UNSIGNED` | - | NO | - | รอบความถี่ในการดูแล (จำนวนวัน) |
| `next_due_date` | `DATE` | IDX | NO | - | วันที่ครบกำหนดครั้งถัดไป |
| `last_done_at` | `DATETIME` | - | YES | `NULL` | วันเวลาที่ทำครั้งล่าสุด |
| `snoozed_until` | `DATE` | - | YES | `NULL` | วันที่เลื่อนเตือนออกไป (ถ้ามี) |
| `reminder_time` | `TIME` | - | NO | `'08:00:00'` | เวลาแจ้งเตือนที่ตั้งไว้ |
| `is_active` | `TINYINT(1)` | IDX | NO | `1` | สถานะเปิดใช้งาน (`1`=เปิด, `0`=ปิด) |
| `created_at` | `DATETIME` | - | NO | `CURRENT_TIMESTAMP` | วันที่สร้าง |
| `updated_at` | `DATETIME` | - | NO | `CURRENT_TIMESTAMP` | วันที่อัปเดตล่าสุด |

### 4.5 ตาราง `care_logs`
| Column | Data Type | Key | Null | Default | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | PK, AI | NO | - | รหัสประวัติการดูแล |
| `plant_id` | `INT UNSIGNED` | FK, IDX | NO | - | อ้างอิง `plants.id` (`ON DELETE CASCADE`) |
| `schedule_id` | `INT UNSIGNED` | FK, IDX | YES | `NULL` | อ้างอิง `care_schedules.id` (`ON DELETE SET NULL`) |
| `user_id` | `INT UNSIGNED` | FK, IDX | NO | - | อ้างอิง `users.id` (`ON DELETE CASCADE`) |
| `care_type` | `ENUM('water','fertilize','spray','repot')` | - | NO | - | ประเภทการดูแล |
| `action_status` | `ENUM('done','skipped')` | - | NO | `'done'` | ผลลัพธ์ (`done`=ทำแล้ว, `skipped`=ข้าม) |
| `performed_at` | `DATETIME` | IDX | NO | `CURRENT_TIMESTAMP` | วันเวลาที่บันทึกการดูแล |
| `note` | `VARCHAR(255)` | - | YES | `NULL` | บันทึกเพิ่มเติมสั้นๆ |

### 4.6 ตาราง `diary_entries`
| Column | Data Type | Key | Null | Default | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `INT UNSIGNED` | PK, AI | NO | - | รหัสบันทึกไดอารี่ |
| `plant_id` | `INT UNSIGNED` | FK, IDX | NO | - | อ้างอิง `plants.id` (`ON DELETE CASCADE`) |
| `user_id` | `INT UNSIGNED` | FK, IDX | NO | - | อ้างอิง `users.id` (`ON DELETE CASCADE`) |
| `entry_date` | `DATE` | IDX | NO | - | วันที่ของเหตุการณ์/รูปภาพ |
| `health_status` | `ENUM('healthy','watch','issue')` | - | NO | `'healthy'` | สถานะสุขภาพที่ประเมิน |
| `note` | `TEXT` | - | NO | - | รายละเอียดอาการหรือพัฒนาการ |
| `photo_path` | `VARCHAR(255)` | - | YES | `NULL` | พาธไฟล์รูปภาพแนบ |
| `created_at` | `DATETIME` | - | NO | `CURRENT_TIMESTAMP` | วันเวลาที่สร้างบันทึก |

---

## 5. เหตุผลในการเลือก Data Type และ Index

- **`INT UNSIGNED`**: ใช้กับ Primary Key / Foreign Key เพื่อให้มีพื้นที่เก็บเพียงพอและไม่ติดค่าลบ
- **`SMALLINT UNSIGNED`**: ใช้กับ `interval_days` (เช่น 1–180 วัน) ประหยัดพื้นที่กว่า `INT`
- **`ENUM(...)`**: ใช้กับค่าที่ตายตัวและตรงกับโค้ด Validate ใน `process_plant.php` และ `process_diary.php` (`healthy`, `watch`, `issue` และ `water`, `fertilize`, `spray`, `repot`) ช่วยป้องกันข้อมูลผิดพลาดระดับ DB
- **`DATE` vs `DATETIME`**:
  - ใช้วันที่ล้วน (`DATE`) สำหรับ `acquired_date`, `next_due_date`, `snoozed_until`, `entry_date` เพื่อเปรียบเทียบงาน "วันนี้ / เกินกำหนด" ด้วย `CURDATE()` ได้ตรงไปตรงมา
  - ใช้ `DATETIME` สำหรับ `last_done_at`, `performed_at`, `created_at` เพื่อเก็บเวลาที่แน่นอน
- **`utf8mb4`**: รองรับทั้งภาษาไทยและ Emoji 4-byte (`🌿`, `🌵`, `🪴`) ได้สมบูรณ์โดยไม่เกิดปัญหาอักขระหาย
- **Indexes**:
  - `idx_plants_user_health (user_id, health_status)`: ใช้ดึงจำนวนต้นไม้ทั้งหมดและต้นไม้ที่ควรเฝ้าระวัง (`watch`, `issue`) บน Dashboard
  - `idx_schedules_due (is_active, next_due_date)`: ใช้ดึงงานวันนี้และงานเกินกำหนดอย่างรวดเร็ว
  - `idx_diary_plant_date (plant_id, entry_date)`: ใช้เรียงไทม์ไลน์ไดอารี่ของต้นไม้แต่ละต้น

---

## 6. การใช้งานกับ XAMPP และข้อมูลจำลอง

ไฟล์ SQL ฉบับสมบูรณ์อยู่ที่ [schema.sql](schema.sql) ซึ่งรวมทั้งคำสั่งสร้างฐานข้อมูล ตาราง และข้อมูลจำลอง (Seed Data) ไว้แล้ว:
- ผู้ใช้จำลอง 2 คน (`mint@example.com`, `ton@example.com`)
- คู่มือพันธุ์ไม้ 5 ชนิด (มอนสเตอร่า, ลิ้นมังกร, ยางอินเดีย, กวักมรกต, แคคตัส)
- ต้นไม้จำลอง 5 ต้น พร้อมตารางดูแลที่ใช้ฟังก์ชัน `CURDATE()` เพื่อให้มีทั้งรายการ **เกินกำหนด**, **ครบกำหนดวันนี้**, และ **ถัดไป** ทันทีที่ Import
- ประวัติการดูแล 5 รายการ และบันทึกไดอารี่ 4 รายการ

### วิธี Import บน XAMPP
1. เปิด **XAMPP Control Panel** และกด Start ที่ **Apache** และ **MySQL**
2. เข้า `http://localhost/phpmyadmin`
3. กดแท็บ **Import** -> เลือกไฟล์ `schema.sql` -> กด **Go**

---

## 7. ตรวจสอบความสอดคล้องกับ Functional Requirements (Traceability Matrix)

| รหัส | ความสามารถ / User Story | ตารางและคอลัมน์ที่รองรับ | ผลการตรวจสอบ |
|---|---|---|---|
| **F1** | จัดการข้อมูลต้นไม้ (ชื่อ, ชนิด, รูป, วันที่ได้มา, ตำแหน่ง, หมายเหตุ) | `plants` (`name`, `species`, `photo_path`, `acquired_date`, `location`, `notes`, `health_status`) | ครบถ้วน |
| **F2 / US2** | ตารางดูแลและแจ้งเตือน (รดน้ำ, ใส่ปุ๋ย, พ่นยา, เปลี่ยนกระถาง, เลื่อน/ข้าม) | `care_schedules` (`care_type`, `interval_days`, `next_due_date`, `snoozed_until`, `reminder_time`, `is_active`) + `users` (`quiet_start`, `quiet_end`) | ครบถ้วน |
| **F3 / US3** | บันทึกการดูแลพร้อมวันเวลา และคำนวณรอบถัดไปอัตโนมัติ | `care_logs` (`action_status`, `performed_at`) + อัปเดต `care_schedules.last_done_at` และ `next_due_date` | ครบถ้วน |
| **F4 / US1** | ฐานข้อมูลคำแนะนำตามชนิดต้นไม้และปรับแก้เองได้ | `plant_guides` + `plants.guide_id` (เลือกเติมค่าเริ่มต้นแล้วแก้ไขใน `plants` / `care_schedules` ได้) | ครบถ้วน |
| **F5 / US4** | ไดอารี่และอัลบั้มรูป เรียงไทม์ไลน์ย้อนหลัง | `diary_entries` (`entry_date`, `health_status`, `note`, `photo_path`) | ครบถ้วน |
| **F6 / US5** | แดชบอร์ดภาพรวม (งานวันนี้, เกินกำหนด, ต้นไม้เฝ้าระวัง) | Query จาก `care_schedules` (`next_due_date <= CURDATE()`) และ `plants` (`health_status IN ('watch','issue')`) | ครบถ้วน |
| **NFR3 / US6** | ความปลอดภัย, แยกข้อมูลผู้ใช้, ลบบัญชีพร้อมข้อมูลทั้งหมด | `users.password_hash`, `user_id` FK พร้อม `ON DELETE CASCADE` ทุกตารางข้อมูลผู้ใช้ | ครบถ้วน |
