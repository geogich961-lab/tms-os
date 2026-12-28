<?php
declare(strict_types=1);

// Hồi quy: website dạng ứng dụng (Node/proxy) không có document root hoặc
// không phục vụ tms-health.txt từng bị báo Ngoại tuyến dù ứng dụng vẫn chạy.
// Nay app-health nền phân xử; chỉ cổng không kết nối được mới Ngoại tuyến ngay.

function failHealthApp(string $message): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}
function expectHealthApp(bool $condition, string $message): void
{
    if (!$condition) failHealthApp($message);
}

$root = realpath(dirname(__DIR__));
$temp = sys_get_temp_dir() . '/tms-health-app-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
@mkdir($home . '/.tms-os', 0700, true);
@mkdir($home . '/websites/demo/public', 0700, true);
putenv('HOME=' . $home);

require $root . '/app/Services/WebsiteHealthService.php';

$process = null;
try {
    // Ứng dụng giả lập: trang chủ 200, file tĩnh kiểm tra 404.
    $port = 19290;
    while (@fsockopen('127.0.0.1', $port, $errno, $errstr, 0.05)) {
        $port++;
    }
    $router = $temp . '/router.php';
    file_put_contents($router, "<?php if (str_starts_with(\$_SERVER['REQUEST_URI'] ?? '/', '/tms-health.txt')) { http_response_code(404); echo 'not found'; } else { http_response_code(200); echo 'ok'; }\n");
    $log = $temp . '/server.log';
    $command = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' ' . escapeshellarg($router);
    $process = proc_open($command, [['pipe', 'r'], ['file', $log, 'a'], ['file', $log, 'a']], $pipes, $temp);
    expectHealthApp(is_resource($process), 'Không khởi chạy được PHP test server.');
    $ready = false;
    for ($i = 0; $i < 30; $i++) {
        $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
        if (is_resource($sock)) {
            fclose($sock);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    expectHealthApp($ready, 'PHP test server không sẵn sàng.');

    $health = new WebsiteHealthService();

    // 1. Root không tồn tại, chưa có cache: Đang xác minh, không Ngoại tuyến oan.
    $missing = $health->status('appdemo', $port, $home . '/websites/appdemo/public');
    expectHealthApp(($missing['status'] ?? '') !== 'offline', 'Root thiếu không được báo Ngoại tuyến ngay.');
    expectHealthApp(!empty($missing['pending']), 'Root thiếu phải chờ app-health nền phân xử.');

    // 2. Worker nền ghi cache khỏe: trạng thái phải là healthy dù root thiếu.
    $probe = $health->probeApplication($port);
    expectHealthApp(($probe['status'] ?? '') === 'healthy', 'Ứng dụng trả 200 phải healthy.');
    $health->writeCache('appdemo', $port, $probe);
    $afterCache = $health->status('appdemo', $port, $home . '/websites/appdemo/public');
    expectHealthApp(($afterCache['status'] ?? '') === 'healthy', 'Cache app-health khỏe phải thắng kiểm tra tĩnh thiếu root.');

    // 3. Root tồn tại nhưng file tĩnh 404, cache khỏe: vẫn healthy.
    $health->writeCache('demo', $port, $probe);
    $static404 = $health->status('demo', $port, $home . '/websites/demo/public');
    expectHealthApp(($static404['status'] ?? '') === 'healthy', 'File tĩnh 404 không được che ứng dụng đang khỏe.');

    // 4. Cổng chết thật và root tồn tại: vẫn Ngoại tuyến ngay như cũ.
    $deadPort = $port + 500;
    while (@fsockopen('127.0.0.1', $deadPort, $errno, $errstr, 0.05)) {
        $deadPort++;
    }
    $dead = $health->status('demo', $deadPort, $home . '/websites/demo/public');
    expectHealthApp(($dead['status'] ?? '') === 'offline', 'Cổng không kết nối được phải báo Ngoại tuyến.');

    echo "PASS: V17.1.27 website health app-root\n";
} finally {
    if (is_resource($process)) {
        @proc_terminate($process);
        @proc_close($process);
    }
    if (is_dir($temp)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($temp);
    }
}
