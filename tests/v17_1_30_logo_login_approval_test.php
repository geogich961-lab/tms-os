<?php
declare(strict_types=1);

/**
 * V17.1.30: favicon/logo bo góc + phê duyệt đăng nhập qua Telegram.
 * Telegram được giả lập bằng transport, không gửi thật.
 */

function fail17130(string $message): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}
function ok17130(bool $value, string $message): void
{
    if (!$value) {
        fail17130($message);
    }
}
function remove17130(string $path): void
{
    if (is_dir($path) && !is_link($path)) {
        foreach (scandir($path) ?: [] as $item) {
            if ($item !== '.' && $item !== '..') {
                remove17130($path . '/' . $item);
            }
        }
        @rmdir($path);
        return;
    }
    @unlink($path);
}

$root = dirname(__DIR__);

/** Alpha 0-255 tại một điểm PNG; dùng GD nếu có, không thì tự giải mã PNG RGBA 8-bit. */
function pngAlpha17130(string $path, int $x, int $y): int
{
    if (function_exists('imagecreatefrompng')) {
        $image = imagecreatefrompng($path);
        if ($image === false) {
            fail17130('Không đọc được ' . $path);
        }
        $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;
        imagedestroy($image);
        return 255 - (int)round($alpha * 255 / 127);
    }
    $data = (string)file_get_contents($path);
    $offset = 8;
    $width = $height = 0;
    $colorType = 6;
    $idat = '';
    while ($offset + 8 <= strlen($data)) {
        $length = unpack('N', substr($data, $offset, 4))[1];
        $type = substr($data, $offset + 4, 4);
        $chunk = substr($data, $offset + 8, $length);
        if ($type === 'IHDR') {
            $width = unpack('N', substr($chunk, 0, 4))[1];
            $height = unpack('N', substr($chunk, 4, 4))[1];
            $colorType = ord($chunk[9]);
        } elseif ($type === 'IDAT') {
            $idat .= $chunk;
        } elseif ($type === 'IEND') {
            break;
        }
        $offset += 12 + $length;
    }
    $channels = $colorType === 6 ? 4 : 3;
    if ($channels === 3) {
        return 255;
    }
    $raw = gzuncompress($idat);
    if ($raw === false) {
        fail17130('Không giải nén được PNG ' . $path);
    }
    $stride = $width * $channels;
    $previous = array_fill(0, $stride, 0);
    $row = $previous;
    for ($line = 0; $line <= $y; $line++) {
        $filter = ord($raw[$line * ($stride + 1)]);
        $bytes = array_values(unpack('C*', substr($raw, $line * ($stride + 1) + 1, $stride)));
        for ($i = 0; $i < $stride; $i++) {
            $left = $i >= $channels ? $bytes[$i - $channels] : 0;
            $up = $previous[$i];
            $upLeft = $i >= $channels ? $previous[$i - $channels] : 0;
            $value = $bytes[$i];
            $bytes[$i] = match ($filter) {
                1 => ($value + $left) & 0xFF,
                2 => ($value + $up) & 0xFF,
                3 => ($value + intdiv($left + $up, 2)) & 0xFF,
                4 => ($value + (static function () use ($left, $up, $upLeft): int {
                    $p = $left + $up - $upLeft;
                    $pa = abs($p - $left);
                    $pb = abs($p - $up);
                    $pc = abs($p - $upLeft);
                    return $pa <= $pb && $pa <= $pc ? $left : ($pb <= $pc ? $up : $upLeft);
                })()) & 0xFF,
                default => $value,
            };
        }
        $previous = $bytes;
        $row = $bytes;
    }
    return $row[$x * $channels + 3];
}


// ---------- 1. Icon/logo bo góc sinh lúc đóng gói ----------
// Repo giữ PNG gốc vuông (push snapshot qua GitHub App không nhận nhị phân);
// scripts/generate-rounded-icons.php sinh bản bo góc trên cây payload trước
// khi nén ZIP. Test chạy script vào thư mục tạm và kiểm tra pixel góc thật.
$roundedIcons = [
    'public/assets/favicon.png' => 64,
    'public/assets/icons/favicon.png' => 32,
    'public/assets/icons/apple-touch-icon.png' => 180,
    'public/assets/icons/icon-192.png' => 192,
    'public/assets/icons/icon-512.png' => 512,
    'public/assets/icons/icon-192-solid.png' => 192,
    'public/assets/icons/icon-512-solid.png' => 512,
    'public/assets/icons/tms-app-icon-192.png' => 192,
    'public/assets/icons/tms-app-icon-512.png' => 512,
    'public/assets/icons/logo-splash.png' => 512,
    'public/assets/logo-splash.png' => 512,
    'public/assets/logo-landing.png' => 512,
    'public/assets/logo-tms-os.png' => 512,
];
$iconScript = $root . '/scripts/generate-rounded-icons.php';
ok17130(is_file($iconScript), 'Thiếu scripts/generate-rounded-icons.php.');
$builder = (string)file_get_contents($root . '/tests/build_v17_1_30_payload.sh');
ok17130(str_contains($builder, 'generate-rounded-icons.php" "$PAYLOAD"'), 'Builder chưa sinh icon bo góc trên cây payload trước khi nén.');
if (extension_loaded('gd')) {
    $iconTemp = sys_get_temp_dir() . '/tms-v17130-icons-' . bin2hex(random_bytes(5));
    mkdir($iconTemp . '/public/assets', 0700, true);
    ok17130(copy($root . '/public/assets/app-icon-main.png', $iconTemp . '/public/assets/app-icon-main.png'), 'Không chép được logo gốc 2048px vào thư mục tạm.');
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($iconScript) . ' ' . escapeshellarg($iconTemp) . ' 2>&1', $iconOutput, $iconCode);
    ok17130($iconCode === 0, 'Script sinh icon lỗi: ' . implode("\n", $iconOutput));
    try {
        foreach ($roundedIcons as $relative => $size) {
            $path = $iconTemp . '/' . $relative;
            ok17130(is_file($path), 'Script chưa sinh icon ' . $relative);
            $info = getimagesize($path);
            ok17130($info !== false && $info[0] === $size && $info[1] === $size, 'Sai kích thước ' . $relative);
            foreach ([[0, 0], [$size - 1, 0], [0, $size - 1], [$size - 1, $size - 1]] as [$x, $y]) {
                $alpha = pngAlpha17130($path, $x, $y);
                ok17130($alpha === 0, "Góc {$relative} ({$x},{$y}) chưa trong suốt (alpha={$alpha}).");
            }
            ok17130(pngAlpha17130($path, intdiv($size, 2), intdiv($size, 2)) > 0, 'Tâm icon ' . $relative . ' bị trong suốt oan.');
        }
        // Maskable giữ full-bleed cho hệ điều hành tự cắt, không bo góc cứng.
        foreach (['public/assets/icons/icon-maskable-512.png', 'public/assets/icons/icon-maskable-512-solid.png'] as $relative) {
            $path = $iconTemp . '/' . $relative;
            ok17130(is_file($path), 'Script chưa sinh icon maskable ' . $relative);
            ok17130(pngAlpha17130($path, 0, 0) > 0, 'Icon maskable ' . $relative . ' không được bo góc cứng.');
        }
    } finally {
        remove17130($iconTemp);
    }
} else {
    fwrite(STDERR, "SKIP phần sinh icon: PHP thiếu GD (builder đóng gói sẽ báo lỗi rõ và dừng).\n");
}
// CSS bo góc đồng nhất + favicon kèm phiên bản chống cache cũ.
$landing = (string)file_get_contents($root . '/app/Views/dashboard/landing.php');
ok17130(str_contains($landing, 'border-radius: 22.5%'), 'Logo trang chủ chưa bo góc 22.5%.');
ok17130(str_contains($landing, 'logo-landing.png?v='), 'Logo trang chủ chưa kèm phiên bản chống cache.');
$css = (string)file_get_contents($root . '/public/assets/app.css');
ok17130(str_contains($css, '.brand-logo { display: block; object-fit: contain; border-radius: 22.5%; }'), 'Logo panel chưa bo góc đồng nhất.');
$header = (string)file_get_contents($root . '/app/Views/layouts/header.php');
ok17130(str_contains($header, '/assets/favicon.png?v='), 'Favicon panel chưa kèm phiên bản chống cache.');
$manifest = (string)file_get_contents($root . '/public/manifest.php');
ok17130(str_contains($manifest, "tms_brand_icon('solid-192')") && str_contains($manifest, "tms_brand_icon('maskable-solid-512')"), 'Manifest chưa trỏ icon solid/maskable.');

// ---------- 2. Phê duyệt đăng nhập qua Telegram (giả lập) ----------
$temp = sys_get_temp_dir() . '/tms-v17130-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
mkdir($home . '/.tms-os/config', 0700, true);
$oldHome = getenv('HOME');
putenv('HOME=' . $home);
try {
    require $root . '/app/Core/helpers.php';
    foreach (['AuthService', 'UnifiedSystemCoreService', 'SystemService', 'MonitoringService', 'CronJobService', 'CloudflareDomainService', 'LoginApprovalService', 'TelegramCommandService'] as $class) {
        require $root . '/app/Services/' . $class . '.php';
    }

    $approval = new LoginApprovalService();
    ok17130(!$approval->enabled(), 'Mặc định phê duyệt đăng nhập phải tắt.');

    // Bật: thiết bị hiện tại thành tin cậy ngay, token thô không nằm trong state.
    $currentToken = $approval->enable('203.0.113.10', 'Mozilla/5.0 (Linux; Android 14) Chrome/120.0 Mobile Safari/537.36');
    ok17130($approval->enabled(), 'Bật phê duyệt đăng nhập thất bại.');
    ok17130($approval->isTrustedDevice($currentToken, '203.0.113.10'), 'Thiết bị hiện tại chưa được tin cậy khi bật.');
    $stateRaw = (string)file_get_contents($home . '/.tms-os/login-approval.json');
    ok17130(!str_contains($stateRaw, $currentToken), 'State chứa token thiết bị thô.');
    ok17130(count($approval->devices()) === 1, 'Danh sách thiết bị tin cậy sai sau khi bật.');

    // Thiết bị lạ: tạo yêu cầu, chờ, phê duyệt qua callback Telegram giả lập.
    $cron = new CronJobService();
    ok17130((new TelegramCommandService($cron, new MonitoringService(new SystemService()), new CloudflareDomainService(), static fn() => ['ok' => true], null, $approval))->telegramConfigured() === false, 'Chưa cấu hình Telegram mà báo đã cấu hình.');
    $cron->saveTelegramConfig('test-token-must-not-leak', '123456789');
    $calls = [];
    $transport = static function (string $method, array $data) use (&$calls): array {
        $calls[] = ['method' => $method, 'data' => $data];
        return ['ok' => true];
    };
    $telegram = new TelegramCommandService($cron, new MonitoringService(new SystemService()), new CloudflareDomainService(), $transport, null, $approval);
    ok17130($telegram->telegramConfigured(), 'Đã lưu token/chat mà báo chưa cấu hình.');
    $telegram->ensureLoginApprovalChannel();
    $channelState = json_decode((string)file_get_contents($home . '/.tms-os/telegram-webhook.json'), true);
    $secret = (string)($channelState['secret'] ?? '');
    ok17130($secret !== '' && !empty($channelState['enabled']), 'Kênh nhận phê duyệt chưa sẵn sàng.');
    ok17130(empty($channelState['status_enabled']) && empty($channelState['restart_enabled']), 'Bật phê duyệt không được tự bật lệnh /status, /restart.');

    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0 Safari/537.36';
    $request = $approval->createRequest('admin', '198.51.100.7', $ua);
    ok17130($request !== null, 'Không tạo được yêu cầu phê duyệt.');
    ok17130($approval->pollStatus($request['id'], $request['browser_token'], '198.51.100.7')['status'] === 'pending', 'Yêu cầu mới phải ở trạng thái chờ.');
    ok17130($approval->pollStatus($request['id'], 'token-sai', '198.51.100.7')['status'] === 'invalid', 'Token trình duyệt sai vẫn xem được trạng thái.');

    // Chat lạ bấm phê duyệt: bị bỏ qua.
    $callback = static fn(int $updateId, string $data, string $chat = '123456789'): array => [
        'update_id' => $updateId,
        'callback_query' => ['id' => 'cb' . $updateId, 'from' => ['id' => '42'], 'data' => $data, 'message' => ['chat' => ['id' => $chat]]],
    ];
    $approveData = 'la:' . $request['id'] . ':' . $request['callback_code'];
    $telegram->processIncomingUpdate($callback(1, $approveData, '999999'), $secret);
    ok17130($approval->pollStatus($request['id'], $request['browser_token'], '198.51.100.7')['status'] === 'pending', 'Chat lạ phê duyệt được đăng nhập.');
    // Sai mã một lần: không đổi trạng thái.
    $telegram->processIncomingUpdate($callback(2, 'la:' . $request['id'] . ':' . str_repeat('0', 32)), $secret);
    ok17130($approval->pollStatus($request['id'], $request['browser_token'], '198.51.100.7')['status'] === 'pending', 'Sai mã phê duyệt vẫn đổi trạng thái.');
    // Đúng chat + đúng mã: phê duyệt, trình duyệt nhận token thiết bị tin cậy.
    $telegram->processIncomingUpdate($callback(3, $approveData), $secret);
    $result = $approval->pollStatus($request['id'], $request['browser_token'], '198.51.100.7');
    ok17130(($result['status'] ?? '') === 'approved' && ($result['username'] ?? '') === 'admin', 'Phê duyệt đúng không cho đăng nhập.');
    ok17130($approval->isTrustedDevice((string)$result['device_token'], '198.51.100.7'), 'Thiết bị được phê duyệt chưa thành tin cậy.');
    ok17130($approval->pollStatus($request['id'], $request['browser_token'], '198.51.100.7')['status'] === 'invalid', 'Yêu cầu đã tiêu thụ vẫn dùng lại được.');

    // Từ chối: chặn dù mật khẩu đúng (yêu cầu chỉ tạo sau khi mật khẩu đúng).
    $denied = $approval->createRequest('admin', '198.51.100.8', $ua);
    $telegram->processIncomingUpdate($callback(4, 'ld:' . $denied['id'] . ':' . $denied['callback_code']), $secret);
    ok17130($approval->pollStatus($denied['id'], $denied['browser_token'], '198.51.100.8')['status'] === 'denied', 'Từ chối qua Telegram không chặn đăng nhập.');

    // Hết hạn 5 phút: chặn, callback muộn không cứu được.
    $expired = $approval->createRequest('admin', '198.51.100.9', $ua);
    $state = json_decode((string)file_get_contents($home . '/.tms-os/login-approval.json'), true);
    foreach ($state['pending'] as $index => $pending) {
        if (($pending['id'] ?? '') === $expired['id']) {
            $state['pending'][$index]['expires_at'] = time() - 1;
        }
    }
    file_put_contents($home . '/.tms-os/login-approval.json', json_encode($state));
    ok17130($approval->resolveFromTelegram($expired['id'], $expired['callback_code'], true) === null, 'Yêu cầu hết hạn vẫn phê duyệt được.');
    ok17130($approval->pollStatus($expired['id'], $expired['browser_token'], '198.51.100.9')['status'] === 'expired', 'Yêu cầu hết hạn không báo expired.');

    // Giới hạn tần suất: tối đa 3 yêu cầu chờ từ một IP.
    $limited = 0;
    for ($i = 0; $i < 5; $i++) {
        if ($approval->createRequest('admin', '192.0.2.55', $ua) !== null) {
            $limited++;
        }
    }
    ok17130($limited === 3, 'Giới hạn yêu cầu chờ theo IP sai: ' . $limited);

    // Thu hồi thiết bị: token cũ hết tin cậy; thu hồi tất cả dọn sạch danh sách.
    $devices = $approval->devices();
    ok17130(count($devices) === 2, 'Số thiết bị tin cậy sai trước thu hồi.');
    ok17130($approval->revokeDevice($devices[0]['id']) === 1, 'Thu hồi một thiết bị thất bại.');
    ok17130($approval->revokeDevice('') === 1, 'Thu hồi tất cả thiết bị thất bại.');
    ok17130(!$approval->isTrustedDevice($currentToken, '203.0.113.10'), 'Thiết bị đã thu hồi vẫn được tin cậy.');

    // Nhật ký không chứa token/mật khẩu.
    $log = (string)@file_get_contents($home . '/.tms-os/logs/login-approval.log');
    ok17130($log !== '' && !str_contains($log, $currentToken) && !str_contains($log, 'test-token'), 'Nhật ký phê duyệt lộ bí mật hoặc trống.');

    // Tắt tính năng: yêu cầu chờ bị hủy.
    $approval->disable();
    ok17130(!$approval->enabled(), 'Tắt phê duyệt đăng nhập thất bại.');
} finally {
    putenv('HOME' . ($oldHome === false ? '' : '=' . $oldHome));
    remove17130($temp);
}

echo "PASS: V17.1.30 logo/favicon bo góc, phê duyệt đăng nhập Telegram (tin cậy/chờ/duyệt/từ chối/hết hạn/thu hồi/giới hạn tần suất).\n";
