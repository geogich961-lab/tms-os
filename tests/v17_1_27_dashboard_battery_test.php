<?php
declare(strict_types=1);

// Thẻ Pin ở Tổng quan: chuẩn hóa trạng thái sạc từ termux-battery-status,
// không đọc được thì Không xác định (percentage=null), không bịa 0%.

function failBattery(string $message): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}
function expectBattery(bool $condition, string $message): void
{
    if (!$condition) failBattery($message);
}

$root = realpath(dirname(__DIR__));
$temp = sys_get_temp_dir() . '/tms-battery-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
@mkdir($home . '/.tms-os', 0700, true);
putenv('HOME=' . $home);

require $root . '/app/Services/UnifiedSystemCoreService.php';
require $root . '/app/Services/SystemService.php';
require $root . '/app/Services/MonitoringService.php';

// Đang sạc qua AC kèm nhiệt độ thật.
$b = MonitoringService::normalizeBattery([
    'percentage' => 82, 'status' => 'CHARGING', 'plugged' => 'AC',
    'temperature' => 31.5, 'health' => 'GOOD', 'current' => 1250000,
]);
expectBattery($b['available'] === true && $b['percentage'] === 82, 'Pin đang sạc phải giữ đúng %.');
expectBattery($b['charging'] === true && $b['state_label'] === 'Đang sạc', 'CHARGING phải là Đang sạc.');
expectBattery(str_contains($b['detail_label'], 'Nguồn AC') && str_contains($b['detail_label'], '31,5°C'), 'Dòng phụ phải có nguồn sạc + nhiệt độ thật.');

// Không sạc.
$b = MonitoringService::normalizeBattery(['percentage' => 45, 'status' => 'DISCHARGING', 'plugged' => 'UNPLUGGED']);
expectBattery($b['charging'] === false && $b['state_label'] === 'Không sạc', 'DISCHARGING phải là Không sạc.');

// Đã đầy.
$b = MonitoringService::normalizeBattery(['percentage' => 100, 'status' => 'FULL', 'plugged' => 'AC']);
expectBattery($b['state_label'] === 'Đã đầy' && $b['charging'] === false, 'FULL phải là Đã đầy.');

// Cắm điện nhưng không sạc (giới hạn sạc) — không được nói Đang sạc.
$b = MonitoringService::normalizeBattery(['percentage' => 80, 'status' => 'NOT_CHARGING', 'plugged' => 'USB']);
expectBattery($b['charging'] === false && str_contains($b['detail_label'], 'Nguồn USB'), 'NOT_CHARGING cắm USB phải báo đã cắm điện, không sạc.');

// Thiếu percentage -> không xác định, tuyệt đối không 0% giả.
$b = MonitoringService::normalizeBattery(['status' => 'CHARGING', 'plugged' => 'AC']);
expectBattery($b['available'] === false && $b['percentage'] === null, 'Thiếu percentage phải là null.');
expectBattery($b['state_label'] === 'Không xác định', 'Thiếu dữ liệu phải hiện Không xác định.');

// % ngoài khoảng bị kẹp về 0..100, không tràn thanh.
$b = MonitoringService::normalizeBattery(['percentage' => 140, 'status' => 'CHARGING', 'plugged' => 'AC']);
expectBattery($b['percentage'] === 100, 'Percentage >100 phải kẹp về 100.');

// Cache 30 giây: lần đọc sau dùng cache, không gọi lại lệnh pin.
$service = new MonitoringService(new SystemService());
file_put_contents($home . '/.tms-os/battery-current.json', json_encode([
    'cached_at' => time(),
    'battery' => MonitoringService::normalizeBattery(['percentage' => 66, 'status' => 'CHARGING', 'plugged' => 'AC']),
]));
$b = $service->batteryStatus();
expectBattery($b['percentage'] === 66 && $b['state_label'] === 'Đang sạc', 'batteryStatus phải đọc cache còn tươi.');

// View/CSS/JS: thẻ Pin trong hàng thẻ well, endpoint làm mới 30 giây.
$view = (string)file_get_contents($root . '/app/Views/dashboard/index.php');
expectBattery(str_contains($view, 'metric-card-battery') && str_contains($view, 'data-battery-percent'), 'Dashboard thiếu thẻ Pin.');
expectBattery(str_contains($view, "'Không xác định'"), 'Thẻ Pin thiếu trạng thái Không xác định.');
expectBattery(substr_count($view, 'class="metric-card') === 6, 'Tổng quan phải có đúng 6 thẻ well (thêm CPU từ V17.1.32).');
$css = (string)file_get_contents($root . '/public/assets/app.css');
expectBattery(str_contains($css, 'grid-template-columns:repeat(3,minmax(0,1fr))'), 'Desktop phải xếp thẻ well 3 cột (Atmosphere V17.1.32).');
expectBattery(str_contains($css, '.metric-card-battery{grid-column:auto}'), 'Tablet/mobile thẻ Pin nằm trong lưới 2 cột, không tràn.');
$js = (string)file_get_contents($root . '/public/assets/app.js');
expectBattery(str_contains($js, '/api/dashboard/battery') && str_contains($js, 'setInterval(refreshBattery,30000)'), 'JS thiếu làm mới thẻ Pin 30 giây.');
$routes = (string)file_get_contents($root . '/routes/web.php');
expectBattery(str_contains($routes, "'/api/dashboard/battery'"), 'Thiếu route JSON thẻ Pin.');

echo "PASS: thẻ Pin Tổng quan — đang sạc/không sạc/đã đầy/cắm không sạc, không dữ liệu là Không xác định, cache 30 giây, 6 thẻ well Atmosphere.\n";
