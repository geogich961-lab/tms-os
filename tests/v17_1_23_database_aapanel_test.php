<?php
declare(strict_types=1);

// Hồi quy V17.1.23: trang Cơ sở dữ liệu kiểu aaPanel.
// Cường báo 27/12/2026 trang Cơ sở dữ liệu trống dù máy có file thật
// qlkho/app/data/kho.db và home/data/landing.sqlite — quét cũ chỉ tìm trong
// ~/websites/<site>/public sâu 3 cấp. Nay quét toàn thư mục website đệ quy
// 5 cấp, xác minh header SQLite, hàng gọn + thao tác từng mục.

$root = dirname(__DIR__);
$fail = static function (string $message): void {
    fwrite(STDERR, "FAIL: $message\n");
    exit(1);
};
$read = static fn(string $rel): string => (string) file_get_contents($root . '/' . $rel);

// 1. HOME tạm giống máy thật: db-mode=sqlite, data/db trống, 2 file thật,
//    1 file .db giả, 1 file trong vendor phải bị bỏ qua.
$home = sys_get_temp_dir() . '/tms-v17123-home-' . bin2hex(random_bytes(4));
foreach (['/.tms-os/data/db', '/websites/qlkho/app/data', '/websites/home/data',
          '/websites/volam', '/websites/qlcv/vendor/pkg'] as $dir) {
    @mkdir($home . $dir, 0700, true);
}
file_put_contents($home . '/.tms-os/db-mode', "sqlite\n");
$mkDb = static function (string $path, string $table): void {
    exec('sqlite3 ' . escapeshellarg($path) . ' ' . escapeshellarg("CREATE TABLE {$table}(id INTEGER PRIMARY KEY, ten TEXT); INSERT INTO {$table}(ten) VALUES('mau');"), $o, $c);
    if ($c !== 0) { fwrite(STDERR, "FAIL: không tạo được SQLite mẫu $path\n"); exit(1); }
};
$mkDb($home . '/websites/qlkho/app/data/kho.db', 'hang_hoa');
$mkDb($home . '/websites/home/data/landing.sqlite', 'dang_ky');
$mkDb($home . '/websites/qlcv/vendor/pkg/thu_vien.db', 'x');
file_put_contents($home . '/websites/volam/du-lieu.db', 'khong phai sqlite');
putenv('HOME=' . $home);

require $root . '/app/Services/DatabaseService.php';
$db = new DatabaseService();
$items = $db->allSqlite();
if (count($items) !== 2) $fail('Quét phải thấy đúng 2 file thật, thấy ' . count($items) . ': ' . json_encode(array_column($items, 'rel_path')));
$byName = [];
foreach ($items as $item) $byName[$item['name']] = $item;
if (!isset($byName['kho'], $byName['landing'])) $fail('Thiếu kho.db hoặc landing.sqlite trong danh sách.');
if ($byName['kho']['site'] !== 'qlkho' || $byName['landing']['site'] !== 'home') $fail('Sai website sở hữu.');
if ($byName['kho']['rel_path'] !== '~/websites/qlkho/app/data/kho.db') $fail('Sai đường dẫn rút gọn: ' . $byName['kho']['rel_path']);
if (($byName['kho']['tables'] ?? null) !== 1 || ($byName['landing']['tables'] ?? null) !== 1) $fail('Đếm bảng sai.');
if ($byName['kho']['size'] <= 0 || $byName['kho']['mtime'] <= 0) $fail('Thiếu dung lượng/lần sửa.');

// 2. An toàn: chỉ thao tác trên file thuộc danh sách quét.
try {
    $db->resolveScannedSqlite($home . '/websites/volam/du-lieu.db');
    $fail('File giả không thuộc danh sách quét vẫn qua được resolveScannedSqlite.');
} catch (RuntimeException) {
}
try {
    $db->dropByPath('/etc/passwd');
    $fail('dropByPath ngoài danh sách quét không bị chặn.');
} catch (RuntimeException) {
}

// 3. Tạo mới gắn website + nhập/xóa có sao lưu trước.
$created = $db->createForSite('moi_db', 'home');
if (!is_file($created) || !str_contains($created, '/websites/home/data/')) $fail('Tạo cơ sở dữ liệu gắn website sai chỗ.');
$sqlFile = $home . '/nhap.sql';
file_put_contents($sqlFile, "CREATE TABLE them(id INTEGER);\n");
$backup = $db->importByPath($created, ['error' => UPLOAD_ERR_OK, 'tmp_name' => $sqlFile]);
if (!is_file($backup)) $fail('Nhập không sao lưu trước.');
$backup2 = $db->dropByPath($created);
if (is_file($created) || !is_file($backup2)) $fail('Xóa không sao lưu trước hoặc chưa xóa file.');

// 4. Trình soạn SQL dùng chung danh sách quét.
require $root . '/app/Services/SqlQueryService.php';
$sqlList = (new SqlQueryService())->sqliteList();
if (count($sqlList) !== 2) $fail('SqlQueryService phải thấy cùng 2 cơ sở dữ liệu.');

// 5. Render HTML thật trang Cơ sở dữ liệu.
$_SERVER['REQUEST_URI'] = '/databases';
require $root . '/app/Core/helpers.php';
$databases = $items;
$sites = $db->siteNames();
$csrf = 'test-csrf';
$flash = null;
$error = null;
$driver = 'SQLite';
ob_start();
require $root . '/app/Views/databases/index.php';
$html = (string) ob_get_clean();

if (substr_count($html, 'data-database-row') !== 2) $fail('Phải có đúng 2 hàng cơ sở dữ liệu.');
if (!str_contains($html, 'data-database-search')) $fail('Thiếu ô tìm kiếm.');
foreach (['kho', 'landing', 'qlkho', 'home', 'Dung lượng', 'Bảng', 'Sửa gần nhất',
          '~/websites/qlkho/app/data/kho.db', 'Duyệt dữ liệu', 'Sao lưu', 'Xuất file',
          'Nhập file', 'btn-danger-outline', 'MariaDB đang tắt theo chế độ SQLite',
          'Gắn với website'] as $text) {
    if (!str_contains($html, $text)) $fail("Trang thiếu: $text");
}
foreach (['/databases/create', '/databases/drop', '/databases/export',
          '/databases/download', '/databases/import'] as $action) {
    if (!str_contains($html, 'action="' . $action . '"')) $fail("Mất form $action");
}
if (!str_contains($html, 'data-confirm="Xóa cơ sở dữ liệu kho?')) $fail('Xóa thiếu xác nhận hậu quả.');
if (!str_contains($html, 'data-browse-db="w__qlkho__')) $fail('Nút Duyệt dữ liệu thiếu db_key.');

// 6. CSS điện thoại + JS lọc + version khớp.
$css = $read('public/assets/app.css');
if (!str_contains($css, '.database-row') || !str_contains($css, '.database-row-actions .btn{min-height:44px')) {
    $fail('Thiếu CSS hàng cơ sở dữ liệu/nút 44px.');
}
if (!str_contains($css, 'linear-gradient(45deg, #a70e13, #ed1d24, #a70e13)')) $fail('Mất đỏ chuyển sắc.');
$js = $read('public/assets/app.js');
if (!str_contains($js, 'data-database-search')) $fail('Thiếu JS lọc cơ sở dữ liệu.');
// Version động: config >= V17.1.23 và service-worker khớp config (ghim cứng từng bản làm test FAIL oan mỗi lần bump — sửa V17.1.41).
preg_match("/'build' => 'Platform V([0-9.]+)'/", $read('config/app.php'), $vm);
if (!isset($vm[1]) || version_compare($vm[1], '17.1.23', '<')) $fail('Version config dưới V17.1.23.');
if (!str_contains($read('public/service-worker.js'), 'tms-os-v' . $vm[1])) $fail('Service worker không khớp version config.');

echo "PASS: quét đúng 2 file SQLite thật trong website (loại file giả/vendor), hàng gọn + thao tác + tìm kiếm + MariaDB + CSS điện thoại.\n";
