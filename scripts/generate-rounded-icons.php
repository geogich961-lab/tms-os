<?php
declare(strict_types=1);

/**
 * Sinh lại favicon/icon/logo bo góc trong suốt 22.5% từ logo gốc 2048px.
 *
 * Lý do tồn tại: repo giữ file PNG gốc (vuông) vì kênh push snapshot qua
 * GitHub App không nhận file nhị phân; icon bo góc được sinh lúc đóng gói
 * payload (tests/build_v17_1_30_payload.sh gọi script này trên cây payload
 * trước khi nén ZIP), nên gói phát hành vẫn chứa icon đã bo góc thật.
 *
 * Cách dùng: php scripts/generate-rounded-icons.php [thư-mục-gốc]
 *   thư-mục-gốc: cây chứa public/assets/ (mặc định: thư mục cha của scripts/).
 * Yêu cầu: PHP CLI có extension GD. Thiếu GD thì báo lỗi rõ và thoát mã 1,
 * không âm thầm giữ icon vuông.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Script này chỉ chạy bằng PHP CLI.\n");
    exit(1);
}
if (!extension_loaded('gd') || !function_exists('imagecreatefrompng') || !function_exists('imagepng')) {
    fwrite(STDERR, "LỖI: PHP thiếu extension GD — không sinh được icon bo góc. "
        . "Hãy cài/bật GD (CI: thêm 'gd' vào extensions của setup-php) rồi đóng gói lại; "
        . "không đóng gói icon vuông thay thế.\n");
    exit(1);
}

$root = $argv[1] ?? dirname(__DIR__);
$root = rtrim($root, "/\\");
$assets = $root . '/public/assets';
$sourcePath = $assets . '/app-icon-main.png';
if (!is_file($sourcePath)) {
    $sourcePath = $assets . '/tms-os-app.png';
}
if (!is_file($sourcePath)) {
    fwrite(STDERR, "LỖI: không tìm thấy logo gốc 2048px tại {$assets}/app-icon-main.png\n");
    exit(1);
}

$source = imagecreatefrompng($sourcePath);
if ($source === false) {
    fwrite(STDERR, "LỖI: không đọc được logo gốc {$sourcePath}\n");
    exit(1);
}
$srcW = imagesx($source);
$srcH = imagesy($source);
$side = min($srcW, $srcH);
$srcX = intdiv($srcW - $side, 2);
$srcY = intdiv($srcH - $side, 2);

/** Xóa 4 góc ngoài cung tròn bán kính 22.5% thành trong suốt (khử răng cưa theo khoảng cách). */
function tmsRoundIconCorners(GdImage $canvas, int $size): void
{
    $radius = $size * 0.225;
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    $limit = (int)ceil($radius);
    for ($y = 0; $y < $limit; $y++) {
        for ($x = 0; $x < $limit; $x++) {
            $dx = $radius - $x - 0.5;
            $dy = $radius - $y - 0.5;
            $distance = sqrt($dx * $dx + $dy * $dy);
            if ($distance <= $radius - 0.5) {
                continue;
            }
            foreach ([[$x, $y], [$size - 1 - $x, $y], [$x, $size - 1 - $y], [$size - 1 - $x, $size - 1 - $y]] as [$px, $py]) {
                if ($distance >= $radius + 0.5) {
                    imagesetpixel($canvas, $px, $py, $transparent);
                } else {
                    $color = imagecolorat($canvas, $px, $py);
                    $alpha = ($color >> 24) & 0x7F;
                    $fade = (int)round(($distance - ($radius - 0.5)) * (127 - $alpha));
                    imagesetpixel($canvas, $px, $py, imagecolorallocatealpha(
                        $canvas,
                        ($color >> 16) & 0xFF,
                        ($color >> 8) & 0xFF,
                        $color & 0xFF,
                        min(127, $alpha + $fade)
                    ));
                }
            }
        }
    }
}

// Đường dẫn tương đối từ thư mục gốc => [kích thước, bo góc hay full-bleed].
// Maskable giữ full-bleed để hệ điều hành tự cắt theo hình của nó.
$targets = [
    'public/assets/favicon.png' => [64, true],
    'public/assets/icons/favicon.png' => [32, true],
    'public/assets/icons/apple-touch-icon.png' => [180, true],
    'public/assets/icons/icon-192.png' => [192, true],
    'public/assets/icons/icon-512.png' => [512, true],
    'public/assets/icons/icon-192-solid.png' => [192, true],
    'public/assets/icons/icon-512-solid.png' => [512, true],
    'public/assets/icons/tms-app-icon-192.png' => [192, true],
    'public/assets/icons/tms-app-icon-512.png' => [512, true],
    'public/assets/icons/logo-splash.png' => [512, true],
    'public/assets/logo-splash.png' => [512, true],
    'public/assets/logo-landing.png' => [512, true],
    'public/assets/logo-tms-os.png' => [512, true],
    'public/assets/icons/icon-maskable-512.png' => [512, false],
    'public/assets/icons/icon-maskable-512-solid.png' => [512, false],
];

foreach ($targets as $relative => [$size, $rounded]) {
    $canvas = imagecreatetruecolor($size, $size);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $size, $size, $side, $side);
    if ($rounded) {
        tmsRoundIconCorners($canvas, $size);
    }
    $dest = $root . '/' . $relative;
    $dir = dirname($dest);
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        fwrite(STDERR, "LỖI: không tạo được thư mục {$dir}\n");
        exit(1);
    }
    if (!imagepng($canvas, $dest)) {
        fwrite(STDERR, "LỖI: không ghi được {$dest}\n");
        exit(1);
    }
    imagedestroy($canvas);
    echo ($rounded ? 'bo góc ' : 'full-bleed ') . $relative . " ({$size}x{$size})\n";
}
imagedestroy($source);
echo "Đã sinh " . count($targets) . " icon từ {$sourcePath} ({$srcW}x{$srcH}).\n";
