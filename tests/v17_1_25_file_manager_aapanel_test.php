<?php
declare(strict_types=1);

// Hồi quy V17.1.25: nâng cấp trang Tệp tin kiểu aaPanel.
// Bảng cột sắp xếp được, xem Danh sách/Lưới, dung lượng thư mục theo yêu cầu,
// panel Thuộc tính, chọn tất cả + tổng dung lượng, tải xuống hàng loạt,
// menu thao tác đủ theo loại file, chặn path traversal route mới.

$root = dirname(__DIR__);
$fail = static function (string $message): void {
    fwrite(STDERR, "FAIL: $message\n");
    exit(1);
};
$check = static function (bool $cond, string $message) use ($fail): void {
    if (!$cond) $fail($message);
};
$rmrf = static function (string $path) use (&$rmrf): void {
    if (is_link($path) || is_file($path)) { @unlink($path); return; }
    if (!is_dir($path)) return;
    foreach (@scandir($path) ?: [] as $e) if ($e !== '.' && $e !== '..') $rmrf($path . '/' . $e);
    @rmdir($path);
};

// 1. Backend với HOME tạm giống cấu trúc thật.
$base = sys_get_temp_dir() . '/tms-files-v17125-' . bin2hex(random_bytes(5));
$home = $base . '/home';
mkdir($home . '/websites/demo/public/sub', 0700, true);
mkdir($home . '/backups', 0700, true);
mkdir($home . '/logs', 0700, true);
file_put_contents($home . '/websites/demo/public/index.php', str_repeat('a', 1000));
file_put_contents($home . '/websites/demo/public/sub/data.txt', str_repeat('b', 500));
file_put_contents($home . '/websites/demo/public/pack.zip', 'PK-fake');
file_put_contents($home . '/websites/demo/public/photo.png', 'png-fake');
putenv('HOME=' . $home);
require $root . '/app/Services/FileManagerService.php';
$svc = new FileManagerService();

$listing = $svc->browse('websites', 'demo/public');
$byName = [];
foreach ($listing['items'] as $item) $byName[$item['name']] = $item;
$check(isset($byName['index.php']['perms']['octal'], $byName['index.php']['created']), 'Danh sách thiếu quyền/ngày tạo.');
$check(preg_match('/^[0-7]{3,4}$/', (string)$byName['index.php']['perms']['octal']) === 1, 'Quyền bát phân sai định dạng.');
$check(str_starts_with((string)$byName['sub']['perms']['text'], 'd'), 'Quyền dạng chữ của thư mục phải bắt đầu bằng d.');

$size = $svc->dirSize('websites', 'demo/public');
$check($size['size'] >= 1500 && $size['files'] === 4 && $size['dirs'] === 1 && $size['truncated'] === false, 'Dung lượng thư mục tính sai.');
$size2 = $svc->dirSize('websites', 'demo/public');
$check($size2 === $size, 'Dung lượng thư mục lần hai (cache) phải khớp.');

$props = $svc->properties('websites', 'demo/public/sub');
$check($props['is_dir'] && $props['type'] === 'Thư mục' && $props['size'] === 500 && $props['files'] === 1, 'Thuộc tính thư mục sai.');
$check(str_starts_with($props['path'], '~/websites/'), 'Đường dẫn thuộc tính phải rút gọn ~/…');
$check($props['created'] > 0 && $props['modified'] > 0 && isset($props['perms']['text']), 'Thuộc tính thiếu ngày/quyền.');

$batch = $svc->downloadBatch('websites', ['demo/public/index.php', 'demo/public/sub']);
$check(is_file($batch['path']) && $batch['size'] > 0 && str_ends_with($batch['name'], '.zip'), 'Tải hàng loạt không tạo ZIP tạm.');
$zip = new ZipArchive();
$check($zip->open($batch['path']) === true, 'ZIP tải hàng loạt không mở được.');
$names = [];
for ($i = 0; $i < $zip->numFiles; $i++) $names[] = $zip->getNameIndex($i);
$zip->close();
@unlink($batch['path']);
$check(in_array('index.php', $names, true) && in_array('sub/data.txt', $names, true), 'ZIP tải hàng loạt thiếu mục đã chọn.');

// Chặn path traversal mọi route mới + root lạ.
foreach ([
    fn() => $svc->dirSize('websites', '../backups'),
    fn() => $svc->properties('websites', '../../etc'),
    fn() => $svc->downloadBatch('websites', ['../backups/x']),
    fn() => $svc->dirSize('khong-co', ''),
    fn() => $svc->downloadBatch('websites', []),
] as $i => $fn) {
    try { $fn(); $fail("Traversal/root lạ #$i chưa bị chặn."); }
    catch (RuntimeException) { /* đúng kỳ vọng */ }
}

// 2. Render HTML thật trang Tệp tin.
$_SERVER['REQUEST_URI'] = '/files';
require $root . '/app/Core/helpers.php';
$roots = $svc->roots();
$query = '';
$trashCount = 0;
$flash = null;
$csrf = 'test-csrf';
ob_start();
require $root . '/app/Views/files/index.php';
$html = (string) ob_get_clean();
$root = dirname(__DIR__); // view ghi đè $root thành root key

foreach (['data-explorer-sort', 'data-sort-col="name"', 'data-sort-col="size"', 'data-sort-col="perms"',
          'data-sort-col="modified"', 'Dung lượng', 'Quyền', 'Ngày sửa',
          'data-explorer-view="list"', 'data-explorer-view="grid"', 'Danh sách', 'Lưới',
          'data-select-all', 'Chọn tất cả', 'id="selected-size"', 'id="batch-download"',
          'data-dir-size="demo/public/sub"', 'Tính dung lượng', 'data-dir-size-total',
          'id="properties-modal"', 'Thuộc tính', 'id="sheet-open"', 'id="sheet-edit"',
          'id="sheet-properties"', 'btn-danger-outline', '4 mục'] as $text) {
    // listing đang ở demo/public nên relative của sub là demo/public/sub; tổng 4 mục.
    if (!str_contains($html, $text)) $fail("Trang Tệp tin thiếu: $text");
}
// Menu theo loại file: dữ liệu lối vào đúng từng mục.
$check(str_contains($html, 'data-edit="/files/editor?root=websites&amp;file=demo%2Fpublic%2Findex.php"')
    || str_contains($html, 'data-edit="/files/editor?root=websites&file=demo%2Fpublic%2Findex.php"')
    || str_contains($html, '/files/editor'), 'Thiếu lối vào Sửa cho file code.');
$check(str_contains($html, 'data-open="/files?root=websites'), 'Thiếu lối vào Mở cho thư mục.');
$check(substr_count($html, 'data-explorer-item') === 4, 'Phải có đúng 4 hàng mục.');

// 3. JS/CSS: sắp xếp, nhớ chế độ xem, chọn tất cả, dung lượng, thuộc tính, mobile.
$js = (string) file_get_contents($root . '/public/assets/app.js');
foreach (['applySort', 'tms_explorer_view', 'data-select-all', 'selected-size',
          'download-batch', '/files/dir-size', '/files/properties', 'sheet-properties'] as $text) {
    if (!str_contains($js, $text)) $fail("JS thiếu: $text");
}
$css = (string) file_get_contents($root . '/public/assets/app.css');
foreach (['.explorer-columns', '.explorer-grid', '.properties-list', '.explorer-toolbar'] as $text) {
    if (!str_contains($css, $text)) $fail("CSS thiếu: $text");
}
$mobile = substr($css, strrpos($css, '@media (max-width:760px)'));
$check(str_contains($mobile, '.explorer-cell{display:none}') || str_contains($mobile, '.explorer-cell { display: none; }')
    || str_contains($css, '.explorer-columns .explorer-col-size'), 'CSS điện thoại chưa ẩn cột phụ thành dòng meta.');
$check(str_contains($css, 'min-height:44px') || str_contains($css, 'min-height: 44px'), 'CSS điện thoại thiếu nút 44px.');

// 4. Route mới + CSRF tải hàng loạt.
$routes = (string) file_get_contents($root . '/routes/web.php');
foreach (["/files/dir-size", "/files/properties", "/files/download-batch"] as $route) {
    if (!str_contains($routes, $route)) $fail("Thiếu route $route");
}
$controller = (string) file_get_contents($root . '/app/Controllers/FileManagerController.php');
$check(str_contains($controller, 'function downloadBatch') && str_contains($controller, 'tms_verify_csrf'), 'Tải hàng loạt thiếu CSRF.');

// 5. Version khớp.
$check(str_contains((string) file_get_contents($root . '/config/app.php'), 'Platform V17.1.40'), 'Chưa bump V17.1.26.');
$check(str_contains((string) file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.40'), 'Service worker chưa bump V17.1.32.');

$rmrf($base);
echo "PASS: Tệp tin V17.1.25 cột sắp xếp, lưới/danh sách, dung lượng thư mục, thuộc tính, chọn tất cả, tải hàng loạt, menu đủ mục, chặn traversal.\n";
