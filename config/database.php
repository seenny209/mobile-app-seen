<?php
/**
 * config/database.php
 * ไฟล์ตั้งค่าและเชื่อมต่อฐานข้อมูล MySQL / MariaDB ด้วย PDO (Vanilla PHP)
 */

declare(strict_types=1);

/**
 * รหัสผู้ใช้เริ่มต้นสำหรับช่วงที่ยังไม่มีระบบ Login / Authentication
 * อ้างอิงจากผู้ใช้ตัวอย่างคนแรกใน schema.sql (mint@example.com)
 */
if (!defined('DEFAULT_USER_ID')) {
    define('DEFAULT_USER_ID', 1);
}

/**
 * สร้างและคืนค่า PDO instance แบบ Singleton ต่อหนึ่ง Request
 *
 * @throws RuntimeException เมื่อไม่พบการตั้งค่าหรือเชื่อมต่อฐานข้อมูลไม่สำเร็จ
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localConfigPath = __DIR__ . '/database.local.php';
    if (is_file($localConfigPath)) {
        /** @var array<string, mixed> $config */
        $config = require $localConfigPath;
    } else {
        $config = [
            'host'    => getenv('BAIMAI_DB_HOST') ?: '127.0.0.1',
            'port'    => (int) (getenv('BAIMAI_DB_PORT') ?: 3306),
            'dbname'  => getenv('BAIMAI_DB_NAME') ?: 'baimai_db',
            'charset' => 'utf8mb4',
            'user'    => getenv('BAIMAI_DB_USER') ?: '',
            'pass'    => getenv('BAIMAI_DB_PASS') ?: '',
        ];
    }

    if (empty($config['user']) && !is_file($localConfigPath)) {
        throw new RuntimeException(
            'ไม่พบการตั้งค่าฐานข้อมูล กรุณาคัดลอก config/database.example.php เป็น config/database.local.php'
        );
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        (string) ($config['host'] ?? '127.0.0.1'),
        (int) ($config['port'] ?? 3306),
        (string) ($config['dbname'] ?? 'baimai_db'),
        (string) ($config['charset'] ?? 'utf8mb4')
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO(
            $dsn,
            (string) $config['user'],
            (string) ($config['pass'] ?? ''),
            $options
        );
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        throw new RuntimeException('ไม่สามารถเชื่อมต่อฐานข้อมูล MySQL/MariaDB ได้ กรุณาตรวจสอบบริการ MySQL ใน XAMPP');
    }

    return $pdo;
}
