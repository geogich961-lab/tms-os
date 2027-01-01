<?php
declare(strict_types=1);

// Worker sạc thông minh, cron gọi mỗi 5 phút khi tính năng bật.
// Chỉ đọc ~/.tms-os/config/smart-charging.json; không nhận input từ web.
$root = dirname(__DIR__);
require $root . '/app/Core/helpers.php';
require $root . '/app/Core/CommandRunner.php';
require $root . '/app/Services/SystemService.php';
require $root . '/app/Services/MonitoringService.php';
require $root . '/app/Services/CronJobService.php';
require $root . '/app/Services/MiioClient.php';
require $root . '/app/Services/SmartChargingService.php';

try {
    $service = new SmartChargingService();
    $result = $service->run();
    fwrite(STDOUT, 'OK: ' . $result['message'] . PHP_EOL);
    exit(0);
} catch (Throwable $e) {
    // Lỗi vòng canh không được làm sập cron/Guardian; vòng sau thử lại.
    fwrite(STDERR, 'TMS smart-charging failed: ' . $e->getMessage() . PHP_EOL);
    exit(0);
}
