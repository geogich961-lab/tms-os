<?php
declare(strict_types=1);
/**
 * V17.1.35: sửa nút chồng đè (Cường báo 01/01/2027 trang Quản lý PHP).
 * Bóng keycap Atmosphere (viền cứng 5px + bóng rơi 10–12px) tràn xuống
 * dưới mặt nút; cụm nút cũ cách nhau 7–8px, form hàng dưới không margin
 * nên hàng trên đè hàng dưới. Khóa khoảng cách toàn panel trong CSS.
 */
$root = dirname(__DIR__);
$fail = static function (string $m): never { fwrite(STDERR, "FAIL: {$m}\n"); exit(1); };
$check = static function (bool $ok, string $m) use ($fail): void { if (!$ok) $fail($m); };
$css = (string)file_get_contents($root . '/public/assets/app.css');

// Token khoảng cách đủ chứa bóng keycap: dọc 16px > viền 5px + bóng đậm.
$check(str_contains($css, '--btn-gap-row:16px'), 'Thiếu token khoảng cách dọc cụm nút 16px.');
$check(str_contains($css, '--btn-gap-col:12px'), 'Thiếu token khoảng cách ngang cụm nút 12px.');
$check(str_contains($css, '--key-depth:5px'), 'Mất keycap 5px Atmosphere.');

// Mọi cụm nút nhiều hàng dùng chung khoảng cách, không sửa chắp vá một trang.
foreach (['.row-actions', '.website-row-actions', '.database-row-actions', '.service-actions',
          '.update-btn-group', '.backup-actions', '.table-actions', '.group-subnav',
          '.head-actions', '.preview-actions', '.action-grid', '.site-quick-actions'] as $cluster) {
    $pos = strpos($css, 'V17.1.34');
    $check($pos !== false && str_contains(substr($css, $pos), $cluster), "Cụm nút {$cluster} chưa vào quy tắc khoảng cách V17.1.35.");
}
$check(str_contains($css, 'gap:var(--btn-gap-row) var(--btn-gap-col)'), 'Cụm nút chưa dùng gap dọc/ngang chứa bóng.');

// Khối nút xếp chồng (đúng ca Quản lý PHP: .row-actions rồi form.check-line).
$check(str_contains($css, '.panel-card>.row-actions+form'), 'Thiếu margin giữa hàng nút và form hàng dưới.');
$check(str_contains($css, 'form.check-line{margin-top:var(--btn-gap-row)'), 'Form check-line chưa cách hàng nút phía trên.');
$phpView = (string)file_get_contents($root . '/app/Views/php/index.php');
$check(str_contains($phpView, 'class="row-actions"') && str_contains($phpView, 'class="check-line"'),
    'Trang Quản lý PHP mất cấu trúc hai hàng nút đã sửa.');

// Hàng danh sách chứa nút chừa đệm dưới cho bóng.
$check(str_contains($css, '.row,.service-row{padding-bottom:14px}'), 'Hàng danh sách chưa chừa đệm dưới cho bóng nút.');

// Bump version khớp nhau.
$check(str_contains((string)file_get_contents($root . '/config/app.php'), 'Platform V17.1.41'), 'Chưa bump V17.1.36.');
$check(str_contains((string)file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.41'), 'Service worker chưa bump V17.1.36.');

echo "PASS: V17.1.35 khoảng cách cụm nút toàn panel chứa đủ bóng keycap, hết chồng đè hàng nút.\n";
