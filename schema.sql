-- ============================================================================
-- BaiMai — Personal Plant Care System
-- Database Schema & Sample Test Data (MySQL / MariaDB for XAMPP)
-- Charset: utf8mb4 / utf8mb4_unicode_ci (รองรับภาษาไทยและ Emoji)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS `baimai_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `baimai_db`;

-- ล้างตารางเดิมตามลำดับ Foreign Key (สำหรับรันทดสอบซ้ำได้)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `diary_entries`;
DROP TABLE IF EXISTS `care_logs`;
DROP TABLE IF EXISTS `care_schedules`;
DROP TABLE IF EXISTS `plants`;
DROP TABLE IF EXISTS `plant_guides`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. ตาราง users (ผู้ใช้งานระบบ — รองรับ NFR3 และ Quiet Hours)
-- ============================================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `display_name` VARCHAR(80) NOT NULL,
  `quiet_start` TIME NULL DEFAULT '22:00:00' COMMENT 'เวลาเริ่มงดแจ้งเตือน',
  `quiet_end` TIME NULL DEFAULT '07:00:00' COMMENT 'เวลาสิ้นสุดงดแจ้งเตือน',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. ตาราง plant_guides (ฐานข้อมูลคำแนะนำพันธุ์ไม้ — รองรับ F4 และ US1)
-- ============================================================================
CREATE TABLE `plant_guides` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `species_name` VARCHAR(120) NOT NULL,
  `emoji` VARCHAR(16) NOT NULL DEFAULT '🌿',
  `default_water_days` SMALLINT UNSIGNED NOT NULL,
  `default_fertilize_days` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `light_guide` VARCHAR(150) NOT NULL,
  `humidity_guide` VARCHAR(100) NOT NULL,
  `care_tip` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plant_guides_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. ตาราง plants (ข้อมูลต้นไม้ของผู้ใช้ — รองรับ F1, F6, NFR3)
-- ============================================================================
CREATE TABLE `plants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `guide_id` INT UNSIGNED NULL DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL COMMENT 'ชื่อเล่นต้นไม้',
  `species` VARCHAR(120) NOT NULL COMMENT 'ชนิดหรือสายพันธุ์',
  `emoji` VARCHAR(16) NOT NULL DEFAULT '🌿',
  `location` VARCHAR(80) NOT NULL COMMENT 'ตำแหน่งที่วาง เช่น ห้องนั่งเล่น, ระเบียง',
  `photo_path` VARCHAR(255) NULL DEFAULT NULL COMMENT 'พาธไฟล์รูปประจำต้นไม้',
  `acquired_date` DATE NOT NULL COMMENT 'วันที่ได้มา',
  `health_status` ENUM('healthy', 'watch', 'issue') NOT NULL DEFAULT 'healthy' COMMENT 'สถานะสุขภาพปัจจุบัน',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_plants_user_id` (`user_id`),
  KEY `idx_plants_user_health` (`user_id`, `health_status`),
  KEY `idx_plants_guide_id` (`guide_id`),
  CONSTRAINT `fk_plants_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_plants_guide`
    FOREIGN KEY (`guide_id`) REFERENCES `plant_guides` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. ตาราง care_schedules (ตารางดูแลและแจ้งเตือน — รองรับ F2, F6, US2)
-- ============================================================================
CREATE TABLE `care_schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` INT UNSIGNED NOT NULL,
  `care_type` ENUM('water', 'fertilize', 'spray', 'repot') NOT NULL,
  `interval_days` SMALLINT UNSIGNED NOT NULL COMMENT 'รอบการดูแล (จำนวนวัน)',
  `next_due_date` DATE NOT NULL COMMENT 'วันครบกำหนดครั้งถัดไป',
  `last_done_at` DATETIME NULL DEFAULT NULL COMMENT 'วันเวลาที่ดูแลล่าสุด',
  `snoozed_until` DATE NULL DEFAULT NULL COMMENT 'วันที่เลื่อนออกไป (ถ้ามี)',
  `reminder_time` TIME NOT NULL DEFAULT '08:00:00' COMMENT 'เวลาที่ต้องการให้แจ้งเตือน',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = เปิดใช้งาน, 0 = ปิดชั่วคราว',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schedule_plant_type` (`plant_id`, `care_type`),
  KEY `idx_schedules_due` (`is_active`, `next_due_date`),
  CONSTRAINT `fk_schedules_plant`
    FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. ตาราง care_logs (ประวัติการดูแล — รองรับ F3, US3)
-- ============================================================================
CREATE TABLE `care_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` INT UNSIGNED NOT NULL,
  `schedule_id` INT UNSIGNED NULL DEFAULT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `care_type` ENUM('water', 'fertilize', 'spray', 'repot') NOT NULL,
  `action_status` ENUM('done', 'skipped') NOT NULL DEFAULT 'done' COMMENT 'ทำแล้ว หรือ ข้ามรอบ',
  `performed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `note` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_care_logs_plant_date` (`plant_id`, `performed_at`),
  KEY `idx_care_logs_user_date` (`user_id`, `performed_at`),
  KEY `idx_care_logs_schedule` (`schedule_id`),
  CONSTRAINT `fk_care_logs_plant`
    FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_care_logs_schedule`
    FOREIGN KEY (`schedule_id`) REFERENCES `care_schedules` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_care_logs_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. ตาราง diary_entries (ไดอารี่และอัลบั้มรูป — รองรับ F5, US4)
-- ============================================================================
CREATE TABLE `diary_entries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plant_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `entry_date` DATE NOT NULL,
  `health_status` ENUM('healthy', 'watch', 'issue') NOT NULL DEFAULT 'healthy',
  `note` TEXT NOT NULL,
  `photo_path` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_diary_plant_date` (`plant_id`, `entry_date`),
  KEY `idx_diary_user` (`user_id`),
  CONSTRAINT `fk_diary_plant`
    FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_diary_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- ข้อมูลจำลองสำหรับทดสอบ (Sample Seed Data)
-- ============================================================================

-- 1) ผู้ใช้งานจำลอง (รหัสผ่านตัวอย่าง: password123 ในรูปแบบ bcrypt hash)
INSERT INTO `users` (`id`, `email`, `password_hash`, `display_name`, `quiet_start`, `quiet_end`) VALUES
(1, 'mint@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'มิ้นท์ (มือใหม่หัดปลูก)', '22:00:00', '07:00:00'),
(2, 'ton@example.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ต้น (คนทำงาน)',         '23:00:00', '06:30:00');

-- 2) ฐานข้อมูลคำแนะนำพันธุ์ไม้ (อ้างอิงจาก PLANT_GUIDE ใน js/mockData.js)
INSERT INTO `plant_guides` (`id`, `slug`, `species_name`, `emoji`, `default_water_days`, `default_fertilize_days`, `light_guide`, `humidity_guide`, `care_tip`) VALUES
(1, 'monstera',     'มอนสเตอร่า (Monstera Deliciosa)', '🌿', 4,  14, 'แสงรำไร / แดดเช้าอ่อนๆ',          'ปานกลาง-สูง (50–70%)', 'รอให้หน้าดินแห้งประมาณ 1–2 นิ้วก่อนรดน้ำครั้งถัดไป'),
(2, 'snake-plant',  'ลิ้นมังกร (Snake Plant)',         '🪴', 7,  30, 'แสงน้อยถึงแดดรำไร',               'ต่ำ-ปานกลาง',          'ทนแล้งได้ดี ระวังอย่ารดน้ำบ่อยเกินไปจะทำให้รากเน่า'),
(3, 'rubber-plant', 'ยางอินเดีย (Rubber Plant)',       '🌱', 5,  21, 'แสงสว่างมาก (ไม่โดนแดดตรงจัด)',   'ปานกลาง',              'เช็ดฝุ่นบนใบเป็นประจำเพื่อให้สังเคราะห์แสงได้ดี'),
(4, 'zz-plant',     'กวักมรกต (ZZ Plant)',             '🍃', 10, 30, 'แสงน้อยถึงปานกลาง',               'ต่ำ-ปานกลาง',          'มีหัวใต้ดินเก็บน้ำได้ดี ควรรดเมื่อดินแห้งสนิท'),
(5, 'cactus',       'แคคตัส (Cactus)',                 '🌵', 7,  30, 'แดดจัดอย่างน้อย 4–6 ชม./วัน',     'ต่ำ',                  'ใช้ดินโปร่งระบายน้ำไว รดน้ำเฉพาะตอนดินแห้งสนิท');

-- 3) ต้นไม้จำลอง (ใช้ CURDATE() เพื่อให้งานวันนี้/เกินกำหนดใช้งานได้ทันทีที่ Import)
INSERT INTO `plants` (`id`, `user_id`, `guide_id`, `name`, `species`, `emoji`, `location`, `photo_path`, `acquired_date`, `health_status`, `notes`) VALUES
(1, 1, 1, 'น้องมอนมุมห้อง', 'มอนสเตอร่า (Monstera Deliciosa)', '🌿', 'ห้องนั่งเล่น', NULL, DATE_SUB(CURDATE(), INTERVAL 45 DAY), 'watch',   'ปลายใบล่างมีสีเหลืองเล็กน้อย รอสังเกตอาการ'),
(2, 1, 3, 'ยางอินเดียดำ',   'ยางอินเดีย (Rubber Plant)',       '🌱', 'ระเบียง',     NULL, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'healthy', 'โดนแดดเช้า 07:00-10:00 น.'),
(3, 1, 2, 'พี่มังกร',       'ลิ้นมังกร (Snake Plant)',         '🪴', 'ห้องนอน',     NULL, DATE_SUB(CURDATE(), INTERVAL 90 DAY), 'healthy', 'ฟอกอากาศในห้องนอน รดน้ำสัปดาห์ละครั้ง'),
(4, 1, 5, 'หนามจิ๋ว',        'แคคตัส (Cactus)',                 '🌵', 'โต๊ะทำงาน',   NULL, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'issue',   'โคนต้นนิ่มเล็กน้อย สงสัยความชื้นสะสม'),
(5, 2, 4, 'กวักมรกตโต๊ะคอม', 'กวักมรกต (ZZ Plant)',             '🍃', 'โต๊ะทำงาน',   NULL, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 'healthy', 'วางมุมห้องทำงาน ไม่ต้องรดน้ำบ่อย');

-- 4) ตารางดูแลและแจ้งเตือน (ครอบคลุม เกินกำหนด / วันนี้ / ถัดไป และประเภท water, fertilize, spray)
INSERT INTO `care_schedules` (`id`, `plant_id`, `care_type`, `interval_days`, `next_due_date`, `last_done_at`, `snoozed_until`, `reminder_time`, `is_active`) VALUES
-- น้องมอนมุมห้อง: รดน้ำเกินกำหนด 1 วัน, ใส่ปุ๋ยอีก 3 วัน
(1, 1, 'water',     4,  DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 08:15:00'), NULL, '08:00:00', 1),
(2, 1, 'fertilize', 14, DATE_ADD(CURDATE(), INTERVAL 3 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 11 DAY), ' 08:20:00'), NULL, '08:00:00', 1),
-- ยางอินเดียดำ: รดน้ำวันนี้ และใส่ปุ๋ยวันนี้
(3, 2, 'water',     5,  CURDATE(),                           CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 07:45:00'), NULL, '07:30:00', 1),
(4, 2, 'fertilize', 21, CURDATE(),                           CONCAT(DATE_SUB(CURDATE(), INTERVAL 21 DAY), ' 08:00:00'), NULL, '08:00:00', 1),
-- พี่มังกร: รดน้ำอีก 2 วัน
(5, 3, 'water',     7,  DATE_ADD(CURDATE(), INTERVAL 2 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 09:00:00'), NULL, '09:00:00', 1),
-- หนามจิ๋ว: รดน้ำวันนี้ และพ่นยาเชื้อรา/แมลงอีก 2 วัน
(6, 4, 'water',     7,  CURDATE(),                           CONCAT(DATE_SUB(CURDATE(), INTERVAL 7 DAY), ' 08:30:00'), NULL, '08:30:00', 1),
(7, 4, 'spray',     14, DATE_ADD(CURDATE(), INTERVAL 2 DAY), NULL,                                                   NULL, '18:00:00', 1),
-- กวักมรกตโต๊ะคอม (ของ user 2): รดน้ำอีก 4 วัน
(8, 5, 'water',     10, DATE_ADD(CURDATE(), INTERVAL 4 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 6 DAY), ' 08:00:00'), NULL, '08:00:00', 1);

-- 5) ประวัติการดูแลย้อนหลัง
INSERT INTO `care_logs` (`plant_id`, `schedule_id`, `user_id`, `care_type`, `action_status`, `performed_at`, `note`) VALUES
(1, 1, 1, 'water',     'done',    CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 08:15:00'), 'รดน้ำพอชุ่ม'),
(1, 2, 1, 'fertilize', 'done',    CONCAT(DATE_SUB(CURDATE(), INTERVAL 11 DAY), ' 08:20:00'), 'ใส่ปุ๋ยน้ำเจือจาง'),
(2, 3, 1, 'water',     'done',    CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 07:45:00'), 'รดน้ำและเช็ดใบ'),
(3, 5, 1, 'water',     'skipped', CONCAT(DATE_SUB(CURDATE(), INTERVAL 12 DAY), ' 09:00:00'), 'ข้ามเพราะดินยังชื้นอยู่'),
(4, 6, 1, 'water',     'done',    CONCAT(DATE_SUB(CURDATE(), INTERVAL 7 DAY), ' 08:30:00'), 'รดน้ำรอบโคนกระถาง');

-- 6) ไดอารี่และบันทึกอาการ
INSERT INTO `diary_entries` (`plant_id`, `user_id`, `entry_date`, `health_status`, `note`, `photo_path`) VALUES
(1, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'healthy', 'แตกใบใหม่ 1 ใบ สีเขียวสด', NULL),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  'watch',   'พบปลายใบล่างเริ่มเหลือง 1 จุด ลดปริมาณน้ำลงเล็กน้อย', NULL),
(2, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY),  'healthy', 'เช็ดใบและรดน้ำเรียบร้อย ใบแข็งแรงดี', NULL),
(4, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  'issue',   'สังเกตพบคราบขาวเล็กๆ ที่โคนกระถาง แยกออกมารับลมแล้ว', NULL);
