<?php
/**
 * config/database.example.php
 * ตัวอย่างการตั้งค่าการเชื่อมต่อฐานข้อมูล MySQL / MariaDB (คัดลอกเป็น database.local.php)
 * ห้ามใส่รหัสผ่านจริงในไฟล์นี้
 */

declare(strict_types=1);

return [
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'dbname'  => 'baimai_db',
    'charset' => 'utf8mb4',
    'user'    => 'YOUR_DB_USER',
    'pass'    => 'YOUR_DB_PASSWORD',
];
