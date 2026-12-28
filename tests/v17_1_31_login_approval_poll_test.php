<?php
declare(strict_types=1);

/**
 * V17.1.31: sửa phê duyệt đăng nhập Telegram không chuyển trạng thái.
 *
 * Lỗi thật 28/12/2026 trên iPhone Safari: Telegram đã phê duyệt nhưng trang
 * chờ treo mãi, đếm ngược vẫn chạy. Gốc rễ: /login/approval-status không
 * nằm trong danh sách public() nên router default-deny chuyển hướng poll
 * (chưa đăng nhập) về /login dạng HTML; JS đọc JSON thất bại rồi thử lại
 * vô hạn. Test này chạy máy chủ HTTP thật (php -S), tạo yêu cầu thiết bị
 * lạ, phê duyệt qua callback giả lập, rồi poll đúng như trình duyệt chưa
 * đăng nhập: không cookie phiên, không CSRF — token trình duyệt một lần
 * là đủ xác thực yêu cầu.
 */

function fail17131(string $message): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}
function ok17131(bool $value, string $message): void
{
    if (!$value) {
        fail17131($message);
    }
}
function remove17131(string $path): void
{
    if (is_dir($path) && !is_link($path)) {
        foreach (scandir($path) ?: [] as $item) {
            if ($item !== '.' && $item !== '..') {
                remove17131($path . '/' . $item);
            }
        }
        @rmdir($path);
        return;
    }
    @unlink($path);
}

$root = dirname(__DIR__);
$temp = sys_get_temp_dir() . '/tms-v17131-' . bin2hex(random_bytes(4));
$home = $temp . '/home';
mkdir($home . '/.tms-os/config', 0700, true);
file_put_contents(
    $home . '/.tms-os/config/panel-secret.php',
    "<?php return ['username'=>'admin','password_hash'=>" . var_export(password_hash('correct-horse', PASSWORD_DEFAULT), true) . "];\n"
);
file_put_contents($home . '/.tms-os/db-mode', "sqlite\n");
putenv('HOME=' . $home);
$_SERVER['HOME'] = $home;

require $root . '/app/Services/LoginApprovalService.php';
$approval = new LoginApprovalService();
$approval->enable('203.0.113.10', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120 Safari/537.36');

// Tìm cổng trống rồi chạy máy chủ HTTP thật với HOME tạm.
$socket = stream_socket_server('tcp://127.0.0.1:0');
ok17131($socket !== false, 'Không mở được cổng tạm.');
$port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$env = getenv();
$env['HOME'] = $home;
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $root . '/public', $root . '/public/index.php'],
    [['pipe', 'r'], ['file', $temp . '/server.log', 'a'], ['file', $temp . '/server.log', 'a']],
    $pipes,
    $root,
    $env
);
ok17131(is_resource($server), 'Không chạy được php -S.');

$http = function (string $method, string $path, ?array $json = null, array $cookies = []) use ($port): array {
    $headers = ['Content-Type: application/json'];
    if ($cookies) {
        $pairs = [];
        foreach ($cookies as $name => $value) {
            $pairs[] = $name . '=' . $value;
        }
        $headers[] = 'Cookie: ' . implode('; ', $pairs);
    }
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => implode("\r\n", $headers),
        'content' => $json === null ? '' : json_encode($json),
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 10,
    ]]);
    $body = (string)@file_get_contents('http://127.0.0.1:' . $port . $path, false, $context);
    $status = 0;
    $setCookies = [];
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+ (\d+)#', $line, $m)) {
            $status = (int)$m[1];
        }
        if (preg_match('/^Set-Cookie:\s*([^=;]+)=([^;]*)/i', $line, $m)) {
            $setCookies[trim($m[1])] = trim($m[2]);
        }
    }
    return ['status' => $status, 'body' => $body, 'cookies' => $setCookies];
};

try {
    // Chờ máy chủ sẵn sàng.
    $ready = false;
    for ($i = 0; $i < 50; $i++) {
        $probe = $http('GET', '/login');
        if ($probe['status'] === 200) {
            $ready = true;
            break;
        }
        usleep(100000);
    }
    ok17131($ready, 'Máy chủ thử nghiệm không sẵn sàng: ' . (string)@file_get_contents($temp . '/server.log'));

    // 1) Thiết bị lạ: tạo yêu cầu, còn chờ thì poll trả pending dạng JSON
    //    ngay cả khi trình duyệt chưa có cookie phiên/CSRF.
    $request = $approval->createRequest('admin', '198.51.100.7', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605 Safari/604');
    ok17131($request !== null, 'Không tạo được yêu cầu phê duyệt.');
    $poll = $http('POST', '/login/approval-status', ['id' => $request['id'], 'token' => $request['browser_token'], 'next' => '/dashboard']);
    $data = json_decode($poll['body'], true);
    ok17131($poll['status'] === 200 && ($data['status'] ?? '') === 'pending',
        'Poll khi đang chờ phải trả JSON pending, nhận HTTP ' . $poll['status'] . ': ' . substr($poll['body'], 0, 200));

    // 2) Sai token trình duyệt vẫn bị chặn (chống đoán mã giữ nguyên).
    $bad = $http('POST', '/login/approval-status', ['id' => $request['id'], 'token' => str_repeat('0', 64)]);
    $badData = json_decode($bad['body'], true);
    ok17131(($badData['status'] ?? '') === 'invalid', 'Sai token trình duyệt phải trả invalid.');

    // 3) Phê duyệt qua callback Telegram giả lập, poll tiếp phải nhận
    //    approved + cookie thiết bị tin cậy + cookie phiên đăng nhập.
    ok17131($approval->resolveFromTelegram($request['id'], $request['callback_code'], true) === 'approved',
        'Callback phê duyệt giả lập thất bại.');
    $poll = $http('POST', '/login/approval-status', ['id' => $request['id'], 'token' => $request['browser_token'], 'next' => '/dashboard']);
    $data = json_decode($poll['body'], true);
    ok17131($poll['status'] === 200 && ($data['status'] ?? '') === 'approved' && ($data['next'] ?? '') === '/dashboard',
        'Poll sau phê duyệt phải trả approved, nhận HTTP ' . $poll['status'] . ': ' . substr($poll['body'], 0, 200));
    ok17131(!empty($poll['cookies'][LoginApprovalService::COOKIE_NAME]), 'Thiếu cookie thiết bị tin cậy sau phê duyệt.');
    ok17131(!empty($poll['cookies']['TMSSESSID']), 'Thiếu cookie phiên sau phê duyệt.');

    // 4) Phiên vừa tạo vào được panel thật, không bị đá về /login.
    $dashboard = $http('GET', '/dashboard', null, ['TMSSESSID' => $poll['cookies']['TMSSESSID']]);
    ok17131($dashboard['status'] === 200, 'Phiên sau phê duyệt phải vào được /dashboard, nhận HTTP ' . $dashboard['status'] . '.');

    // 5) Yêu cầu đã tiêu thụ một lần: poll lại trả invalid, không cấp phiên nữa.
    $again = $http('POST', '/login/approval-status', ['id' => $request['id'], 'token' => $request['browser_token']]);
    $againData = json_decode($again['body'], true);
    ok17131(($againData['status'] ?? '') === 'invalid', 'Yêu cầu đã duyệt chỉ được tiêu thụ một lần.');

    // 6) Từ chối: poll trả denied dạng JSON để JS dừng đếm ngược, hiện rõ.
    $denied = $approval->createRequest('admin', '198.51.100.8', 'Mozilla/5.0 (iPhone) Safari/604');
    ok17131($denied !== null, 'Không tạo được yêu cầu thứ hai.');
    ok17131($approval->resolveFromTelegram($denied['id'], $denied['callback_code'], false) === 'denied', 'Từ chối giả lập thất bại.');
    $poll = $http('POST', '/login/approval-status', ['id' => $denied['id'], 'token' => $denied['browser_token']]);
    $data = json_decode($poll['body'], true);
    ok17131(($data['status'] ?? '') === 'denied', 'Poll sau từ chối phải trả denied.');

    // 7) Tin nhắn xác nhận Telegram xuống dòng thật, không còn literal \n.
    $telegram = (string)file_get_contents($root . '/app/Services/TelegramCommandService.php');
    ok17131(!str_contains($telegram, "'TMS OS · Đăng nhập panel\\n\\n'"),
        'Tin nhắn xác nhận Telegram còn literal \\n\\n.');
    ok17131(str_contains($telegram, '"TMS OS · Đăng nhập panel\n\n"'),
        'Tin nhắn xác nhận Telegram phải dùng xuống dòng thật.');

    // 8) JS trang chờ: nhận approved chuyển trang ngay, trạng thái cuối
    //    dừng đếm ngược, lỗi mạng/JSON vẫn thử lại.
    $loginView = (string)file_get_contents($root . '/app/Views/auth/login.php');
    ok17131(str_contains($loginView, "data.status==='approved'") && str_contains($loginView, 'location.href'),
        'JS phải chuyển trang ngay khi approved.');
    ok17131(str_contains($loginView, 'clearInterval'), 'JS phải dừng đếm ngược ở trạng thái cuối.');
    ok17131(str_contains($loginView, 'catch'), 'JS phải thử lại khi poll lỗi mạng.');

    echo "PASS: V17.1.31 poll phê duyệt đăng nhập qua HTTP thật (pending/approved/denied, phiên + cookie tin cậy, một lần, xuống dòng Telegram).\n";
} finally {
    proc_terminate($server);
    proc_close($server);
    remove17131($temp);
}
