<?php
/**
 * includes/form_helpers.php
 * ฟังก์ชันตัวช่วยกลางสำหรับ PHP Form Handler (Vanilla PHP)
 */

declare(strict_types=1);

/**
 * แปลงอักขระพิเศษให้ปลอดภัยก่อนแสดงผลใน HTML (ป้องกัน XSS)
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * แปลงค่าสถานะสุขภาพจากรหัสเป็นข้อความภาษาไทย
 */
function mapHealthLabel(string $status): string
{
    $labels = [
        'healthy' => 'ปกติ / แข็งแรง',
        'watch'   => 'เฝ้าระวัง',
        'issue'   => 'มีปัญหา / โรค',
    ];

    return $labels[$status] ?? 'ไม่ระบุ';
}

/**
 * แสดงผลหน้าสรุปผลการรับข้อมูลจากฟอร์ม โดยใช้ CSS เดิมของโปรเจกต์
 *
 * @param string               $pageTitle      หัวข้อหน้าผลลัพธ์
 * @param string[]             $errors         รายการข้อผิดพลาดจากการตรวจสอบฝั่ง Server
 * @param array<string,string> $submittedItems ข้อมูลที่ผ่านการตรวจสอบแล้ว (key => value)
 * @param string               $noticeText     ข้อความแจ้งเตือนสถานะการประมวลผล
 */
function renderResultPage(
    string $pageTitle,
    array $errors,
    array $submittedItems,
    string $noticeText,
    string $backUrl = 'index.php'
): void
{
    $hasErrors = count($errors) > 0;
    ?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($pageTitle); ?> — BaiMai</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/variables.css">
  <link rel="stylesheet" href="css/base.css">
  <link rel="stylesheet" href="css/components.css">
</head>
<body>
  <div class="main-wrapper" style="min-height: 100vh;">
    <header class="top-header" style="display: flex;">
      <div class="brand">
        <span aria-hidden="true">🌿</span>
        <span>BaiMai</span>
        <span class="brand-badge">PHP Handler</span>
      </div>
      <a href="<?php echo e($backUrl); ?>" class="btn btn-outline btn-sm">← กลับหน้าหลัก</a>
    </header>

    <div class="demo-banner" role="status">
      <strong>หมายเหตุระบบ:</strong> <?php echo e($noticeText); ?>
    </div>

    <main class="main-content" style="max-width: 760px; margin: 0 auto; width: 100%;">
      <div class="card">
        <div class="section-header" style="margin-bottom: var(--space-4);">
          <div>
            <h1 class="section-title"><?php echo e($pageTitle); ?></h1>
            <p class="section-subtitle">
              <?php echo $hasErrors
                ? 'พบข้อมูลที่ไม่ถูกต้องจากการตรวจสอบฝั่ง Server (PHP)'
                : 'PHP ฝั่ง Server ได้รับและตรวจสอบข้อมูลเรียบร้อยแล้ว'; ?>
            </p>
          </div>
          <span class="badge <?php echo $hasErrors ? 'badge-danger' : 'badge-success'; ?>">
            <?php echo $hasErrors ? 'ไม่ผ่านการตรวจสอบ' : 'ตรวจสอบผ่าน'; ?>
          </span>
        </div>

        <?php if ($hasErrors): ?>
          <div style="margin-bottom: var(--space-5);">
            <h2 style="font-size: var(--font-size-base); margin-bottom: var(--space-2); color: var(--color-danger);">
              รายการที่ต้องแก้ไข:
            </h2>
            <ul style="padding-left: var(--space-5); display: flex; flex-direction: column; gap: var(--space-2);">
              <?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php else: ?>
          <div style="display: flex; flex-direction: column; gap: var(--space-3); margin-bottom: var(--space-5);">
            <?php foreach ($submittedItems as $label => $value): ?>
              <div style="display: flex; justify-content: space-between; gap: var(--space-4); padding-bottom: var(--space-2); border-bottom: 1px solid var(--color-border);">
                <strong style="color: var(--color-text-muted);"><?php echo e($label); ?></strong>
                <span style="text-align: right; word-break: break-word;">
                  <?php echo $value !== '' ? e($value) : '-'; ?>
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div style="display: flex; gap: var(--space-2); flex-wrap: wrap;">
          <a href="<?php echo e($backUrl); ?>" class="btn btn-primary">กลับไปหน้าแรก</a>
        </div>
      </div>
    </main>
  </div>
</body>
</html>
    <?php
}
