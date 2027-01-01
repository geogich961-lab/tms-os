<?php
declare(strict_types=1);

// Hồi quy V17.1.29: trang Thùng rác 502 do meta định dạng cũ (id 8 hex,
// payload, deleted_at chuỗi) làm view phát PHP Warning hàng loạt, header
// FastCGI quá lớn. Test dựng thùng rác cả hai định dạng + meta thiếu khóa
// + meta hỏng, render trang thật và bắt mọi warning.

$root = dirname(__DIR__);
$fail = static function (string $message): void { fwrite(STDERR, "FAIL: $message\n"); exit(1); };
$check = static function (bool $cond, string $message) use ($fail): void { if (!$cond) $fail($message); };
$rmrf = static function (string $path) use (&$rmrf): void {
    if (is_link($path) || is_file($path)) { @unlink($path); return; }
    if (!is_dir($path)) return;
    foreach (@scandir($path) ?: [] as $e) if ($e !== '.' && $e !== '..') $rmrf($path . '/' . $e);
    @rmdir($path);
};

$warnings = [];
set_error_handler(static function (int $no, string $str) use (&$warnings): bool {
    if (!(error_reporting() & $no)) return true; // tôn trọng @ như production
    $warnings[] = $str;
    return true;
});

$base = sys_get_temp_dir() . '/tms-trash-v17129-' . bin2hex(random_bytes(5));
$home = $base . '/home';
mkdir($home . '/websites/demo/public', 0700, true);
mkdir($home . '/backups', 0700, true);
mkdir($home . '/logs', 0700, true);
putenv('HOME=' . $home);
require $root . '/app/Services/FileManagerService.php';
$svc = new FileManagerService();
$trashDir = $home . '/.tms-os/trash';

// Định dạng cũ: file payload, root home, deleted_at chuỗi.
$legacyFile = '20261228_112922_7de4d4b8';
mkdir($trashDir . '/' . $legacyFile, 0700, true);
file_put_contents($trashDir . '/' . $legacyFile . '/payload', 'noi-dung-cu');
file_put_contents($trashDir . '/' . $legacyFile . '/meta.json', json_encode([
    'id' => $legacyFile, 'name' => 'a.txt', 'root' => 'home',
    'relative' => 'a.txt', 'is_dir' => false, 'deleted_at' => '2026-12-28 11:29:22',
]));

// Định dạng cũ: thư mục payload, root websites.
$legacyDir = '20261228_092510_8df2ee3a';
mkdir($trashDir . '/' . $legacyDir . '/payload/app', 0700, true);
file_put_contents($trashDir . '/' . $legacyDir . '/payload/app/data.txt', 'kho');
file_put_contents($trashDir . '/' . $legacyDir . '/meta.json', json_encode([
    'id' => $legacyDir, 'name' => 'qlkho', 'root' => 'websites',
    'relative' => 'qlkho', 'is_dir' => true, 'deleted_at' => '2026-12-28 09:25:10',
]));

// Meta thiếu gần hết khóa: chỉ relative, payload là file.
$missing = '20261228_120000_abcd1234';
mkdir($trashDir . '/' . $missing, 0700, true);
file_put_contents($trashDir . '/' . $missing . '/payload', 'thieu-khoa');
file_put_contents($trashDir . '/' . $missing . '/meta.json', json_encode(['relative' => 'demo/public/thieu.txt']));

// Meta hỏng + meta id lệch: phải bỏ qua khi liệt kê, không warning.
$corrupt = '20261228_121000_1234abcd';
mkdir($trashDir . '/' . $corrupt, 0700, true);
file_put_contents($trashDir . '/' . $corrupt . '/payload', 'hong');
file_put_contents($trashDir . '/' . $corrupt . '/meta.json', '{khong-phai-json');
$mismatch = '20261228_122000_deadbeef';
mkdir($trashDir . '/' . $mismatch, 0700, true);
file_put_contents($trashDir . '/' . $mismatch . '/payload', 'lech');
file_put_contents($trashDir . '/' . $mismatch . '/meta.json', json_encode(['id' => '20261228_122000_00000000', 'name' => 'lech.txt']));

// Định dạng mới qua trash() như cũ.
file_put_contents($home . '/websites/demo/public/moi.txt', 'moi');
$newId = $svc->trash('websites', 'demo/public/moi.txt');
$check(preg_match('/^\d{8}_\d{6}_[a-f0-9]{16}$/', $newId) === 1, 'trash() mới phải sinh id 16 hex.');

$items = $svc->listTrash();
$byId = [];
foreach ($items as $it) $byId[$it['id']] = $it;
$check(count($items) === 4, 'listTrash phải có 4 mục hợp lệ (2 cũ + thiếu khóa + mới), bỏ 2 meta hỏng. Có: ' . count($items));
$check($svc->trashCount() === 6, 'trashCount phải đếm cả hai định dạng (6 thư mục).');
foreach ($items as $it) {
    foreach (['id', 'root', 'relative', 'name', 'is_dir', 'size', 'deleted_at'] as $key) {
        $check(array_key_exists($key, $it), "Mục {$it['id']} thiếu khóa $key sau chuẩn hóa.");
    }
    $check(is_int($it['deleted_at']) && $it['deleted_at'] > 0, "deleted_at của {$it['id']} phải là timestamp.");
}
$check($byId[$legacyFile]['name'] === 'a.txt' && $byId[$legacyFile]['size'] === strlen('noi-dung-cu'), 'Meta cũ file: tên/dung lượng sai.');
$check($byId[$legacyDir]['is_dir'] === true, 'Meta cũ thư mục: is_dir sai.');
$check($byId[$missing]['name'] === 'thieu.txt' && $byId[$missing]['is_dir'] === false && $byId[$missing]['root'] === 'websites', 'Meta thiếu khóa chưa điền mặc định đúng.');

// Render trang Thùng rác thật: không warning, đủ mục, đủ nút.
$_SERVER['REQUEST_URI'] = '/files/trash';
require $root . '/app/Core/helpers.php';
$flash = null;
$csrf = 'test-csrf';
ob_start();
require $root . '/app/Views/files/trash.php';
$html = (string) ob_get_clean();
foreach (['a.txt', 'qlkho', 'thieu.txt', 'moi.txt', 'Khôi phục', 'Xóa vĩnh viễn', 'Dọn sạch'] as $text) {
    $check(str_contains($html, $text), "Trang Thùng rác thiếu: $text");
}
$check(substr_count($html, 'data-trash-item') === 4, 'Trang Thùng rác phải hiện 4 mục.');

// Khôi phục cả hai định dạng về đúng tên gốc.
$check($svc->restoreTrash($legacyFile) === 'a.txt', 'Khôi phục file cũ phải trả tên gốc.');
$check(file_get_contents($home . '/a.txt') === 'noi-dung-cu', 'File cũ khôi phục sai nội dung/vị trí.');
$check($svc->restoreTrash($legacyDir) === 'qlkho', 'Khôi phục thư mục cũ phải trả tên gốc.');
$check(file_get_contents($home . '/websites/qlkho/app/data.txt') === 'kho', 'Thư mục cũ khôi phục sai cấu trúc.');
$check($svc->restoreTrash($missing) === 'thieu.txt', 'Khôi phục meta thiếu khóa phải về đúng tên.');
$check(file_get_contents($home . '/websites/demo/public/thieu.txt') === 'thieu-khoa', 'Meta thiếu khóa khôi phục sai vị trí.');
$check($svc->restoreTrash($newId) === 'moi.txt', 'Khôi phục định dạng mới hỏng.');
$check(file_get_contents($home . '/websites/demo/public/moi.txt') === 'moi', 'Định dạng mới khôi phục sai nội dung.');

// Xóa vĩnh viễn mục meta hỏng + dọn sạch phần còn lại.
$svc->deleteTrashItem($corrupt);
$check(!is_dir($trashDir . '/' . $corrupt), 'Xóa vĩnh viễn mục meta hỏng chưa dọn thư mục.');
$check($svc->emptyTrash() === 1 && $svc->trashCount() === 0, 'Dọn sạch phải xóa nốt mục id lệch.');

// Id lạ vẫn bị chặn.
foreach (['../etc', '20261228_112922_xyz', ''] as $bad) {
    try { $svc->restoreTrash($bad); $fail("Id lạ '$bad' chưa bị chặn."); }
    catch (RuntimeException) { /* đúng kỳ vọng */ }
}

restore_error_handler();
$check($warnings === [], 'Còn PHP Warning khi liệt kê/render/khôi phục thùng rác: ' . implode(' | ', $warnings));

// Trang JSON tương tự: sao lưu + cron chuẩn hóa thiếu khóa.
$backupSvc = (string) file_get_contents($root . '/app/Services/BackupService.php');
$check(str_contains($backupSvc, "basename(\$metaFile,'.json')"), 'BackupService chưa chuẩn hóa meta thiếu id.');
$cronSvc = (string) file_get_contents($root . '/app/Services/CronJobService.php');
$check(str_contains($cronSvc, "['name', 'command', 'schedule']"), 'CronJobService chưa chuẩn hóa job thiếu khóa.');
$trashView = (string) file_get_contents($root . '/app/Views/files/trash.php');
$check(!preg_match('/(?<!empty\()\$it\[.(?:name|root|relative|deleted_at|id).\](?!\s*\?\?)/', $trashView), 'View thùng rác còn truy cập khóa trực tiếp.');
$header = (string) file_get_contents($root . '/app/Views/layouts/header.php');
$check(!str_contains($header, 'as $items') && !str_contains($header, 'as $it)'), 'Header còn ghi đè $items/$it của view.');

// Version khớp V17.1.29.
$app = (string) file_get_contents($root . '/config/app.php');
$sw = (string) file_get_contents($root . '/public/service-worker.js');
$check(str_contains($app, 'Platform V17.1.33'), 'config/app.php chưa bump V17.1.32.');
$check(str_contains($sw, 'tms-os-v17.1.33'), 'service-worker chưa bump V17.1.32.');

$rmrf($base);
echo "PASS: thùng rác hai định dạng liệt kê/render/khôi phục không warning, meta hỏng bỏ qua, đếm/dọn đúng.\n";
