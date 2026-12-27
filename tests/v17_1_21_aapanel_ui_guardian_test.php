<?php
declare(strict_types=1);

// Hồi quy V17.1.21: menu gộp kiểu aaPanel + trạng thái Guardian đa tín hiệu.
// Sự cố 27/12/2026: trang Guardian báo "đã dừng", PID trống, log trống trong
// khi daemon chạy thật PID khớp pidfile. Lớp cũ chỉ tin một tín hiệu duy
// nhất là đọc được /proc/PID/cmdline; nay đối chiếu thêm nhịp tim
// guardian-status.json và báo rõ dữ liệu cũ thay vì khẳng định đã dừng.

$root = dirname(__DIR__);
$fail = static function (string $message): void {
    fwrite(STDERR, "FAIL: $message\n");
    exit(1);
};
$read = static fn(string $rel): string => (string) file_get_contents($root . '/' . $rel);

// 1. Menu chính đúng 12 mục tiếng Việt, đúng thứ tự aaPanel đã duyệt.
$header = $read('app/Views/layouts/header.php');
if (substr_count($header, 'class="nav-item') !== 12) {
    $fail('Menu chính phải có đúng 12 mục, hiện có ' . substr_count($header, 'class="nav-item') . '.');
}
$labels = ['Tổng quan', 'Website', 'Cơ sở dữ liệu', 'Tệp tin', 'Dịch vụ', 'Tác vụ định kỳ', 'Giám sát', 'Mạng', 'Sao lưu', 'Cập nhật', 'Cài đặt', 'Terminal'];
$pos = -1;
foreach ($labels as $label) {
    $found = strpos($header, '>' . $label . '</a>');
    if ($found === false) $fail("Menu thiếu mục '$label'.");
    if ($found < $pos) $fail("Menu sai thứ tự tại mục '$label'.");
    $pos = $found;
}
foreach (['Dashboard', 'File Manager', 'Cron Jobs', 'Network Center', 'Service Manager', 'Cloudflare Hosting', 'Module Center', 'Runtime Packages', 'Resource Monitor', 'Update Center', 'System Check'] as $old) {
    if (str_contains($header, '>' . $old . '</a>')) $fail("Menu còn nhãn tiếng Anh cũ '$old'.");
}

// 2. Trang con của nhóm có tab phụ và route cũ vẫn còn nguyên.
foreach (['/cf-hosting', '/sql', '/guardian', '/packages', '/modules', '/logs', '/diagnostics', '/notifications'] as $child) {
    if (!str_contains($header, "'$child'")) $fail("Tab phụ thiếu lối vào $child.");
}
$routes = $read('routes/web.php');
foreach (['/dashboard', '/websites', '/cf-hosting', '/databases', '/sql', '/files', '/services', '/guardian', '/packages', '/modules', '/plugins', '/cron', '/monitoring', '/logs', '/diagnostics', '/notifications', '/network', '/backups', '/updates', '/settings', '/terminal', '/status'] as $route) {
    if (!str_contains($routes, "'$route'")) $fail("Route cũ $route bị mất khi gộp menu.");
}
if (!str_contains($header, 'nav_group_active')) $fail('Menu chưa sáng đúng khi ở trang con của nhóm.');

// 3. Tiêu đề trang thống nhất, không còn lệch phiên bản/tên cũ.
foreach (glob($root . '/app/Views/*/*.php') ?: [] as $view) {
    $src = (string) file_get_contents($view);
    foreach (['TMS OS 6.0', 'TMS OS 4.0', 'TMS Explorer', 'Unified System Core'] as $bad) {
        if (str_contains($src, $bad)) $fail(basename(dirname($view)) . '/' . basename($view) . " còn tiêu đề lệch '$bad'.");
    }
}

// 4. Nút nguy hiểm viền đỏ đậm, phân biệt với nút chính đỏ chuyển sắc.
$css = $read('public/assets/app.css');
if (!str_contains($css, '.btn-danger-outline')) $fail('CSS chưa có .btn-danger-outline.');
if (!str_contains($css, 'linear-gradient(45deg, #a70e13, #ed1d24, #a70e13)')) $fail('Mất hiệu ứng đỏ chuyển sắc đặc trưng.');
foreach (['app/Views/backups/index.php', 'app/Views/services/index.php', 'app/Views/guardian/index.php'] as $view) {
    if (!str_contains($read($view), 'btn-danger-outline')) $fail("$view chưa dùng nút nguy hiểm viền đỏ đậm.");
}

// 5. Guardian: trạng thái đa tín hiệu trong HOME tạm.
require $root . '/app/Services/UnifiedSystemCoreService.php';
require $root . '/app/Services/GuardianService.php';
$temp = sys_get_temp_dir() . '/tms-v17121-guardian-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
@mkdir($home . '/.tms-os', 0700, true);
$oldHome = getenv('HOME');
putenv('HOME=' . $home);
try {
    $writeStatus = static function (?int $ageSeconds) use ($home): void {
        $file = $home . '/.tms-os/guardian-status.json';
        if ($ageSeconds === null) { @unlink($file); return; }
        file_put_contents($file, json_encode([
            'updated_at' => date('Y-m-d H:i:s', time() - $ageSeconds),
            'panel' => '200', 'website' => '200',
        ]));
    };
    $guardian = new GuardianService();

    // a) Nhịp tim tươi + pidfile trỏ tiến trình còn sống nhưng không đọc
    //    được cmdline Guardian (mô phỏng Android/SELinux): phải báo đang
    //    chạy kèm PID, không báo dừng sai như sự cố 27/12/2026.
    $writeStatus(5);
    file_put_contents($home . '/.tms-os/guardian.pid', getmypid() . "\n");
    $api = $guardian->api();
    if (($api['state'] ?? '') !== 'running' || empty($api['running'])) $fail('Nhịp tim tươi + PID sống mà Guardian không báo đang chạy.');
    if ((string) ($api['pid'] ?? '') !== (string) getmypid()) $fail('Guardian không hiện PID từ pidfile khi nhịp tim tươi.');
    if (!empty($api['data_stale'])) $fail('Nhịp tim 5 giây mà bị báo dữ liệu cũ.');
    if (empty($api['checked_at']) || empty($api['heartbeat_at'])) $fail('Thiếu thời điểm kiểm tra/nhịp tim.');

    // b) Nhịp tim tươi nhưng pidfile chết: daemon còn sống, chưa xác minh PID.
    file_put_contents($home . '/.tms-os/guardian.pid', "999999\n");
    $api = $guardian->api();
    if (($api['state'] ?? '') !== 'running-unverified' || empty($api['running'])) $fail('Nhịp tim tươi + pidfile chết phải là running-unverified.');

    // c) Nhịp tim cũ + không có daemon: đã dừng và cảnh báo dữ liệu cũ.
    $writeStatus(3600);
    $api = $guardian->api();
    if (($api['state'] ?? '') !== 'stopped' || !empty($api['running'])) $fail('Nhịp tim cũ 1 giờ phải báo đã dừng.');
    if (empty($api['data_stale'])) $fail('Nhịp tim cũ phải bật cảnh báo dữ liệu cũ.');

    // d) Không có dữ liệu nhịp tim: chưa xác minh, không khẳng định đã dừng.
    $writeStatus(null);
    $api = $guardian->api();
    if (($api['state'] ?? '') !== 'unknown') $fail('Thiếu dữ liệu nhịp tim phải là unknown, không phải stopped.');
} finally {
    putenv('HOME' . ($oldHome === false ? '' : '=' . $oldHome));
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($temp, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    @rmdir($temp);
}

// 6. View + JS poll hiển thị trạng thái mới, MariaDB null không báo "Lỗi".
$view = $read('app/Views/guardian/index.php');
foreach (['data-guardian-stale', 'data-guardian-checked', 'data-guardian-heartbeat', 'running-unverified'] as $needle) {
    if (!str_contains($view, $needle)) $fail("View Guardian thiếu $needle.");
}
$js = $read('public/assets/app.js');
if (!str_contains($js, 'running-unverified') || !str_contains($js, 'Không đọc được dữ liệu Guardian')) {
    $fail('JS poll Guardian chưa xử lý trạng thái chưa xác minh/lỗi đọc dữ liệu.');
}
if (!str_contains($js, "'Không dùng'")) $fail('JS poll vẫn báo MariaDB tắt theo SQLite là Lỗi.');

echo "PASS: V17.1.21 menu 12 mục tiếng Việt + tab phụ giữ nguyên route cũ, Guardian đa tín hiệu (nhịp tim tươi không báo dừng sai, dữ liệu cũ có cảnh báo), nút nguy hiểm viền đỏ đậm, tiêu đề thống nhất.\n";
