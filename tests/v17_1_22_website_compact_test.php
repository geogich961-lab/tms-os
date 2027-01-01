<?php
declare(strict_types=1);

// Hồi quy V17.1.22: trang Website gọn kiểu aaPanel.
// Cường báo 27/12/2026 trang Website rối: mỗi website một thẻ rất cao phơi
// mọi thứ cùng lúc. Nay mỗi website một hàng thấp, chi tiết/cài đặt nằm trong
// khu vực mở rộng, có tìm kiếm, điện thoại xếp dọc. Test render HTML thật với
// dữ liệu mẫu và đối chiếu mọi form/chức năng cũ còn đủ.

$root = dirname(__DIR__);
$fail = static function (string $message): void {
    fwrite(STDERR, "FAIL: $message\n");
    exit(1);
};
$read = static fn(string $rel): string => (string) file_get_contents($root . '/' . $rel);

// 1. Render thật với 3 website: đang chạy có LAN, đang chạy chưa có LAN, đã dừng.
$home = sys_get_temp_dir() . '/tms-v17122-home-' . bin2hex(random_bytes(4));
@mkdir($home, 0700, true);
putenv('HOME=' . $home);
$_SERVER['REQUEST_URI'] = '/websites';
require $root . '/app/Core/helpers.php';
$base = [
    'root' => '/data/data/com.termux/files/home/websites/demo/public',
    'local_domain' => 'demo.localhost', 'lan_domain' => 'demo.lan',
    'health_pending' => false, 'health_message' => '',
];
$sites = [
    array_merge($base, ['name' => 'default', 'port' => 8080, 'status' => 'running',
        'health_status' => 'healthy', 'health_http_status' => 200, 'health_latency_ms' => 4,
        'local_url' => 'http://default.localhost:8088', 'lan_available' => true,
        'lan_direct_url' => 'http://192.168.1.6:8080', 'lan_url' => 'http://default.lan:8088',
        'lan_smart_url' => 'http://192.168.1.6:8088/default', 'lan_ip' => '192.168.1.6']),
    array_merge($base, ['name' => 'qlcv', 'port' => 8083, 'status' => 'running',
        'health_status' => 'warning', 'health_http_status' => 302, 'health_latency_ms' => 9,
        'local_url' => 'http://qlcv.localhost:8088', 'lan_available' => false]),
    array_merge($base, ['name' => 'cu', 'port' => 8090, 'status' => 'stopped',
        'health_status' => 'stopped', 'health_http_status' => 0, 'health_latency_ms' => 0,
        'local_url' => 'http://cu.localhost:8088', 'lan_available' => false]),
];
$csrf = 'test-csrf';
$flash = null;
ob_start();
require $root . '/app/Views/websites/index.php';
$html = (string) ob_get_clean();

// 2. Bố cục gọn: 3 hàng, 3 khu vực chi tiết, có tìm kiếm + đếm + trạng thái rỗng.
if (substr_count($html, 'data-website-row') !== 3) $fail('Phải có đúng 3 hàng website.');
if (substr_count($html, 'class="website-details"') !== 3) $fail('Mỗi website phải có khu vực Chi tiết mở rộng.');
if (!str_contains($html, 'data-website-search')) $fail('Thiếu ô tìm kiếm website.');
if (!str_contains($html, 'data-website-empty')) $fail('Thiếu thông báo không tìm thấy.');
if (!str_contains($html, 'data-search="default 8080"')) $fail('Hàng website thiếu khóa tìm kiếm tên/cổng.');
if (str_contains($html, 'website-grid') || str_contains($html, 'website-card')) $fail('Còn bố cục thẻ cao cũ.');

// 3. Thông tin chính hiện ngay trên hàng: tên, trạng thái, cổng, sức khỏe, URL chính.
foreach (['default', 'qlcv', 'cu', 'Đang chạy', 'Đã dừng', 'Cổng <strong>8080</strong>',
          'Sức khỏe: <strong>Khỏe</strong>', 'HTTP 200 · 4 ms', 'http://default.localhost:8088'] as $text) {
    if (!str_contains($html, $text)) $fail("Hàng website thiếu thông tin chính: $text");
}
// Thao tác thường dùng gọn trên hàng.
foreach (['>Mở</a>', '>Quản lý tệp</a>', '>Nhật ký</a>', '/websites/logs?name=default', 'root=websites'] as $text) {
    if (!str_contains($html, $text)) $fail("Thiếu thao tác thường dùng: $text");
}

// 4. Mọi form/chức năng cũ còn đủ, giữ nguyên action/name/CSRF.
foreach (['/websites/domains', '/websites/action', '/websites/snapshot', '/websites/update',
          '/websites/delete', '/websites/create', '/websites/clone'] as $action) {
    if (!str_contains($html, 'action="' . $action . '"')) $fail("Mất form $action.");
}
foreach (['name="csrf"', 'name="name"', 'name="local_domain"', 'name="lan_domain"',
          'name="port"', 'name="delete_files"', 'name="source"',
          'value="restart"', 'value="stop"', 'value="start"'] as $field) {
    if (!str_contains($html, $field)) $fail("Mất trường/nút $field.");
}
if (substr_count($html, 'action="/websites/delete"') !== 3) $fail('Mỗi website phải có form xóa riêng.');
if (!str_contains($html, 'data-confirm="TMS OS sẽ tạo bản chụp lưu trước khi xóa')) $fail('Xóa website mất xác nhận hậu quả.');
if (!str_contains($html, 'btn btn-danger-outline">Xóa website')) $fail('Nút xóa phải là viền đỏ đậm tách riêng.');
if (!str_contains($html, 'btn btn-danger-outline" name="action" value="stop"')) $fail('Nút dừng phải là viền đỏ đậm.');
// Chi tiết giữ đủ: URL LAN/Smart URL, thư mục gốc, tên miền, đổi cổng, khu vực nguy hiểm.
foreach (['http://192.168.1.6:8080', 'http://default.lan:8088', 'Địa chỉ thông minh không cần hosts',
          'Thư mục gốc', 'Tên miền trên thiết bị', 'Đổi cổng', 'Tạo bản chụp lưu', 'Nạp lại',
          'Bật website', 'Khu vực nguy hiểm', 'Xóa toàn bộ mã nguồn website', 'Chưa phát hiện IP Wi-Fi'] as $text) {
    if (!str_contains($html, $text)) $fail("Khu vực chi tiết thiếu: $text");
}
// Nhãn tiếng Anh cũ không còn trong trang.
foreach (['>Logs</a>', 'Tạo snapshot', '<span>Health</span>', '<span>Document root</span>', '>Healthy<', '>Warning<'] as $old) {
    if (str_contains($html, $old)) $fail("Còn nhãn tiếng Anh cũ: $old");
}

// 5. CSS: hàng gọn, chi tiết, tìm kiếm, điện thoại xếp dọc không tràn ngang.
$css = $read('public/assets/app.css');
foreach (['.website-list{', '.website-row{', '.website-details>summary{', '.website-search input{',
          '.website-danger-zone{', 'linear-gradient(45deg, #a70e13, #ed1d24, #a70e13)'] as $rule) {
    if (!str_contains($css, $rule)) $fail("CSS thiếu quy tắc $rule");
}
$mobile = substr($css, (int) strpos($css, 'V17.1.22'));
if (!str_contains($mobile, '@media (max-width:760px)') || !str_contains($mobile, '.website-row{grid-template-columns:minmax(0,1fr)')) {
    $fail('CSS điện thoại chưa xếp hàng website thành một cột.');
}
if (!str_contains($mobile, 'min-height:44px')) $fail('Nút/ô nhập điện thoại chưa đủ lớn 44px.');

// 6. JS lọc tìm kiếm phía client.
$js = $read('public/assets/app.js');
if (!str_contains($js, 'data-website-search') || !str_contains($js, 'data-website-row')) {
    $fail('JS chưa lọc website theo tìm kiếm.');
}

// 7. Version bump khớp.
if (!str_contains($read('config/app.php'), 'Platform V17.1.37')) $fail('config/app.php chưa bump V17.1.32.');
if (!str_contains($read('public/service-worker.js'), 'tms-os-v17.1.37')) $fail('service-worker chưa bump V17.1.32.');

echo "PASS: trang Website gọn dạng hàng + chi tiết mở rộng + tìm kiếm, giữ đủ mọi form/chức năng cũ, CSS điện thoại một cột nút 44px, version V17.1.22 khớp.\n";
