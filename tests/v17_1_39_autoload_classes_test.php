<?php
declare(strict_types=1);

/*
 * V17.1.41: hồi quy sự cố panel 500 ngày 01/01/2027.
 * public/index.php nạp service/controller theo danh sách cứng; V17.1.38 thêm
 * SmartChargingService + MiioClient nhưng quên thêm vào danh sách nên mọi
 * trang fatal "Class SmartChargingService not found". Test này khẳng định
 * MỌI file app/Services/*.php và app/Controllers/*.php đều có trong danh
 * sách nạp của public/index.php (không có ngoại lệ CLI/cron: StuckProcessCleaner
 * tưởng chỉ dùng cron nhưng OperationalAlertsService phía web cũng gọi tới),
 * và nạp thật danh sách đó không fatal, class_exists đủ.
 */

$root = realpath(dirname(__DIR__));
$fail = static function (string $m): never { fwrite(STDERR, "FAIL: {$m}\n"); exit(1); };
$check = static function (bool $v, string $m) use ($fail): void { if (!$v) $fail($m); };

$index = (string)file_get_contents($root . '/public/index.php');
preg_match_all("/foreach \(\[(.*?)\] as \\\$class\)/s", $index, $matches);
$check(count($matches[1]) >= 2, 'Không tìm thấy danh sách nạp class trong public/index.php.');
$loadedServices = [];
$loadedControllers = [];
foreach ($matches[1] as $list) {
    preg_match_all("/'(\w+)'/", $list, $names);
    foreach ($names[1] as $name) {
        if (is_file($root . '/app/Services/' . $name . '.php')) $loadedServices[] = $name;
        elseif (is_file($root . '/app/Controllers/' . $name . '.php')) $loadedControllers[] = $name;
        else $fail("Danh sách nạp chứa {$name} nhưng không có file tương ứng.");
    }
}

foreach (['Services' => $loadedServices, 'Controllers' => $loadedControllers] as $dir => $loaded) {
    $files = array_map(
        static fn(string $p): string => basename($p, '.php'),
        glob($root . '/app/' . $dir . '/*.php') ?: []
    );
    sort($files);
    $missing = array_values(array_diff($files, $loaded));
    $check($missing === [], "app/{$dir} thiếu trong danh sách nạp public/index.php: " . implode(', ', $missing));
    $check(count($loaded) === count(array_unique($loaded)), "Danh sách nạp app/{$dir} có tên trùng.");
}
$check(in_array('SmartChargingService', $loadedServices, true), 'Thiếu SmartChargingService (gốc lỗi 500 V17.1.38).');
$check(in_array('MiioClient', $loadedServices, true), 'Thiếu MiioClient trong danh sách nạp.');
$check(in_array('StuckProcessCleaner', $loadedServices, true), 'Thiếu StuckProcessCleaner (OperationalAlertsService phía web gọi tới).');

// Nạp thật theo đúng thứ tự public/index.php trong tiến trình con sạch,
// khẳng định không fatal và mọi class tồn tại.
$script = <<<'PHP'
<?php
declare(strict_types=1);
$basePath = $argv[1];
require $basePath . '/app/Core/helpers.php';
require $basePath . '/app/Core/Router.php';
require $basePath . '/app/Core/CommandRunner.php';
require $basePath . '/app/Core/NginxCompatibility.php';
$index = (string)file_get_contents($basePath . '/public/index.php');
preg_match_all("/foreach \(\[(.*?)\] as \\\$class\)/s", $index, $matches);
foreach ($matches[1] as $list) {
    preg_match_all("/'(\w+)'/", $list, $names);
    foreach ($names[1] as $class) {
        $dir = is_file($basePath . '/app/Services/' . $class . '.php') ? 'Services' : 'Controllers';
        require $basePath . '/app/' . $dir . '/' . $class . '.php';
        if (!class_exists($class, false)) { fwrite(STDERR, "Thiếu class {$class}\n"); exit(1); }
    }
}
echo "AUTOLOAD_OK\n";
PHP;
$tmp = tempnam(sys_get_temp_dir(), 'tms-autoload-') . '.php';
file_put_contents($tmp, $script);
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmp) . ' ' . escapeshellarg($root) . ' 2>&1', $out, $code);
@unlink($tmp);
$check($code === 0 && in_array('AUTOLOAD_OK', $out, true), 'Nạp danh sách class của public/index.php bị fatal: ' . implode("\n", $out));

$check(str_contains((string)file_get_contents($root . '/config/app.php'), 'Platform V17.1.41'), 'Chưa bump V17.1.41.');
$check(str_contains((string)file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.41'), 'Service worker chưa bump V17.1.41.');

echo "PASS v17_1_39_autoload_classes_test\n";
