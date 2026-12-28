<?php
declare(strict_types=1);

// Hồi quy V17.1.26: sửa lỗi xem trước tệp.
// File js/php/html/css/json/md/txt/log là văn bản, không render như ảnh;
// ảnh/video/âm thanh/PDF đúng loại; loại lạ thông báo + Tải xuống;
// nội dung văn bản chèn bằng textContent (escape XSS), cắt ngắn 256 KB.

$root = dirname(__DIR__);
$fail = static function (string $message): void { fwrite(STDERR, "FAIL: $message\n"); exit(1); };
$check = static function (bool $cond, string $message) use ($fail): void { if (!$cond) $fail($message); };
$rmrf = static function (string $path) use (&$rmrf): void {
    if (is_link($path) || is_file($path)) { @unlink($path); return; }
    if (!is_dir($path)) return;
    foreach (@scandir($path) ?: [] as $e) if ($e !== '.' && $e !== '..') $rmrf($path . '/' . $e);
    @rmdir($path);
};

// 1. Phân loại + backend với HOME tạm, file mẫu tự tạo.
$base = sys_get_temp_dir() . '/tms-preview-v17126-' . bin2hex(random_bytes(5));
$home = $base . '/home';
mkdir($home . '/websites/demo', 0700, true);
mkdir($home . '/backups', 0700, true);
mkdir($home . '/logs', 0700, true);
$samples = [
    'admin-key.js' => "const x = '<script>alert(1)</script>';\n",
    'index.php' => "<?php echo 1;\n", 'style.css' => "body{}\n", 'data.json' => "{}\n",
    'readme.md' => "# Hi\n", 'note.txt' => "hi\n", 'app.log' => "log\n",
    'photo.png' => 'png', 'icon.svg' => '<svg></svg>', 'clip.mp4' => 'mp4',
    'song.mp3' => 'mp3', 'doc.pdf' => '%PDF', 'pack.zip' => 'PK', 'blob.bin' => 'bin',
    '.htaccess' => "Require all denied\n",
    'big.log' => str_repeat('a', 300 * 1024),
];
foreach ($samples as $name => $content) file_put_contents($home . '/websites/demo/' . $name, $content);
putenv('HOME=' . $home);
require $root . '/app/Services/FileManagerService.php';
$svc = new FileManagerService();

$expected = [
    'admin-key.js' => 'text', 'index.php' => 'text', 'style.css' => 'text',
    'data.json' => 'text', 'readme.md' => 'text', 'note.txt' => 'text',
    'app.log' => 'text', '.htaccess' => 'text',
    'photo.png' => 'image', 'icon.svg' => 'image', 'clip.mp4' => 'video',
    'song.mp3' => 'audio', 'doc.pdf' => 'pdf',
    'pack.zip' => null, 'blob.bin' => null,
];
foreach ($expected as $name => $kind) {
    $check($svc->previewKind($name) === $kind, "Phân loại sai $name: kỳ vọng " . var_export($kind, true));
}

$listing = $svc->browse('websites', 'demo');
$byName = [];
foreach ($listing['items'] as $item) $byName[$item['name']] = $item;
$check(($byName['admin-key.js']['preview_kind'] ?? '') === 'text', 'Danh sách: js phải là text.');
$check(!empty($byName['admin-key.js']['previewable']) && !empty($byName['admin-key.js']['editable']), 'js phải xem trước + sửa được.');
$check(empty($byName['blob.bin']['previewable']), 'File lạ không được đánh dấu xem trước được.');

$js = $svc->preview('websites', 'demo/admin-key.js');
$check($js['kind'] === 'text' && str_starts_with($js['mime'], 'text/plain'), 'Preview js phải là text/plain.');
$check($js['truncated'] === false && $js['send_size'] === $js['size'], 'File nhỏ không được cắt ngắn.');
$big = $svc->preview('websites', 'demo/big.log');
$check($big['truncated'] === true && $big['send_size'] === 256 * 1024, 'Văn bản lớn phải cắt ở 256 KB.');
try { $svc->preview('websites', 'demo/blob.bin'); $fail('File lạ chưa bị từ chối xem trước.'); }
catch (RuntimeException) { /* đúng kỳ vọng */ }
try { $svc->preview('websites', '../backups/x.js'); $fail('Traversal chưa bị chặn.'); }
catch (RuntimeException) { /* đúng kỳ vọng */ }

// 2. Render HTML thật + JS/CSS.
$_SERVER['REQUEST_URI'] = '/files';
require $root . '/app/Core/helpers.php';
$roots = $svc->roots();
$csrf = 'test-csrf';
$trashCount = 0;
$flash = null;
$query = '';
ob_start();
require $root . '/app/Views/files/index.php';
$html = (string) ob_get_clean();
$root = dirname(__DIR__); // view ghi đè $root thành root key
$check(str_contains($html, 'data-preview-kind="text"'), 'HTML thiếu loại text cho file code.');
$check(str_contains($html, 'data-preview-kind="image"') && str_contains($html, 'data-preview-kind="pdf"'), 'HTML thiếu loại ảnh/PDF.');
$check(str_contains($html, 'id="preview-edit"') && str_contains($html, 'id="preview-download"'), 'Hộp thoại thiếu nút Sửa/Tải xuống.');
$check(str_contains($html, 'data-preview-edit=') && str_contains($html, '/files/editor'), 'Bấm tên file code phải kèm lối Sửa.');

$jsCode = (string) file_get_contents($root . '/public/assets/app.js');
$check(str_contains($jsCode, "kind==='text'") && str_contains($jsCode, 'pre.textContent=text'), 'JS văn bản phải chèn bằng textContent.');
$check(!str_contains($jsCode, "else { el=document.createElement('img')"), 'JS còn chèn img mặc định cho mọi preview.');
$check(str_contains($jsCode, "kind==='image'") && str_contains($jsCode, "kind==='pdf'"), 'JS thiếu nhánh ảnh/PDF riêng.');
$check(str_contains($jsCode, 'không hỗ trợ xem trước'), 'JS thiếu thông báo loại không hỗ trợ.');
$check(!str_contains($jsCode, 'previewBody.innerHTML=text'), 'JS không được chèn nội dung file bằng innerHTML.');

$controller = (string) file_get_contents($root . '/app/Controllers/FileManagerController.php');
$check(str_contains($controller, 'X-Content-Type-Options: nosniff'), 'Preview thiếu nosniff.');
$check(str_contains($controller, "Content-Security-Policy: default-src 'none'; sandbox"), 'Preview thiếu CSP sandbox.');
$check(str_contains($controller, 'X-TMS-Preview-Truncated'), 'Preview thiếu header cắt ngắn.');

$css = (string) file_get_contents($root . '/public/assets/app.css');
$check(str_contains($css, '.preview-text') && str_contains($css, '.preview-actions'), 'Thiếu CSS xem trước văn bản/nút.');
$check(str_contains($css, '@media (max-width: 760px)') && str_contains($css, '.preview-modal-card'), 'Thiếu CSS hộp thoại điện thoại.');

$check(str_contains((string) file_get_contents($root . '/config/app.php'), 'Platform V17.1.31'), 'Chưa bump V17.1.26.');
$check(str_contains((string) file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.31'), 'Service worker chưa bump V17.1.31.');

$rmrf($base);
echo "PASS: xem trước V17.1.26 đúng loại từng file, js là văn bản, escape XSS, cắt ngắn, hộp thoại đủ nút.\n";
