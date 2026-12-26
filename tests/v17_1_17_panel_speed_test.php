<?php
declare(strict_types=1);

// V17.1.17: hồi quy tốc độ panel. Sự cố 26/12/2026: chuyển trang chờ
// 3-4 giây; đo thực tế serviceStatus() tốn 2,48 giây vì gọi script kiểm tra
// tuần tự 12-15 lần, poll tiến trình mỗi 100ms, PHP không opcache, 2 worker.

function failSpeed(string $message): never { fwrite(STDERR, "FAIL: {$message}\n"); exit(1); }
function okSpeed(bool $value, string $message): void { if (!$value) failSpeed($message); }
function removeSpeed(string $path): void
{
    if (is_dir($path) && !is_link($path)) {
        foreach (scandir($path) ?: [] as $item) if ($item !== '.' && $item !== '..') removeSpeed($path . '/' . $item);
        @rmdir($path);
        return;
    }
    @unlink($path);
}

$root = realpath(dirname(__DIR__));

// 1) Không còn vòng chờ tiến trình poll 100ms/50ms ở các đường nóng.
foreach ([
    'app/Services/UnifiedSystemCoreService.php',
    'app/Services/ServiceManagerService.php',
    'app/Services/PluginService.php',
] as $file) {
    $code = (string)file_get_contents($root . '/' . $file);
    okSpeed(!str_contains($code, 'usleep(100000)'), $file . ' vẫn poll tiến trình mỗi 100ms.');
    okSpeed(str_contains($code, 'usleep(10000)'), $file . ' chưa poll 10ms.');
}
$runner = (string)file_get_contents($root . '/app/Core/CommandRunner.php');
okSpeed(!str_contains($runner, 'usleep(50000)'), 'CommandRunner vẫn poll mỗi 50ms.');

// 2) PHP engine: opcache + 4 worker, không còn chạy trần -n.
$engine = (string)file_get_contents($root . '/scripts/tms-php-engine.sh');
okSpeed(str_contains($engine, 'opcache.enable=1'), 'PHP engine chưa bật opcache.');
okSpeed(str_contains($engine, 'pm.max_children = 4'), 'php-fpm chưa tăng lên 4 worker.');
okSpeed(!str_contains($engine, 'php-fpm -n'), 'php-fpm vẫn chạy -n không opcache.');
okSpeed(!str_contains($engine, 'php-cgi -n'), 'php-cgi vẫn chạy -n không opcache.');

// 3) API tải ngầm nhả khóa phiên sớm.
$helpers = (string)file_get_contents($root . '/app/Core/helpers.php');
okSpeed(str_contains($helpers, 'function tms_session_release'), 'Thiếu tms_session_release().');
foreach (['GuardianController', 'MonitoringController', 'NotificationController', 'ServiceManagerController'] as $controller) {
    $code = (string)file_get_contents($root . '/app/Controllers/' . $controller . '.php');
    okSpeed(str_contains($code, 'tms_session_release()'), $controller . ' API chưa nhả khóa phiên.');
}

// 4) Cập nhật xong tự khởi động lại Guardian.
$restart = (string)file_get_contents($root . '/scripts/tms-update-restart.sh');
okSpeed(str_contains($restart, 'restart_guardian'), 'Hậu kiểm cập nhật chưa khởi động lại Guardian.');

// 5) Snapshot một lần gọi + cache trạng thái, chạy thật trong HOME tạm.
$temp = sys_get_temp_dir() . '/tms-v17117-speed-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
$oldHome = getenv('HOME');
try {
    @mkdir($home . '/tms-os/scripts', 0700, true);
    @mkdir($home . '/.tms-os', 0700, true);
    copy($root . '/scripts/tms-service-core.sh', $home . '/tms-os/scripts/tms-service-core.sh');
    file_put_contents($home . '/.tms-os/db-mode', "sqlite\n");
    putenv('HOME=' . $home);

    $out = [];
    exec('bash ' . escapeshellarg($home . '/tms-os/scripts/tms-service-core.sh') . ' all snapshot 2>/dev/null', $out, $code);
    okSpeed($code === 0, 'snapshot all phải thoát 0.');
    okSpeed(count($out) === 5, 'snapshot phải trả đúng 5 dòng dịch vụ, nhận ' . count($out) . '.');
    foreach ($out as $line) {
        okSpeed((bool)preg_match('/^(nginx|php|mariadb|ssh|redis)\|[01]\|[01]\|\d+$/', trim($line)), 'Dòng snapshot sai định dạng: ' . $line);
    }

    require $root . '/app/Services/UnifiedSystemCoreService.php';
    $core = new UnifiedSystemCoreService();
    $start = microtime(true);
    $all = $core->all(false);
    $firstMs = (microtime(true) - $start) * 1000;
    okSpeed(array_keys($all) === ['nginx', 'php', 'ssh', 'redis'], 'all() sai danh mục dịch vụ ở db-mode sqlite.');
    foreach ($all as $id => $item) {
        okSpeed(isset($item['installed'], $item['running'], $item['pid'], $item['name']), 'all() thiếu trường của ' . $id);
    }
    $cacheFile = $home . '/.tms-os/service-status-cache.json';
    okSpeed(is_file($cacheFile), 'all() chưa ghi cache trạng thái.');
    $start = microtime(true);
    $again = $core->all(false);
    $secondMs = (microtime(true) - $start) * 1000;
    okSpeed($again === $all, 'Cache trạng thái trả dữ liệu khác lần đo đầu.');
    okSpeed($secondMs < $firstMs, 'Lần gọi thứ hai phải nhanh hơn nhờ cache.');
    // Thao tác start/stop/restart phải xóa cache để trạng thái không trễ.
    $core->core('redis', 'status');
    okSpeed(is_file($cacheFile), 'Lệnh status không được xóa cache.');
} finally {
    putenv('HOME' . ($oldHome === false ? '' : '=' . $oldHome));
    removeSpeed($temp);
}

echo "PASS: V17.1.17 snapshot một lần gọi + cache trạng thái, poll 10ms, opcache, 4 worker, nhả khóa phiên API, Guardian tự khởi động lại sau cập nhật.\n";
