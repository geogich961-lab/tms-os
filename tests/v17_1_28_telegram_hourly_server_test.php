<?php
declare(strict_types=1);

// Báo cáo Telegram mỗi giờ V17.1.28: bỏ hẳn IP, thêm 5 thông tin máy chủ
// như hàng thẻ Tổng quan (RAM/Dung lượng/Tải/Uptime/Pin), pin không đọc
// được thì ghi Không xác định, không bịa 0%.

function expectHourly(bool $ok, string $message): void
{
    if (!$ok) { fwrite(STDERR, "FAIL: {$message}\n"); exit(1); }
}

$root = dirname(__DIR__);
$base = sys_get_temp_dir() . '/tms-os-hourly-server-' . bin2hex(random_bytes(4));
$home = $base . '/home';
mkdir($home . '/logs/nginx', 0700, true);
putenv('HOME=' . $home);
$prefix = $base . '/prefix';
mkdir($prefix . '/etc/nginx/sites-enabled', 0700, true);
mkdir($prefix . '/bin', 0700, true);
file_put_contents($prefix . '/etc/nginx/nginx.conf', "worker_processes 1;\nevents { worker_connections 32; }\nhttp {\n}\n");
file_put_contents($prefix . '/bin/nginx', "#!/bin/sh\nexit 0\n");
chmod($prefix . '/bin/nginx', 0700);
putenv('PREFIX=' . $prefix);

require $root . '/app/Services/UnifiedSystemCoreService.php';
require $root . '/app/Services/SystemService.php';
require $root . '/app/Services/MonitoringService.php';
require $root . '/app/Services/CronJobService.php';
require $root . '/app/Services/CloudflareDomainService.php';
require $root . '/app/Services/TelegramCommandService.php';
require $root . '/app/Services/AccessReportService.php';

// Số mẫu đúng ảnh Tổng quan Cường chụp: RAM 57% 2137/3733, Dung lượng 67%
// 33.15/49.8, Tải 5.15, Uptime 3 ngày 3 giờ 20 phút, Pin 70% không sạc 33,7°C.
$battery = MonitoringService::normalizeBattery(
    ['percentage' => 70, 'status' => 'DISCHARGING', 'plugged' => 'UNPLUGGED', 'temperature' => 33.7]
);
$serverInfo = static function () use (&$battery): array {
    return [
        'metrics' => [
            'memory_percent' => 57, 'memory_used_mb' => 2137, 'memory_total_mb' => 3733,
            'storage_percent' => 67, 'storage_used_gb' => 33.15, 'storage_total_gb' => 49.8,
            'load_1m' => 5.15, 'uptime' => '3 ngày 3 giờ 20 phút',
        ],
        'battery' => $battery,
    ];
};

file_put_contents($home . '/logs/nginx/volam-access.log',
    "113.161.39.71 - - [28/Dec/2026:09:00:01 +0700] \"GET / HTTP/1.1\" 200 14 \"-\" \"test\"\n"
    . "113.161.39.71 - - [28/Dec/2026:09:00:02 +0700] \"GET /x HTTP/1.1\" 404 14 \"-\" \"test\"\n");
file_put_contents($home . '/logs/nginx/tms-access.log',
    "127.0.0.1 - - [28/Dec/2026:09:00:03 +0700] \"GET /dashboard HTTP/1.1\" 200 14 \"-\" \"test\"\n");

$cron = new CronJobService();
$cron->saveTelegramConfig('test-token-must-not-leak', '123456789');
$sent = [];
$transport = static function (string $method, array $data) use (&$sent): array {
    $sent[] = $data;
    return ['ok' => true];
};
$commands = new TelegramCommandService($cron, new MonitoringService(new SystemService()), new CloudflareDomainService(), $transport);
file_put_contents($home . '/.tms-os/access-report-config.json', json_encode(['enabled' => true]));

$reports = new AccessReportService($cron, $commands, $serverInfo);
$first = $reports->runHourly();
$text = (string)($sent[0]['text'] ?? '');

expectHourly(!empty($first['ok']) && count($sent) === 1, 'Phải gửi đúng 1 tin báo cáo.');
expectHourly(!str_contains($text, '113.161.39.71') && !str_contains($text, '127.0.0.1'), 'Báo cáo không được chứa IP.');
expectHourly(!str_contains($text, 'IP duy nhất') && !str_contains($text, 'IP hoạt động') && !preg_match('/\bIP\b/', $text), 'Báo cáo không được còn phần IP.');
expectHourly(str_contains($text, 'Truy cập: 3 yêu cầu'), 'Thiếu tổng yêu cầu.');
expectHourly(str_contains($text, '1 × 4xx') && str_contains($text, '0 × 5xx'), 'Thiếu phản hồi 4xx/5xx.');
expectHourly(str_contains($text, 'Website: volam: 2 yêu cầu'), 'Thiếu truy cập theo đích volam.');
expectHourly(str_contains($text, 'Panel TMS OS: 1 yêu cầu'), 'Thiếu truy cập Panel.');
expectHourly(str_contains($text, 'Máy chủ:'), 'Thiếu mục Máy chủ.');
expectHourly(str_contains($text, 'RAM: 57% (2137 / 3733 MB)'), 'RAM sai định dạng/số.');
expectHourly(str_contains($text, 'Dung lượng: 67% (33,15 / 49,8 GB)'), 'Dung lượng sai định dạng/số.');
expectHourly(str_contains($text, 'Tải hệ thống: 5,15 (load average 1 phút)'), 'Tải hệ thống sai.');
expectHourly(str_contains($text, 'Uptime: 3 ngày 3 giờ 20 phút'), 'Uptime sai.');
expectHourly(str_contains($text, 'Pin: 70% · Không sạc · 33,7°C'), 'Pin sai trạng thái/nhiệt độ.');
expectHourly(!str_contains($text, 'test-token-must-not-leak'), 'Không được lộ token.');

// Ca pin không đọc được: ghi Không xác định, không 0% giả.
$battery = MonitoringService::unknownBattery();
$second = $reports->runHourly();
$text2 = (string)($sent[1]['text'] ?? '');
expectHourly(!empty($second['ok']) && count($sent) === 2, 'Lần 2 phải gửi 1 tin.');
expectHourly(str_contains($text2, 'Pin: Không xác định'), 'Pin không đọc được phải ghi Không xác định.');
expectHourly(!str_contains($text2, 'Pin: 0%'), 'Không được bịa pin 0%.');
expectHourly(str_contains($text2, 'Chưa ghi nhận request mới'), 'Kỳ trống phải ghi chưa có request mới.');
expectHourly(str_contains($text2, 'RAM: 57%'), 'Kỳ trống vẫn phải có thông tin máy chủ.');

exec('rm -rf ' . escapeshellarg($base));
echo "PASS: báo cáo Telegram mỗi giờ không IP, đủ RAM/Dung lượng/Tải/Uptime/Pin, pin thiếu dữ liệu ghi Không xác định.\n";
echo "--- Mẫu tin nhắn ---\n" . $text . "\n";
