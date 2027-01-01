<?php
declare(strict_types=1);

// Worker tự động cập nhật bản vá PHP, cron gọi 04:15 hằng ngày khi Cường bật
// trong trang Quản lý PHP. Chỉ bản vá cùng nhánh; nhảy nhánh không bao giờ
// tự chạy. Không nhận input từ web.
$root = dirname(__DIR__);
require $root . '/app/Core/helpers.php';
require $root . '/app/Core/CommandRunner.php';
require $root . '/app/Services/CronJobService.php';
require $root . '/app/Services/PhpManagerService.php';

try {
    $result = (new PhpManagerService())->runAutoUpdate();
    if (!empty($result['skipped'])) {
        fwrite(STDOUT, 'SKIP: ' . ($result['message'] ?? '') . PHP_EOL);
        exit(0);
    }
    fwrite(STDOUT, ($result['ok'] ? 'OK: ' : 'FAIL: ') . ($result['message'] ?? '') . PHP_EOL);
    exit($result['ok'] ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'TMS php-auto-update failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
