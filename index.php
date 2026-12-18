<?php
/**
 * index.php
 * หน้าหลักของระบบ BaiMai เชื่อมต่อฐานข้อมูล MySQL/MariaDB ด้วย PDO (Vanilla PHP)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/form_helpers.php';

$dbError = null;
$initialPlants = [];
$initialGuides = [];
$doneTodayCount = 0;

try {
    $pdo = getDbConnection();

    // 1. ดึงข้อมูลคู่มือพันธุ์ไม้แนะนำจากตาราง plant_guides
    $guideStmt = $pdo->query('
        SELECT slug, species_name, emoji, default_water_days, default_fertilize_days,
               light_guide, humidity_guide, care_tip
        FROM plant_guides
        ORDER BY id ASC
    ');
    foreach ($guideStmt->fetchAll() as $row) {
        $initialGuides[] = [
            'id'                    => (string) $row['slug'],
            'name'                  => (string) $row['species_name'],
            'emoji'                 => (string) $row['emoji'],
            'waterIntervalDays'     => (int) $row['default_water_days'],
            'fertilizeIntervalDays' => $row['default_fertilize_days'] !== null ? (int) $row['default_fertilize_days'] : null,
            'light'                 => (string) $row['light_guide'],
            'humidity'              => (string) $row['humidity_guide'],
            'tip'                   => (string) ($row['care_tip'] ?? ''),
        ];
    }

    // 2. ดึงข้อมูลต้นไม้ของผู้ใช้พร้อมตารางดูแล (water / fertilize)
    $plantStmt = $pdo->prepare('
        SELECT
            p.id,
            p.name,
            p.species,
            p.emoji,
            p.location,
            p.acquired_date,
            p.health_status,
            p.notes,
            w.interval_days AS water_interval_days,
            w.next_due_date AS next_water_date,
            DATE(w.last_done_at) AS last_watered_date,
            f.interval_days AS fertilize_interval_days,
            f.next_due_date AS next_fertilize_date
        FROM plants p
        LEFT JOIN care_schedules w
            ON w.plant_id = p.id AND w.care_type = "water" AND w.is_active = 1
        LEFT JOIN care_schedules f
            ON f.plant_id = p.id AND f.care_type = "fertilize" AND f.is_active = 1
        WHERE p.user_id = :user_id
        ORDER BY p.id DESC
    ');
    $plantStmt->execute([':user_id' => DEFAULT_USER_ID]);
    $plantRows = $plantStmt->fetchAll();

    // 3. ดึงบันทึกไดอารี่ของผู้ใช้เรียงจากล่าสุด
    $diaryStmt = $pdo->prepare('
        SELECT id, plant_id, entry_date, health_status, note, photo_path
        FROM diary_entries
        WHERE user_id = :user_id
        ORDER BY entry_date DESC, id DESC
    ');
    $diaryStmt->execute([':user_id' => DEFAULT_USER_ID]);

    $diaryByPlant = [];
    foreach ($diaryStmt->fetchAll() as $entry) {
        $pId = (string) $entry['plant_id'];
        $diaryByPlant[$pId][] = [
            'id'       => (string) $entry['id'],
            'date'     => (string) $entry['entry_date'],
            'note'     => (string) $entry['note'],
            'health'   => (string) $entry['health_status'],
            'photoUrl' => (string) ($entry['photo_path'] ?? ''),
        ];
    }

    foreach ($plantRows as $plant) {
        $pId = (string) $plant['id'];
        $initialPlants[] = [
            'id'                    => $pId,
            'name'                  => (string) $plant['name'],
            'species'               => (string) $plant['species'],
            'emoji'                 => (string) ($plant['emoji'] ?: '🌿'),
            'location'              => (string) $plant['location'],
            'acquiredDate'          => (string) $plant['acquired_date'],
            'waterIntervalDays'     => (int) ($plant['water_interval_days'] ?? 3),
            'fertilizeIntervalDays' => $plant['fertilize_interval_days'] !== null ? (int) $plant['fertilize_interval_days'] : null,
            'nextWaterDate'         => (string) ($plant['next_water_date'] ?? date('Y-m-d')),
            'nextFertilizeDate'     => $plant['next_fertilize_date'] !== null ? (string) $plant['next_fertilize_date'] : null,
            'lastWateredDate'       => $plant['last_watered_date'] !== null ? (string) $plant['last_watered_date'] : null,
            'healthStatus'          => (string) $plant['health_status'],
            'notes'                 => (string) ($plant['notes'] ?? ''),
            'diary'                 => $diaryByPlant[$pId] ?? [],
        ];
    }

    // 4. นับจำนวนงานที่ทำแล้ววันนี้จาก care_logs
    $doneStmt = $pdo->prepare('
        SELECT COUNT(*)
        FROM care_logs
        WHERE user_id = :user_id
          AND action_status = "done"
          AND DATE(performed_at) = CURDATE()
    ');
    $doneStmt->execute([':user_id' => DEFAULT_USER_ID]);
    $doneTodayCount = (int) $doneStmt->fetchColumn();
} catch (Throwable $e) {
    error_log('index.php DB load failed: ' . $e->getMessage());
    $dbError = $e->getMessage();
}

$initialPayload = [
    'plants'         => $initialPlants,
    'guides'         => $initialGuides,
    'doneTodayCount' => $doneTodayCount,
    'dbConnected'    => $dbError === null,
];
$initialJson = json_encode(
    $initialPayload,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BaiMai — ระบบดูแลต้นไม้ส่วนตัว</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/variables.css">
  <link rel="stylesheet" href="css/base.css">
  <link rel="stylesheet" href="css/components.css">
</head>
<body>
  <div class="app-shell">
    <!-- Desktop Sidebar Navigation (>= 960px) -->
    <aside class="sidebar" aria-label="เมนูหลัก">
      <div class="sidebar-brand">
        <span aria-hidden="true">🌿</span>
        <span>BaiMai</span>
        <span class="brand-badge">MySQL</span>
      </div>

      <nav class="sidebar-nav">
        <a href="#dashboard" class="nav-link active" data-route="dashboard">
          <span aria-hidden="true">🏡</span>
          <span>แดชบอร์ดวันนี้</span>
        </a>
        <a href="#plants" class="nav-link" data-route="plants">
          <span aria-hidden="true">🪴</span>
          <span>ต้นไม้ของฉัน</span>
        </a>
        <a href="#schedule" class="nav-link" data-route="schedule">
          <span aria-hidden="true">📅</span>
          <span>ตารางดูแล</span>
        </a>
        <a href="#guide" class="nav-link" data-route="guide">
          <span aria-hidden="true">📖</span>
          <span>คู่มือดูแลต้นไม้</span>
        </a>
        <a href="#settings" class="nav-link" data-route="settings">
          <span aria-hidden="true">⚙️</span>
          <span>ตั้งค่า &amp; ข้อมูลระบบ</span>
        </a>
      </nav>

      <button type="button" class="btn btn-primary" id="btn-add-plant-sidebar">
        + เพิ่มต้นไม้
      </button>
    </aside>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
      <!-- Mobile Top Bar (< 960px) -->
      <header class="top-header">
        <div class="brand">
          <span aria-hidden="true">🌿</span>
          <span>BaiMai</span>
          <span class="brand-badge">MySQL</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm" id="btn-add-plant-mobile">
          + เพิ่มต้นไม้
        </button>
      </header>

      <!-- Database Status Banner -->
      <div class="demo-banner" role="status">
        <?php if ($dbError !== null): ?>
          <strong>ไม่สามารถเชื่อมต่อฐานข้อมูลได้:</strong> <?php echo e($dbError); ?>
        <?php else: ?>
          <strong>เชื่อมต่อฐานข้อมูลจริง (PHP PDO + MySQL/MariaDB):</strong> แสดงข้อมูลต้นไม้และไดอารี่จากฐานข้อมูล <code>baimai_db</code> (ผู้ใช้ตัวอย่าง ID <?php echo e((string) DEFAULT_USER_ID); ?>)
        <?php endif; ?>
      </div>

      <!-- Main Content -->
      <main class="main-content">
        <!-- 1. Dashboard Section (F6, F3) -->
        <section id="section-dashboard" class="page-section active" aria-labelledby="title-dashboard">
          <div class="section-header">
            <div>
              <h1 id="title-dashboard" class="section-title">งานดูแลวันนี้</h1>
              <p class="section-subtitle" id="today-date-label">สรุปงานรดน้ำ ใส่ปุ๋ย และต้นไม้ที่ควรเฝ้าระวัง</p>
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="btn-open-onboarding">
              วิธีใช้งานเบื้องต้น
            </button>
          </div>

          <!-- Summary Stats -->
          <div class="stats-grid" id="dashboard-stats"></div>

          <!-- Checklist -->
          <div class="section-header">
            <h2 class="section-title" style="font-size: var(--font-size-lg);">รายการที่ต้องดูแล</h2>
            <span class="badge badge-info">บันทึกไวใน 1–2 แตะ</span>
          </div>
          <div class="task-list" id="dashboard-task-list"></div>
        </section>

        <!-- 2. My Plants Section (F1) -->
        <section id="section-plants" class="page-section" aria-labelledby="title-plants">
          <div class="section-header">
            <div>
              <h1 id="title-plants" class="section-title">ต้นไม้ของฉัน</h1>
              <p class="section-subtitle">จัดการข้อมูลต้นไม้ ค้นหา และดูประวัติการเติบโต</p>
            </div>
            <button type="button" class="btn btn-primary" id="btn-add-plant-page">
              + เพิ่มต้นไม้ใหม่
            </button>
          </div>

          <!-- Filter Bar -->
          <div class="filter-bar">
            <label for="plant-search" class="sr-only">ค้นหาชื่อต้นไม้</label>
            <input
              type="search"
              id="plant-search"
              class="form-control"
              placeholder="ค้นหาชื่อต้นไม้ หรือชนิด..."
            >
            <label for="plant-filter-status" class="sr-only">กรองตามสถานะ</label>
            <select id="plant-filter-status" class="form-control" style="max-width: 220px;">
              <option value="all">ทุกสถานะสุขภาพ</option>
              <option value="healthy">ปกติ</option>
              <option value="watch">เฝ้าระวัง</option>
              <option value="issue">มีปัญหา/โรค</option>
            </select>
          </div>

          <div class="grid grid-2 grid-3" id="plants-grid"></div>
        </section>

        <!-- 3. Plant Detail & Diary Section (F5, F7) -->
        <section id="section-plant-detail" class="page-section" aria-labelledby="detail-plant-name">
          <div class="section-header">
            <button type="button" class="btn btn-secondary btn-sm" id="btn-back-to-plants">
              ← กลับไปรายการต้นไม้
            </button>
            <div style="display: flex; gap: var(--space-2);">
              <button type="button" class="btn btn-outline btn-sm" id="btn-edit-current-plant">แก้ไข</button>
              <button type="button" class="btn btn-danger-outline btn-sm" id="btn-delete-current-plant">ลบ</button>
            </div>
          </div>

          <div id="plant-detail-card" class="card" style="margin-bottom: var(--space-6);"></div>

          <!-- Diary / Symptom Form -->
          <div class="card" style="margin-bottom: var(--space-6);">
            <h2 class="section-title" style="font-size: var(--font-size-lg); margin-bottom: var(--space-3);">
              บันทึกอาการและไดอารี่รูปถ่าย
            </h2>
            <form id="diary-form" action="process_diary.php" method="POST" enctype="multipart/form-data" novalidate>
              <input type="hidden" id="diary-plant-id" name="plantId">
              <input type="hidden" id="diary-plant-name" name="plantName">
              <div class="form-row">
                <div class="form-group">
                  <label for="diary-note" class="form-label">
                    รายละเอียด / อาการที่พบ <span class="required-mark">*</span>
                  </label>
                  <input
                    type="text"
                    id="diary-note"
                    name="note"
                    class="form-control"
                    placeholder="เช่น แตกใบใหม่ 2 ใบ หรือ พบใบเหลืองโคนต้น"
                    required
                  >
                  <span class="form-error" id="error-diary-note" aria-live="polite"></span>
                </div>

                <div class="form-group">
                  <label for="diary-health" class="form-label">สถานะสุขภาพล่าสุด</label>
                  <select id="diary-health" name="health" class="form-control">
                    <option value="healthy">ปกติ / แข็งแรง</option>
                    <option value="watch">เฝ้าระวัง</option>
                    <option value="issue">พบโรค / แมลง / เหี่ยว</option>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label for="diary-photo" class="form-label">แนบรูปภาพ</label>
                <input type="file" id="diary-photo" name="photo" class="form-control" accept="image/*">
                <span class="form-error" id="error-diary-photo" aria-live="polite"></span>
                <span class="form-hint">รองรับไฟล์ภาพ JPG, PNG, WEBP, GIF ขนาดไม่เกิน 5 MB</span>
              </div>

              <button type="submit" class="btn btn-primary">
                เพิ่มบันทึกในไทม์ไลน์
              </button>
            </form>
          </div>

          <!-- Timeline -->
          <h2 class="section-title" style="font-size: var(--font-size-lg); margin-bottom: var(--space-3);">
            ไทม์ไลน์ย้อนหลัง
          </h2>
          <div class="timeline" id="plant-diary-timeline"></div>
        </section>

        <!-- 4. Schedule Section (F2) -->
        <section id="section-schedule" class="page-section" aria-labelledby="title-schedule">
          <div class="section-header">
            <div>
              <h1 id="title-schedule" class="section-title">ตารางดูแลและแจ้งเตือน</h1>
              <p class="section-subtitle">จัดการรอบรดน้ำและใส่ปุ๋ยที่กำลังจะมาถึง</p>
            </div>
          </div>

          <div class="card" style="margin-bottom: var(--space-4); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: var(--space-3);">
            <div>
              <strong>การแจ้งเตือนแบบรวมกลุ่มรายวัน</strong>
              <p class="form-hint">ลดการรบกวนตามความต้องการผู้ใช้ — ระบบจริงจะส่งแจ้งเตือนตามเวลาที่ตั้ง</p>
            </div>
            <label style="display: inline-flex; align-items: center; gap: var(--space-2); min-height: var(--touch-target);">
              <input type="checkbox" id="toggle-quiet-mode" checked>
              <span>โหมดเงียบหลัง 21:00 น.</span>
            </label>
          </div>

          <div class="task-list" id="schedule-full-list"></div>
        </section>

        <!-- 5. Care Guide Section (F4) -->
        <section id="section-guide" class="page-section" aria-labelledby="title-guide">
          <div class="section-header">
            <div>
              <h1 id="title-guide" class="section-title">คู่มือดูแลต้นไม้เบื้องต้น</h1>
              <p class="section-subtitle">คำแนะนำเริ่มต้น (ปรับเปลี่ยนให้เหมาะกับสภาพแวดล้อมจริงได้)</p>
            </div>
          </div>

          <div class="filter-bar">
            <label for="guide-search" class="sr-only">ค้นหาพันธุ์ไม้ในคู่มือ</label>
            <input type="search" id="guide-search" class="form-control" placeholder="ค้นหาชื่อพันธุ์ไม้ เช่น มอนสเตอร่า, ลิ้นมังกร...">
          </div>

          <div class="grid grid-2 grid-3" id="guide-grid"></div>
        </section>

        <!-- 6. Settings & System Info Section (NFR3, F9) -->
        <section id="section-settings" class="page-section" aria-labelledby="title-settings">
          <div class="section-header">
            <div>
              <h1 id="title-settings" class="section-title">ตั้งค่า &amp; ข้อมูลระบบ</h1>
              <p class="section-subtitle">จัดการและส่งออกข้อมูลต้นไม้จากฐานข้อมูล</p>
            </div>
          </div>

          <div class="grid grid-2">
            <div class="card">
              <h2 style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">สถานะระบบปัจจุบัน</h2>
              <p class="task-meta" style="margin-bottom: var(--space-4);">
                เชื่อมต่อฐานข้อมูล MySQL/MariaDB ผ่าน PHP PDO แล้ว (รองรับการอ่านข้อมูลและเพิ่มข้อมูลใหม่; ฟังก์ชันแก้ไข/ลบ และระบบ Login จะพัฒนาในระยะถัดไป)
              </p>
              <div style="display: flex; flex-wrap: wrap; gap: var(--space-2);">
                <button type="button" class="btn btn-outline" id="btn-export-json">
                  ส่งออกข้อมูล (.json)
                </button>
                <button type="button" class="btn btn-danger-outline" id="btn-reset-demo">
                  รีเฟรชข้อมูลจากฐานข้อมูล
                </button>
              </div>
            </div>

            <div class="card">
              <h2 style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">ข้อมูลผู้ใช้ &amp; ความเป็นส่วนตัว (ตาม NFR3)</h2>
              <p class="task-meta">
                เมื่อพัฒนาระบบ Authentication ในระยะถัดไป ระบบจะรองรับการเข้ารหัสรหัสผ่าน (Hash), การแยกสิทธิ์ข้อมูลรายบัญชี, HTTPS และการลบบัญชีถาวร
              </p>
            </div>
          </div>
        </section>
      </main>
    </div>

    <!-- Mobile Bottom Navigation (< 960px) -->
    <nav class="bottom-nav" aria-label="เมนูหลักบนมือถือ">
      <a href="#dashboard" class="nav-link active" data-route="dashboard">
        <span class="nav-icon" aria-hidden="true">🏡</span>
        <span>วันนี้</span>
      </a>
      <a href="#plants" class="nav-link" data-route="plants">
        <span class="nav-icon" aria-hidden="true">🪴</span>
        <span>ต้นไม้</span>
      </a>
      <a href="#schedule" class="nav-link" data-route="schedule">
        <span class="nav-icon" aria-hidden="true">📅</span>
        <span>ตาราง</span>
      </a>
      <a href="#guide" class="nav-link" data-route="guide">
        <span class="nav-icon" aria-hidden="true">📖</span>
        <span>คู่มือ</span>
      </a>
      <a href="#settings" class="nav-link" data-route="settings">
        <span class="nav-icon" aria-hidden="true">⚙️</span>
        <span>ตั้งค่า</span>
      </a>
    </nav>
  </div>

  <!-- Add Plant Modal (F1, US1) -->
  <div class="modal-backdrop" id="plant-modal" role="dialog" aria-modal="true" aria-labelledby="plant-modal-title">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 class="modal-title" id="plant-modal-title">เพิ่มต้นไม้ใหม่</h2>
        <button type="button" class="modal-close" id="btn-close-plant-modal" aria-label="ปิดหน้าต่าง">✕</button>
      </div>

      <form id="plant-form" action="process_plant.php" method="POST" novalidate>
        <input type="hidden" id="plant-id" name="id">

        <div class="form-group">
          <label for="plant-species-preset" class="form-label">เลือกชนิดต้นไม้ (เติมคำแนะนำอัตโนมัติ)</label>
          <select id="plant-species-preset" name="guideSlug" class="form-control">
            <option value="">-- เลือกจากฐานข้อมูลแนะนำ หรือกรอกเองด้านล่าง --</option>
          </select>
          <span class="form-hint">เลือกชนิดแล้วระบบจะเติมรอบรดน้ำเริ่มต้นให้ และแก้ไขเองได้</span>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="plant-name" class="form-label">
              ชื่อเล่นต้นไม้ <span class="required-mark">*</span>
            </label>
            <input type="text" id="plant-name" name="name" class="form-control" placeholder="เช่น น้องมอนสเตอร่ามุมห้อง" required>
            <span class="form-error" id="error-plant-name" aria-live="polite"></span>
          </div>

          <div class="form-group">
            <label for="plant-species" class="form-label">
              ชนิด / สายพันธุ์ <span class="required-mark">*</span>
            </label>
            <input type="text" id="plant-species" name="species" class="form-control" placeholder="เช่น Monstera Deliciosa" required>
            <span class="form-error" id="error-plant-species" aria-live="polite"></span>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="plant-location" class="form-label">
              ตำแหน่งที่วาง <span class="required-mark">*</span>
            </label>
            <select id="plant-location" name="location" class="form-control" required>
              <option value="">-- เลือกตำแหน่ง --</option>
              <option value="ห้องนั่งเล่น">ห้องนั่งเล่น</option>
              <option value="ระเบียง">ระเบียง</option>
              <option value="โต๊ะทำงาน">โต๊ะทำงาน</option>
              <option value="ห้องนอน">ห้องนอน</option>
              <option value="สวนหน้าบ้าน">สวนหน้าบ้าน</option>
            </select>
            <span class="form-error" id="error-plant-location" aria-live="polite"></span>
          </div>

          <div class="form-group">
            <label for="plant-acquired" class="form-label">
              วันที่ได้มา <span class="required-mark">*</span>
            </label>
            <input type="date" id="plant-acquired" name="acquiredDate" class="form-control" required>
            <span class="form-error" id="error-plant-acquired" aria-live="polite"></span>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="plant-water-days" class="form-label">
              รอบรดน้ำ (ทุกกี่วัน) <span class="required-mark">*</span>
            </label>
            <input type="number" id="plant-water-days" name="waterIntervalDays" class="form-control" min="1" max="90" value="3" required>
            <span class="form-error" id="error-plant-water-days" aria-live="polite"></span>
          </div>

          <div class="form-group">
            <label for="plant-fert-days" class="form-label">รอบใส่ปุ๋ย (ทุกกี่วัน)</label>
            <input type="number" id="plant-fert-days" name="fertilizeIntervalDays" class="form-control" min="1" max="180" value="14">
            <span class="form-error" id="error-plant-fert-days" aria-live="polite"></span>
          </div>
        </div>

        <div class="form-group">
          <label for="plant-health" class="form-label">สถานะสุขภาพปัจจุบัน</label>
          <select id="plant-health" name="healthStatus" class="form-control">
            <option value="healthy">ปกติ</option>
            <option value="watch">เฝ้าระวัง</option>
            <option value="issue">มีปัญหา/โรค</option>
          </select>
        </div>

        <div class="form-group">
          <label for="plant-notes" class="form-label">หมายเหตุเพิ่มเติม</label>
          <textarea id="plant-notes" name="notes" class="form-control" rows="2" placeholder="เช่น ชอบแสงรำไร อย่าให้ดินแฉะเกินไป"></textarea>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" id="btn-cancel-plant-modal">ยกเลิก</button>
          <button type="submit" class="btn btn-primary" id="btn-submit-plant">บันทึกข้อมูล</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Onboarding Modal (NFR2) -->
  <div class="modal-backdrop" id="onboarding-modal" role="dialog" aria-modal="true" aria-labelledby="onboarding-title">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 class="modal-title" id="onboarding-title">ยินดีต้อนรับสู่ BaiMai 🌿</h2>
        <button type="button" class="modal-close" id="btn-close-onboarding" aria-label="ปิดหน้าต่าง">✕</button>
      </div>
      <div style="display: flex; flex-direction: column; gap: var(--space-3);">
        <p><strong>1. เพิ่มต้นไม้ใน 1 นาที:</strong> กดปุ่ม "+ เพิ่มต้นไม้" แล้วเลือกชนิดเพื่อรับคำแนะนำรอบรดน้ำอัตโนมัติ</p>
        <p><strong>2. เช็กงานวันนี้:</strong> เปิดหน้าแรกเพื่อดูต้นไม้ที่ต้องรดน้ำหรือใส่ปุ๋ยได้ทันที</p>
        <p><strong>3. บันทึกไดอารี่:</strong> กดเข้าไปที่ต้นไม้เพื่อจดอาการ ใบเหลือง หรือแนบรูปภาพ</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="btn-start-using">เริ่มใช้งาน</button>
      </div>
    </div>
  </div>

  <!-- Toast Container -->
  <div class="toast-container" id="toast-container" aria-live="polite"></div>

  <script>
    window.BAIMAI_INITIAL_DATA = <?php echo $initialJson ?: '{"plants":[],"guides":[],"doneTodayCount":0,"dbConnected":false}'; ?>;
  </script>
  <script src="js/mockData.js" defer></script>
  <script src="js/validation.js" defer></script>
  <script src="js/app.js" defer></script>
</body>
</html>
