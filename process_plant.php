<?php
/**
 * process_plant.php
 * PHP Form Handler สำหรับรับ ตรวจสอบ และบันทึกข้อมูลต้นไม้ใหม่ลง MySQL/MariaDB ด้วย PDO
 * หมายเหตุ: สัปดาห์นี้รองรับเฉพาะการเพิ่มข้อมูลใหม่ (INSERT) ยังไม่รองรับ UPDATE/DELETE
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/form_helpers.php';

$noticeText = 'เชื่อมต่อฐานข้อมูล MySQL/MariaDB ด้วย PDO และ Prepared Statements เรียบร้อยแล้ว';

// 1. ตรวจสอบว่าเข้ามาด้วย HTTP POST หรือไม่
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    renderResultPage(
        'ไม่สามารถเข้าถึงหน้านี้โดยตรง',
        ['กรุณาส่งข้อมูลผ่านฟอร์ม "เพิ่มต้นไม้" จากหน้าหลัก (ต้องใช้เมธอด POST)'],
        [],
        $noticeText
    );
    exit;
}

// 2. รับค่าจาก $_POST และตัดช่องว่างหัว-ท้าย
$plantId               = trim((string) ($_POST['id'] ?? ''));
$guideSlug             = trim((string) ($_POST['guideSlug'] ?? ''));
$name                  = trim((string) ($_POST['name'] ?? ''));
$species               = trim((string) ($_POST['species'] ?? ''));
$location              = trim((string) ($_POST['location'] ?? ''));
$acquiredDate          = trim((string) ($_POST['acquiredDate'] ?? ''));
$waterIntervalRaw      = trim((string) ($_POST['waterIntervalDays'] ?? ''));
$fertilizeIntervalRaw  = trim((string) ($_POST['fertilizeIntervalDays'] ?? ''));
$healthStatus          = trim((string) ($_POST['healthStatus'] ?? 'healthy'));
$notes                 = trim((string) ($_POST['notes'] ?? ''));

// 3. ตรวจสอบความถูกต้องของข้อมูลฝั่ง Server (Server-side Validation)
$errors = [];

if ($plantId !== '') {
    $errors[] = 'ระบบยังไม่เปิดใช้งานการแก้ไขข้อมูลต้นไม้ (UPDATE) ในสัปดาห์นี้ กรุณาเพิ่มเป็นรายการใหม่';
}

if ($name === '') {
    $errors[] = 'กรุณาระบุชื่อเล่นต้นไม้';
} elseif (mb_strlen($name, 'UTF-8') < 2) {
    $errors[] = 'ชื่อเล่นต้นไม้ต้องมีอย่างน้อย 2 ตัวอักษร';
} elseif (mb_strlen($name, 'UTF-8') > 100) {
    $errors[] = 'ชื่อเล่นต้นไม้ต้องไม่เกิน 100 ตัวอักษร';
}

if ($species === '') {
    $errors[] = 'กรุณาระบุชนิดหรือสายพันธุ์';
} elseif (mb_strlen($species, 'UTF-8') < 2) {
    $errors[] = 'ชนิดหรือสายพันธุ์ต้องมีอย่างน้อย 2 ตัวอักษร';
} elseif (mb_strlen($species, 'UTF-8') > 120) {
    $errors[] = 'ชนิดหรือสายพันธุ์ต้องไม่เกิน 120 ตัวอักษร';
}

$allowedLocations = ['ห้องนั่งเล่น', 'ระเบียง', 'โต๊ะทำงาน', 'ห้องนอน', 'สวนหน้าบ้าน'];
if ($location === '') {
    $errors[] = 'กรุณาเลือกตำแหน่งที่วางต้นไม้';
} elseif (!in_array($location, $allowedLocations, true)) {
    $errors[] = 'ตำแหน่งที่วางต้นไม้ไม่ถูกต้อง';
}

if ($acquiredDate === '') {
    $errors[] = 'กรุณาระบุวันที่ได้มา';
} else {
    $dateObj = DateTime::createFromFormat('Y-m-d', $acquiredDate);
    $isValidDate = $dateObj !== false && $dateObj->format('Y-m-d') === $acquiredDate;
    if (!$isValidDate) {
        $errors[] = 'รูปแบบวันที่ได้มาไม่ถูกต้อง';
    } elseif ($acquiredDate > date('Y-m-d')) {
        $errors[] = 'วันที่ได้มาต้องไม่เป็นวันในอนาคต';
    }
}

$waterIntervalDays = filter_var(
    $waterIntervalRaw,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 90]]
);
if ($waterIntervalDays === false) {
    $errors[] = 'รอบรดน้ำต้องเป็นจำนวนเต็มระหว่าง 1 ถึง 90 วัน';
}

$fertilizeIntervalDays = null;
$fertilizeDisplay = 'ไม่ได้ระบุ';
if ($fertilizeIntervalRaw !== '') {
    $validatedFert = filter_var(
        $fertilizeIntervalRaw,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 180]]
    );
    if ($validatedFert === false) {
        $errors[] = 'รอบใส่ปุ๋ยต้องเป็นจำนวนเต็มระหว่าง 1 ถึง 180 วัน';
    } else {
        $fertilizeIntervalDays = (int) $validatedFert;
        $fertilizeDisplay = $fertilizeIntervalDays . ' วัน';
    }
}

$allowedHealth = ['healthy', 'watch', 'issue'];
if (!in_array($healthStatus, $allowedHealth, true)) {
    $errors[] = 'สถานะสุขภาพที่เลือกไม่ถูกต้อง';
}

if (mb_strlen($notes, 'UTF-8') > 2000) {
    $errors[] = 'หมายเหตุเพิ่มเติมต้องไม่เกิน 2,000 ตัวอักษร';
}

$newPlantId = null;

// 4. บันทึกลงฐานข้อมูลด้วย PDO Transaction + Prepared Statements
if (count($errors) === 0) {
    try {
        $pdo = getDbConnection();

        // ค้นหา guide_id และ emoji จาก plant_guides ถ้าผู้ใช้เลือกจากรายการแนะนำ
        $guideId = null;
        $emoji = '🌿';
        if ($guideSlug !== '') {
            $guideStmt = $pdo->prepare('SELECT id, emoji FROM plant_guides WHERE slug = :slug LIMIT 1');
            $guideStmt->execute([':slug' => $guideSlug]);
            $guideRow = $guideStmt->fetch();
            if ($guideRow !== false) {
                $guideId = (int) $guideRow['id'];
                $emoji = (string) $guideRow['emoji'];
            }
        }

        $pdo->beginTransaction();

        $insertPlantSql = '
            INSERT INTO plants (
                user_id, guide_id, name, species, emoji, location,
                acquired_date, health_status, notes
            ) VALUES (
                :user_id, :guide_id, :name, :species, :emoji, :location,
                :acquired_date, :health_status, :notes
            )
        ';
        $plantStmt = $pdo->prepare($insertPlantSql);
        $plantStmt->execute([
            ':user_id'       => DEFAULT_USER_ID,
            ':guide_id'      => $guideId,
            ':name'          => $name,
            ':species'       => $species,
            ':emoji'         => $emoji,
            ':location'      => $location,
            ':acquired_date' => $acquiredDate,
            ':health_status' => $healthStatus,
            ':notes'         => $notes !== '' ? $notes : null,
        ]);

        $newPlantId = (int) $pdo->lastInsertId();

        // สร้างตารางรดน้ำใน care_schedules
        $insertScheduleSql = '
            INSERT INTO care_schedules (
                plant_id, care_type, interval_days, next_due_date, reminder_time, is_active
            ) VALUES (
                :plant_id, :care_type, :interval_days, DATE_ADD(CURDATE(), INTERVAL :due_days DAY), :reminder_time, 1
            )
        ';
        $scheduleStmt = $pdo->prepare($insertScheduleSql);
        $scheduleStmt->execute([
            ':plant_id'      => $newPlantId,
            ':care_type'     => 'water',
            ':interval_days' => (int) $waterIntervalDays,
            ':due_days'      => (int) $waterIntervalDays,
            ':reminder_time' => '08:00:00',
        ]);

        // สร้างตารางใส่ปุ๋ยถ้ามีการระบุ
        if ($fertilizeIntervalDays !== null) {
            $scheduleStmt->execute([
                ':plant_id'      => $newPlantId,
                ':care_type'     => 'fertilize',
                ':interval_days' => $fertilizeIntervalDays,
                ':due_days'      => $fertilizeIntervalDays,
                ':reminder_time' => '08:00:00',
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Insert plant failed: ' . $e->getMessage());
        $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูลลงฐานข้อมูล กรุณาลองใหม่อีกครั้ง';
    }
}

// 5. เตรียมข้อมูลสำหรับแสดงผล (การป้องกัน XSS ด้วย htmlspecialchars อยู่ใน renderResultPage)
$submittedItems = [
    'สถานะการบันทึก'     => $newPlantId !== null ? 'บันทึกข้อมูลลงฐานข้อมูลสำเร็จ (รหัส #' . $newPlantId . ')' : 'ไม่สำเร็จ',
    'ชื่อเล่นต้นไม้'     => $name,
    'ชนิด / สายพันธุ์'   => $species,
    'ตำแหน่งที่วาง'       => $location,
    'วันที่ได้มา'        => $acquiredDate,
    'รอบรดน้ำ'           => $waterIntervalDays !== false ? $waterIntervalDays . ' วัน' : '',
    'รอบใส่ปุ๋ย'          => $fertilizeDisplay,
    'สถานะสุขภาพ'       => mapHealthLabel($healthStatus),
    'หมายเหตุเพิ่มเติม'  => $notes !== '' ? $notes : '-',
];

renderResultPage(
    'ผลการบันทึกข้อมูลต้นไม้',
    $errors,
    $submittedItems,
    $noticeText,
    'index.php#plants'
);
