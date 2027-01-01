<?php
// V17.1.41 — nút thẻ Quản lý nguồn điện đúng hệ keycap Atmosphere.
$root = dirname(__DIR__);
$fail = static function (string $m): void { fwrite(STDERR, "FAIL: $m\n"); exit(1); };
$check = static function (bool $c, string $m) use ($fail): void { if (!$c) $fail($m); };
$view = (string) file_get_contents($root . '/app/Views/monitoring/index.php');
$check(str_contains($view, '<button type="submit" class="btn btn-primary">Lưu cấu hình</button>'), 'Nút Lưu cấu hình chưa đủ btn btn-primary.');
$check(str_contains($view, '<button type="submit" class="btn">Bật ổ cắm thử</button>'), 'Nút Bật ổ cắm thử chưa có class btn.');
$check(str_contains($view, '<button type="submit" class="btn">Tắt ổ cắm thử</button>'), 'Nút Tắt ổ cắm thử chưa có class btn.');
preg_match_all('/<button[^>]*type="submit"[^>]*>/', $view, $m);
foreach ($m[0] as $btn) {
    $check((bool) preg_match('/class="[^"]*\bbtn\b/', $btn), 'Còn nút submit thiếu class btn trong monitoring: ' . $btn);
}
// Rà toàn bộ Views: nút submit không class hoặc class biến thể thiếu btn (trừ chuyên dụng)
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app/Views'));
foreach ($it as $f) {
    if (!$f->isFile() || $f->getExtension() !== 'php') continue;
    $html = (string) file_get_contents($f->getPathname());
    preg_match_all('/<button[^>]*>/s', $html, $mm);
    foreach ($mm[0] as $btn) {
        if (!str_contains($btn, 'type="submit"')) continue;
        if (preg_match('/class="[^"]*(sheet-action|modal-close|navdb-tab|explorer-)/', $btn)) continue;
        $check((bool) preg_match('/class="[^"]*\bbtn\b/', $btn), 'Nút submit thiếu btn tại ' . $f->getFilename() . ': ' . preg_replace('/\s+/', ' ', $btn));
    }
}
$css = (string) file_get_contents($root . '/public/assets/app.css');
$check(str_contains($css, '--btn-gap-row:16px'), 'Thiếu token khoảng cách cụm nút.');
$check((bool) preg_match('/\.btn\{[^}]*min-height:44px/', $css), 'Nút chưa tối thiểu 44px.');
$check(str_contains((string) file_get_contents($root . '/config/app.php'), 'Platform V17.1.41'), 'Chưa bump V17.1.41.');
$check(str_contains((string) file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.41'), 'Service worker chưa bump V17.1.41.');
echo "PASS v17_1_40_smart_charging_buttons_test\n";
