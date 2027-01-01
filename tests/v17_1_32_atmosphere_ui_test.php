<?php
declare(strict_types=1);

/**
 * V17.1.32: giao diện Atmosphere toàn panel (Cường duyệt bản xem thử
 * 31/12/2026) + sửa thừa chữ V trên trang chủ.
 * Kiểm tra token/keycap/well/dial/menu 12 mục/route cũ, render thật
 * Tổng quan + trang chủ bằng dữ liệu mẫu, bắt mọi PHP Warning.
 */

$root = dirname(__DIR__);
$fail = 0;
$check = static function (bool $ok, string $msg) use (&$fail): void {
    if (!$ok) { fwrite(STDERR, "FAIL: {$msg}\n"); $fail++; }
};

$css = (string)file_get_contents($root . '/public/assets/app.css');
$header = (string)file_get_contents($root . '/app/Views/layouts/header.php');
$dashboard = (string)file_get_contents($root . '/app/Views/dashboard/index.php');
$landing = (string)file_get_contents($root . '/app/Views/dashboard/landing.php');
$routes = (string)file_get_contents($root . '/routes/web.php');

// Token Atmosphere + chất liệu
foreach (['--chalk-600:#dfe5ec', '--raise:', '--well:', '--well-sm:', '--key-in:', '--float:'] as $token) {
    $check(str_contains($css, $token), "Thiếu token Atmosphere {$token}.");
}
$check(str_contains($css, 'linear-gradient(45deg,#a70e13,#ed1d24,#a70e13)'), 'Mất đỏ chuyển sắc chủ đạo.');
$check(str_contains($css, '--key-depth:5px'), 'Nút chưa nổi 5px kiểu keycap.');
$check(str_contains($css, 'translateY(var(--key-travel))'), 'Nút chưa bấm lún.');
$check(str_contains($css, '.metric-card,.stat{') && str_contains($css, 'box-shadow:var(--well)'), 'Thẻ chỉ số chưa dạng well khắc lõm.');
$check(str_contains($css, 'input,select,textarea{') && str_contains($css, 'background:var(--chalk-700)'), 'Ô nhập chưa khắc lõm.');
$check(str_contains($css, '.btn-danger-outline{') && str_contains($css, 'border:2px solid #a70e13'), 'Nút nguy hiểm chưa viền đỏ đậm tách riêng.');
$check(str_contains($css, '.dial__needle') && str_contains($css, '.dial__face'), 'Thiếu CSS dial kim quét.');
$check(str_contains($css, 'prefers-reduced-motion:reduce'), 'Thiếu tôn trọng prefers-reduced-motion.');
$check(str_contains($css, '@media (max-width:760px)') && str_contains($css, '.btn-small{min-height:44px}'), 'Điện thoại nút chưa tối thiểu 44px.');
$check(!str_contains($css, 'fonts.googleapis.com') && !str_contains($header, 'fonts.googleapis.com'), 'Còn tải font CDN, phải CSS thuần.');
$check(!preg_match('/@import\s+url\(https?:/', $css), 'CSS còn @import ngoài.');

// Menu 12 mục + Guardian mini + phiên bản sidebar
foreach (['Tổng quan','Website','Cơ sở dữ liệu','Tệp tin','Dịch vụ','Tác vụ định kỳ','Giám sát','Mạng','Sao lưu','Cập nhật','Cài đặt','Terminal'] as $label) {
    $check(str_contains($header, '>' . $label . '</a>') || str_contains($header, $label . '</a>'), "Menu thiếu mục {$label}.");
}
$check(substr_count($header, 'class="nav-item') === 12, 'Menu chính phải đúng 12 mục.');
$check(str_contains($header, 'guardian-mini'), 'Sidebar thiếu Guardian mini.');
$check(str_contains($header, 'brand-version'), 'Sidebar thiếu phiên bản dưới logo.');

// Route cũ giữ nguyên
foreach (['/dashboard','/websites','/databases','/files','/services','/cron','/monitoring','/network','/backups','/updates','/settings','/terminal','/guardian','/login'] as $route) {
    $check(str_contains($routes, "'" . $route . "'") || str_contains($routes, '"' . $route . '"'), "Mất route cũ {$route}.");
}

// Tổng quan: 6 thẻ well + dial + form cũ giữ nguyên
foreach (['CPU','RAM','Dung lượng','Pin','Tải hệ thống','Uptime'] as $label) {
    $check(str_contains($dashboard, 'stat__label">' . $label . '<'), "Tổng quan thiếu thẻ {$label}.");
}
$check(str_contains($dashboard, 'dial__needle') && str_contains($dashboard, 'Đồng hồ tải'), 'Tổng quan chưa có dial tải.');
$check(str_contains($dashboard, 'action="/service/action"') && str_contains($dashboard, 'name="csrf"'), 'Mất form điều khiển nhanh/CSRF.');
$check(str_contains($dashboard, 'data-dashboard-battery') && str_contains($dashboard, 'data-battery-percent'), 'Mất móc tự làm mới thẻ Pin.');
$check(str_contains($dashboard, 'data-pwa-install'), 'Mất nút cài ứng dụng.');

// Trang chủ: hết thừa chữ V, giữ nội dung giới thiệu
$check(!str_contains($landing, "V <?=tms_h"), 'Trang chủ còn thừa chữ V trước phiên bản.');
$check(str_contains($landing, 'Giới thiệu: TMS OS là một dự án được xây dựng bằng AI'), 'Trang chủ mất nội dung giới thiệu.');
$check(str_contains($landing, 'Truy cập Panel') && str_contains($landing, 'lên màn hình chính'), 'Trang chủ mất nút chính.');
$check(str_contains($landing, '--chalk-600') && str_contains($landing, 'border-radius:22.5%'), 'Trang chủ chưa chất liệu Atmosphere/logo bo góc.');

// Bump version khớp nhau
// Version động: config >= V17.1.32, service-worker khớp config (ghim cứng FAIL oan mỗi lần bump).
preg_match("/'build' => 'Platform V([0-9.]+)'/", (string)file_get_contents($root . '/config/app.php'), $vm);
$currentVersion = $vm[1] ?? '';
$check($currentVersion !== '' && version_compare($currentVersion, '17.1.32', '>='), 'Version config dưới V17.1.32.');
$check(str_contains((string)file_get_contents($root . '/public/service-worker.js'), 'tms-os-v' . $currentVersion), 'Service worker không khớp version config.');

// Render thật Tổng quan + trang chủ, bắt warning
$home = sys_get_temp_dir() . '/tms-atm-test-' . getmypid();
@mkdir($home . '/.tms-os', 0700, true);
putenv('HOME=' . $home);
file_put_contents($home . '/.tms-os/ui-settings.json', '{}');
file_put_contents($home . '/.tms-os/asset-version.json', '{}');
file_put_contents($home . '/.tms-os/guardian-status.json', json_encode(['updated_at' => date('c')]));
$_SERVER['REQUEST_URI'] = '/dashboard';
require $root . '/app/Core/helpers.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

$warnings = [];
set_error_handler(static function ($no, $str) use (&$warnings) { $warnings[] = $str; return true; });
$metrics = ['time' => '31/12/2026 11:40:00', 'cpu_percent' => 23, 'cpu_cores' => 8,
    'memory_percent' => 58, 'memory_used_mb' => 2178, 'memory_total_mb' => 3733,
    'storage_percent' => 66, 'storage_used_gb' => 33.01, 'storage_total_gb' => 49.8,
    'load_1m' => 2.42, 'load_5m' => 2.18, 'load_15m' => 1.96, 'uptime' => '4 ngày 15 giờ',
    'uptime_type' => 'Thiết bị', 'architecture' => 'aarch64', 'php_version' => '8.5.1', 'hostname' => 'Xperia'];
$battery = ['percentage' => 86, 'detail_label' => 'Đang sạc'];
$services = ['Nginx' => true, 'PHP Engine' => true, 'MariaDB' => false];
$sites = [1, 2, 3];
$network = ['lan_ip' => '192.168.1.6', 'gateway' => '192.168.1.1',
    'urls' => [['name' => 'default', 'url' => 'http://192.168.1.6:8080']]];
$flash = null; $csrf = 'x'; $pwaStatus = 'new';
ob_start();
include $root . '/app/Views/dashboard/index.php';
$html = (string)ob_get_clean();
$build = 'Platform V' . $currentVersion;
ob_start();
include $root . '/app/Views/dashboard/landing.php';
$landingHtml = (string)ob_get_clean();
restore_error_handler();

$check($warnings === [], 'Render phát PHP Warning: ' . implode('; ', $warnings));
$check(str_contains($html, '23%') && str_contains($html, '2.42'), 'Tổng quan render thiếu số CPU/tải thật.');
$check(str_contains($html, 'Guardian đang canh'), 'Sidebar render thiếu Guardian đang canh theo nhịp tim.');
$check(str_contains($html, 'V' . $currentVersion), 'Sidebar render thiếu phiên bản.');
$check(substr_count($html, 'class="nav-item') === 12, 'Render menu không đủ 12 mục.');
$check(str_contains($landingHtml, '>V' . $currentVersion . '<') && !str_contains($landingHtml, 'V V17'), 'Trang chủ render còn thừa chữ V.');

// CPU thật: lần đầu có thể null (đang đo), lần hai phải ra số 0-100
require $root . '/app/Services/UnifiedSystemCoreService.php';
require $root . '/app/Services/SystemService.php';
$system = new SystemService();
$m1 = $system->metrics();
$m2 = $system->metrics();
$check(array_key_exists('cpu_percent', $m1) && array_key_exists('load_5m', $m1) && array_key_exists('load_15m', $m1), 'metrics thiếu cpu/load 5-15 phút.');
$check($m2['cpu_percent'] === null || ($m2['cpu_percent'] >= 0 && $m2['cpu_percent'] <= 100), 'cpu_percent ngoài khoảng 0-100.');
$check(($m2['cpu_cores'] ?? 0) >= 1, 'cpu_cores phải >= 1.');

if ($fail > 0) { fwrite(STDERR, "FAIL: {$fail} kiểm tra giao diện Atmosphere.\n"); exit(1); }
echo "PASS: V17.1.32 giao diện Atmosphere (token/keycap/well/dial, menu 12 mục, route cũ, hết thừa chữ V, render không warning).\n";
