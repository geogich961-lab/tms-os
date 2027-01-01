<?php
declare(strict_types=1);

// Hồi quy V17.1.24: sửa bố cục trình duyệt bảng trang Cơ sở dữ liệu.
// Cường báo 27/12/2026 sau V17.1.23: dưới danh sách lọt cột trình duyệt cũ
// liệt kê mọi bảng kéo dài xuống, cột phải trống trơn. Nay trình duyệt ẩn
// mặc định, chỉ mở khi bấm "Duyệt dữ liệu" ở đúng một cơ sở dữ liệu, cột
// trái chỉ chứa bảng của cơ sở dữ liệu đó, có nút Đóng quay về danh sách.

$root = dirname(__DIR__);
$fail = static function (string $message): void {
    fwrite(STDERR, "FAIL: $message\n");
    exit(1);
};
$read = static fn(string $rel): string => (string) file_get_contents($root . '/' . $rel);

// 1. Render HTML thật trạng thái mặc định (SQLite, 2 cơ sở dữ liệu như máy thật).
$_SERVER['REQUEST_URI'] = '/databases';
require $root . '/app/Core/helpers.php';
$mkDb = static fn(string $name, string $site, string $rel, int $tables): array => [
    'name' => $name, 'source' => 'website', 'site' => $site, 'size' => 184320,
    'path' => '/home/u/websites/' . $site . '/' . basename($rel), 'rel_path' => $rel,
    'mtime' => 1764600000, 'tables' => $tables, 'db_key' => 'w__' . $site . '__' . md5($rel),
];
$databases = [
    $mkDb('kho', 'qlkho', '~/websites/qlkho/app/data/kho.db', 18),
    $mkDb('landing', 'home', '~/websites/home/data/landing.sqlite', 11),
];
$sites = ['home', 'qlkho'];
$csrf = 'test-csrf';
$flash = null;
$error = null;
$driver = 'SQLite';
ob_start();
require $root . '/app/Views/databases/index.php';
$html = (string) ob_get_clean();

if (substr_count($html, 'data-database-row') !== 2) $fail('Phải có đúng 2 hàng cơ sở dữ liệu.');
if (substr_count($html, 'data-browse-db=') !== 2) $fail('Mỗi hàng phải có nút Duyệt dữ liệu.');
// Trình duyệt ẩn mặc định: khung có hidden, không cột danh sách cơ sở dữ liệu cũ.
if (!str_contains($html, 'id="database-explorer" hidden')) $fail('Trình duyệt bảng chưa ẩn mặc định.');
if (str_contains($html, 'id="navdb-db-list"')) $fail('Còn cột danh sách cơ sở dữ liệu cũ trong trình duyệt.');
if (str_contains($html, 'Danh sách cơ sở dữ liệu</span>')) $fail('Còn tiêu đề cột cũ "Danh sách cơ sở dữ liệu".');
// Khung duyệt: tiêu đề đang duyệt, nút Đóng, cột bảng + tìm bảng, hướng dẫn chưa chọn bảng.
foreach (['id="navdb-browser-title"', 'id="navdb-browser-subtitle"', 'id="navdb-close">Đóng</button>',
          'id="navdb-table-list"', 'id="navdb-table-search"', 'Tìm bảng',
          'Chưa có bảng nào được mở', 'Chọn một bảng ở cột bên trái'] as $text) {
    if (!str_contains($html, $text)) $fail("Khung duyệt thiếu: $text");
}
// Không bảng nào bị xổ sẵn trong HTML mặc định.
foreach (['allocations', 'audit_log', 'stocktakes', 'navdb-table-item'] as $text) {
    if (str_contains($html, $text)) $fail("Trang mặc định không được xổ bảng sẵn: $text");
}
// Chức năng giữ nguyên.
foreach (['/databases/create', '/databases/drop', '/databases/export',
          '/databases/download', '/databases/import'] as $action) {
    if (!str_contains($html, 'action="' . $action . '"')) $fail("Mất form $action");
}
foreach (['Sao lưu', 'Xuất file', 'Nhập file', 'btn-danger-outline', 'Gắn với website',
          'MariaDB đang tắt theo chế độ SQLite'] as $text) {
    if (!str_contains($html, $text)) $fail("Trang thiếu: $text");
}

// 2. Render chế độ MariaDB: vẫn có hàng + nút Duyệt, trình duyệt vẫn ẩn.
$databases = [[
    'name' => 'qlcv', 'source' => 'managed', 'site' => '', 'size' => 0, 'path' => '',
    'rel_path' => '', 'mtime' => 0, 'tables' => null, 'db_key' => 'm__qlcv',
]];
$driver = 'MariaDB';
ob_start();
require $root . '/app/Views/databases/index.php';
$htmlMaria = (string) ob_get_clean();
if (!str_contains($htmlMaria, 'data-browse-db="m__qlcv"')) $fail('MariaDB thiếu nút Duyệt dữ liệu.');
if (!str_contains($htmlMaria, 'id="database-explorer" hidden')) $fail('MariaDB: trình duyệt chưa ẩn mặc định.');
if (!str_contains($htmlMaria, 'name="name" value="qlcv"')) $fail('MariaDB: form thao tác phải gửi theo tên.');

// 3. JS: không tự mở khi tải trang; chỉ mở qua nút Duyệt; đóng quay về danh sách;
//    cột bảng chỉ của cơ sở dữ liệu đang duyệt.
$js = $read('public/assets/navdb.js');
if (str_contains($js, 'renderExplorer')) $fail('JS còn renderExplorer xổ mọi cơ sở dữ liệu.');
if (!str_contains($js, "explorerEl.hidden=true;")) $fail('JS chưa ẩn trình duyệt khi khởi tạo.');
if (preg_match('/\/\/ ===== Init =====.*?pickDb\(/s', $js)) $fail('JS còn tự mở cơ sở dữ liệu khi tải trang.');
if (!str_contains($js, "querySelectorAll('[data-browse-db]')")) $fail('JS thiếu handler nút Duyệt dữ liệu.');
if (!str_contains($js, 'const closeBrowser=') || !str_contains($js, "$('navdb-close').addEventListener('click',closeBrowser)")) {
    $fail('JS thiếu nút Đóng trình duyệt.');
}
if (!str_contains($js, 'state.tablesByDb[state.openDb]')) $fail('Cột bảng chưa giới hạn theo cơ sở dữ liệu đang duyệt.');
if (!str_contains($js, 'Duyệt dữ liệu: ')) $fail('Khung duyệt chưa hiện rõ đang duyệt cơ sở dữ liệu nào.');
if (!str_contains($js, "$('navdb-empty').hidden=false")) $fail('Chưa chọn bảng phải hiện hướng dẫn, không trống trơn.');

// 4. CSS: khung ẩn thật, hai cột cân đối, điện thoại một cột nút >= 44px.
$css = $read('public/assets/navdb.css');
foreach (['.navdb-browser[hidden]', 'grid-template-columns: 260px minmax(0, 1fr)',
          '@media (max-width: 760px)', 'grid-template-columns: minmax(0, 1fr)',
          'min-height: 44px', 'overflow-x: auto'] as $text) {
    if (!str_contains($css, $text)) $fail("CSS trình duyệt thiếu: $text");
}
if (!str_contains($read('public/assets/app.css'), 'linear-gradient(45deg, #a70e13, #ed1d24, #a70e13)')) {
    $fail('Mất đỏ chuyển sắc.');
}

// 5. Version khớp.
// Version động: config >= V17.1.24 và service-worker khớp config (ghim cứng từng bản làm test FAIL oan mỗi lần bump — sửa V17.1.41).
preg_match("/'build' => 'Platform V([0-9.]+)'/", $read('config/app.php'), $vm);
if (!isset($vm[1]) || version_compare($vm[1], '17.1.24', '<')) $fail('Version config dưới V17.1.24.');
if (!str_contains($read('public/service-worker.js'), 'tms-os-v' . $vm[1])) $fail('Service worker không khớp version config.');

echo "PASS: trình duyệt bảng ẩn mặc định, chỉ mở theo từng cơ sở dữ liệu kèm nút Đóng, cột bảng giới hạn đúng cơ sở dữ liệu đang duyệt, CSS điện thoại.\n";
