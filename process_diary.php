<?php
/**
 * process_diary.php
 * PHP Form Handler สำหรับรับ ตรวจสอบ และบันทึกข้อมูลไดอารี่ต้นไม้ลง MySQL/MariaDB ด้วย PDO
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/form_helpers.php';

$noticeText = 'เชื่อมต่อฐานข้อมูล MySQL/MariaDB ด้วย PDO และ Prepared Statements เรียบร้อยแล้ว';

// 1. ตรวจสอบว่าเข้ามาด้วย HTTP POST หรือไม่
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    renderResultPage(
        'ไม่สามารถเข้าถึงหน้านี้โดยตรง',
        ['กรุณาส่งข้อมูลผ่านฟอร์ม "บันทึกอาการและไดอารี่" จากหน้าหลัก (ต้องใช้เมธอด POST)'],
        [],
        $noticeText
    );
    exit;
}

// 2. รับค่าจาก $_POST
$plantIdRaw = trim((string) ($_POST['plantId'] ?? ''));
$plantName  = trim((string) ($_POST['plantName'] ?? ''));
$note       = trim((string) ($_POST['note'] ?? ''));
$health     = trim((string) ($_POST['health'] ?? 'healthy'));

// 3. ตรวจสอบความถูกต้องของข้อมูลฝั่ง Server (Server-side Validation)
$errors = [];

$plantId = filter_var(
    $plantIdRaw,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if ($plantId === false) {
    $errors[] = 'ไม่พบรหัสต้นไม้ที่ต้องการบันทึก กรุณาเลือกต้นไม้จากหน้ารายการอีกครั้ง';
}

if ($note === '') {
    $errors[] = 'กรุณากรอกรายละเอียดหรืออาการที่พบ';
} elseif (mb_strlen($note, 'UTF-8') < 3) {
    $errors[] = 'รายละเอียดหรืออาการที่พบต้องมีอย่างน้อย 3 ตัวอักษร';
} elseif (mb_strlen($note, 'UTF-8') > 5000) {
    $errors[] = 'รายละเอียดหรืออาการที่พบต้องไม่เกิน 5,000 ตัวอักษร';
}

$allowedHealth = ['healthy', 'watch', 'issue'];
if (!in_array($health, $allowedHealth, true)) {
    $errors[] = 'สถานะสุขภาพที่เลือกไม่ถูกต้อง';
}

// ตรวจสอบไฟล์แนบ (ถ้าผู้ใช้เลือกอัปโหลด)
$photoSummary = 'ไม่ได้แนบรูปภาพ';
$pendingUpload = null;
$mimeToExt = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['photo'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'เกิดข้อผิดพลาดในการรับไฟล์รูปภาพ (รหัสข้อผิดพลาด: ' . (int) $file['error'] . ')';
    } else {
        $maxBytes = 5 * 1024 * 1024; // 5 MB
        if ((int) $file['size'] > $maxBytes) {
            $errors[] = 'ขนาดไฟล์รูปภาพต้องไม่เกิน 5 MB';
        }

        // ตรวจสอบชนิดไฟล์จริงฝั่ง Server
        $mimeType = '';
        if (function_exists('finfo_open') && is_uploaded_file($file['tmp_name'])) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_file($finfo, $file['tmp_name']);
                if (is_string($detected)) {
                    $mimeType = $detected;
                }
                finfo_close($finfo);
            }
        }

        if (!isset($mimeToExt[$mimeType])) {
            $errors[] = 'กรุณาเลือกไฟล์รูปภาพที่รองรับเท่านั้น (JPG, PNG, WEBP, GIF)';
        } else {
            $pendingUpload = [
                'tmp_name' => $file['tmp_name'],
                'ext'      => $mimeToExt[$mimeType],
                'origName' => (string) $file['name'],
                'mime'     => $mimeType,
                'sizeKB'   => number_format(((int) $file['size']) / 1024, 1),
            ];
        }
    }
}

$newDiaryId = null;
$verifiedPlantName = $plantName;
$savedPhotoPath = null;

// 4. ตรวจสอบต้นไม้ในฐานข้อมูลและบันทึกไดอารี่ด้วย PDO Prepared Statements
if (count($errors) === 0 && $plantId !== false) {
    try {
        $pdo = getDbConnection();

        $checkStmt = $pdo->prepare(
            'SELECT id, name FROM plants WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $checkStmt->execute([
            ':id'      => (int) $plantId,
            ':user_id' => DEFAULT_USER_ID,
        ]);
        $plantRow = $checkStmt->fetch();

        if ($plantRow === false) {
            $errors[] = 'ไม่พบข้อมูลต้นไม้ที่ระบุในระบบ';
        } else {
            $verifiedPlantName = (string) $plantRow['name'];

            if ($pendingUpload !== null) {
                $uploadDir = __DIR__ . '/uploads/diary';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $filename = sprintf(
                    'diary_%s_%s.%s',
                    date('Ymd'),
                    bin2hex(random_bytes(8)),
                    $pendingUpload['ext']
                );
                $targetPath = $uploadDir . '/' . $filename;
                if (!move_uploaded_file($pendingUpload['tmp_name'], $targetPath)) {
                    $errors[] = 'ไม่สามารถบันทึกไฟล์รูปภาพลงเซิร์ฟเวอร์ได้';
                } else {
                    $savedPhotoPath = 'uploads/diary/' . $filename;
                    $photoSummary = $pendingUpload['origName'] . ' (' . $pendingUpload['mime'] . ', ' . $pendingUpload['sizeKB'] . ' KB)';
                }
            }

            if (count($errors) === 0) {
                $insertStmt = $pdo->prepare('
                    INSERT INTO diary_entries (
                        plant_id, user_id, entry_date, health_status, note, photo_path
                    ) VALUES (
                        :plant_id, :user_id, CURDATE(), :health_status, :note, :photo_path
                    )
                ');
                $insertStmt->execute([
                    ':plant_id'      => (int) $plantId,
                    ':user_id'       => DEFAULT_USER_ID,
                    ':health_status' => $health,
                    ':note'          => $note,
                    ':photo_path'    => $savedPhotoPath,
                ]);
                $newDiaryId = (int) $pdo->lastInsertId();
            }
        }
    } catch (Throwable $e) {
        error_log('Insert diary failed: ' . $e->getMessage());
        $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูลลงฐานข้อมูล กรุณาลองใหม่อีกครั้ง';
    }
}

$backUrl = ($plantId !== false) ? 'index.php?plant_id=' . (int) $plantId . '#plant-detail' : 'index.php';

// 5. เตรียมข้อมูลสำหรับแสดงผล (ป้องกัน XSS ด้วย htmlspecialchars ใน renderResultPage)
$submittedItems = [
    'สถานะการบันทึก'         => $newDiaryId !== null ? 'บันทึกข้อมูลลงฐานข้อมูลสำเร็จ (รหัส #' . $newDiaryId . ')' : 'ไม่สำเร็จ',
    'ต้นไม้ที่บันทึก'         => $verifiedPlantName !== '' ? $verifiedPlantName : 'ไม่ได้ระบุ',
    'รายละเอียด / อาการที่พบ' => $note,
    'สถานะสุขภาพล่าสุด'      => mapHealthLabel($health),
    'ไฟล์รูปภาพที่แนบ'       => $photoSummary,
];

renderResultPage(
    'ผลการบันทึกไดอารี่',
    $errors,
    $submittedItems,
    $noticeText,
    $backUrl
);
