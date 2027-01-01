<?php
declare(strict_types=1);
/**
 * V17.1.38: Quản lý nguồn điện qua ổ cắm Xiaomi Mi Smart Plug (miIO nội bộ).
 * Mã hóa/giải mã gói miIO, logic ngưỡng bật/tắt, token không lộ ra panel/log,
 * vòng canh chỉ đổi trạng thái khi cần, lỗi ổ cắm không làm sập vòng canh.
 */
$root = dirname(__DIR__);
$fail = static function (string $m): void { fwrite(STDERR, "FAIL: $m\n"); exit(1); };
$check = static function (bool $c, string $m) use ($fail): void { if (!$c) $fail($m); };

require $root . '/app/Services/MiioClient.php';
require $root . '/app/Services/SmartChargingService.php';

// --- Vector miIO tự tạo: mã hóa → gói → bóc gói → giải mã khớp gốc.
$token = '0123456789abcdef0123456789abcdef';
$plain = '{"id":1,"method":"set_power","params":["on"]}';
$cipher = MiioClient::encryptPayload($plain, $token);
$check(MiioClient::decryptPayload($cipher, $token) === $plain, 'Mã hóa/giải mã miIO không khớp.');
$packet = MiioClient::buildPacket(0x12345678, 1700000000, $plain, $token);
$check(unpack('n', substr($packet, 0, 2))[1] === 0x2131, 'Magic miIO sai.');
$check(unpack('n', substr($packet, 2, 2))[1] === strlen($packet), 'Độ dài gói miIO sai.');
$check(MiioClient::parsePacket($packet, $token) === $plain, 'Bóc gói miIO không khớp payload gốc.');
$check(MiioClient::parsePacket($packet, str_repeat('f', 32)) === null, 'Token sai vẫn bóc được gói.');
$tampered = $packet;
$tampered[40] = chr(ord($tampered[40]) ^ 0xff);
$check(MiioClient::parsePacket($tampered, $token) === null, 'Gói bị sửa vẫn qua checksum.');
$check(MiioClient::validToken($token) && !MiioClient::validToken('xyz'), 'Kiểm tra token sai.');

// --- Logic ngưỡng.
$check(SmartChargingService::desiredPower(20, 20, 80) === true, 'Pin = ngưỡng bật phải bật sạc.');
$check(SmartChargingService::desiredPower(15, 20, 80) === true, 'Pin dưới ngưỡng bật phải bật sạc.');
$check(SmartChargingService::desiredPower(80, 20, 80) === false, 'Pin = ngưỡng tắt phải tắt sạc.');
$check(SmartChargingService::desiredPower(95, 20, 80) === false, 'Pin trên ngưỡng tắt phải tắt sạc.');
$check(SmartChargingService::desiredPower(50, 20, 80) === null, 'Pin giữa hai ngưỡng phải giữ nguyên.');

// --- Dịch vụ với ổ cắm + cron giả lập.
$tmp = sys_get_temp_dir() . '/tms-v2138-' . bin2hex(random_bytes(4));
$home = $tmp . '/home';
mkdir($home, 0700, true);

$plug = new class {
    public ?bool $power = false;
    public int $setCalls = 0;
    public bool $fail = false;
    public bool $ignoreSet = false;
    public function powerState(): ?bool { if ($this->fail) throw new RuntimeException('Ổ cắm không phản hồi.'); return $this->power; }
    public function setPower(bool $on): void { if ($this->fail) throw new RuntimeException('Ổ cắm không phản hồi.'); $this->setCalls++; if (!$this->ignoreSet) $this->power = $on; }
    public function close(): void {}
};
$cron = new class {
    public array $saved = [];
    public array $deleted = [];
    public array $telegram = [];
    public function save(array $job): void { $this->saved[] = $job; }
    public function delete(string $id): void { $this->deleted[] = $id; }
    public function sendTelegramNotification(string $m): array { $this->telegram[] = $m; return ['ok' => true]; }
};
$batteryPct = 50;
$svc = new SmartChargingService(
    $home,
    static function () use (&$batteryPct, $plug): array {
        // Máy sạc thật khi ổ cắm bật; test cảnh báo sẽ ngắt mối liên hệ này.
        return ['percentage' => $batteryPct, 'state_label' => 'Đang xả', 'charging' => $plug->power === true && empty($GLOBALS['noCharge'])];
    },
    static fn(string $ip, string $tk): object => $plug,
    $cron,
);

// Mặc định tắt, chưa cấu hình.
$st = $svc->status(false);
$check($st['enabled'] === false && $st['configured'] === false && $st['on_percent'] === 40 && $st['off_percent'] === 80, 'Mặc định quản lý nguồn điện sai.');

// Bật khi chưa có token/IP bị từ chối; ngưỡng sai bị từ chối.
$check($svc->save(['enabled' => true, 'plug_ip' => '', 'plug_token' => '', 'on_percent' => 20, 'off_percent' => 80])['ok'] === false, 'Bật không token/IP vẫn cho qua.');
$check($svc->save(['enabled' => false, 'plug_ip' => '192.168.1.50', 'plug_token' => $token, 'on_percent' => 80, 'off_percent' => 20])['ok'] === false, 'Ngưỡng bật >= tắt vẫn cho qua.');
$check($svc->save(['enabled' => false, 'plug_ip' => '192.168.1.50', 'plug_token' => 'ngan', 'on_percent' => 20, 'off_percent' => 80])['ok'] === false, 'Token sai định dạng vẫn cho qua.');

// Lưu cấu hình + bật: file quyền 600, cron 5 phút đăng ký, token không lộ.
$r = $svc->save(['enabled' => true, 'plug_ip' => '192.168.1.50', 'plug_token' => $token, 'on_percent' => 20, 'off_percent' => 80, 'notify_telegram' => true]);
$check($r['ok'] === true, 'Lưu cấu hình hợp lệ thất bại: ' . $r['message']);
$configFile = $home . '/.tms-os/config/smart-charging.json';
$check(is_file($configFile) && (fileperms($configFile) & 0777) === 0600, 'File cấu hình chứa token không phải quyền 600.');
$check(($cron->saved[0]['schedule'] ?? '') === '*/5 * * * *', 'Cron vòng canh không phải 5 phút.');
$st = $svc->status();
$check($st['configured'] === true && $st['has_token'] === true && $st['plug_power'] === false, 'Trạng thái sau lưu sai.');
$check(!str_contains(json_encode($st), $token), 'Token lộ trong trạng thái panel.');
$log = (string)@file_get_contents($home . '/logs/services/smart-charging.log');
$check(!str_contains($log, $token), 'Token lộ trong nhật ký.');

// Sửa ngưỡng không nhập lại token: token cũ được giữ.
$r = $svc->save(['enabled' => true, 'plug_ip' => '192.168.1.50', 'plug_token' => '', 'on_percent' => 25, 'off_percent' => 85, 'notify_telegram' => true]);
$check($r['ok'] === true && $svc->config()['plug_token'] === $token, 'Để trống token làm mất token cũ.');
$svc->save(['enabled' => true, 'plug_ip' => '192.168.1.50', 'plug_token' => '', 'on_percent' => 20, 'off_percent' => 80, 'notify_telegram' => true]);

// Vòng canh: pin thấp bật, pin giữa giữ nguyên, pin cao tắt, không bật/tắt thừa.
$batteryPct = 18;
$r = $svc->run();
$check($r['action'] === 'on' && $plug->power === true && $plug->setCalls === 1, 'Pin thấp không bật sạc.');
$check(count($cron->telegram) === 1, 'Bật sạc không báo Telegram.');
$batteryPct = 19;
$r = $svc->run();
$check($r['action'] === 'none' && $plug->setCalls === 1, 'Ổ cắm đã bật vẫn bật lại (bật/tắt liên tục).');
$batteryPct = 50;
$r = $svc->run();
$check($r['action'] === 'none' && $plug->power === true, 'Pin giữa ngưỡng làm đổi trạng thái.');
$batteryPct = 82;
$r = $svc->run();
$check($r['action'] === 'off' && $plug->power === false && $plug->setCalls === 2, 'Pin cao không tắt sạc.');
$check(count($cron->telegram) === 2, 'Tắt sạc không báo Telegram.');

// Lỗi ổ cắm: ghi lỗi, không ném exception, vòng sau thử lại được.
$plug->fail = true;
$batteryPct = 10;
$r = $svc->run();
$check($r['action'] === 'error' && $svc->status(false)['last_error'] !== '', 'Lỗi ổ cắm không được ghi nhận.');
$plug->fail = false;
$r = $svc->run();
$check($r['action'] === 'on' && $plug->power === true, 'Vòng sau lỗi không thử lại được.');

// Thử tay + tắt tính năng gỡ cron.
$r = $svc->testPlug(false);
$check($r['ok'] === true && $plug->power === false, 'Tắt ổ cắm thử thất bại.');
$svc->save(['enabled' => false, 'plug_ip' => '192.168.1.50', 'plug_token' => '', 'on_percent' => 20, 'off_percent' => 80]);
$check(in_array('tms-smart-charging', $cron->deleted, true), 'Tắt tính năng không gỡ cron.');
$batteryPct = 5;
$check($svc->run()['action'] === 'none', 'Tính năng tắt vẫn chạy vòng canh.');


// Kiểm chứng sau lệnh: ổ cắm nhận lệnh mà trạng thái không đổi thì thử lại 3 lần rồi báo lỗi.
$svc->save(['enabled' => true, 'plug_ip' => '192.168.1.50', 'plug_token' => '', 'on_percent' => 40, 'off_percent' => 80, 'alert_percent' => 25, 'notify_telegram' => true]);
$plug->power = false; $plug->ignoreSet = true; $callsBefore = $plug->setCalls;
$batteryPct = 35;
$r = $svc->run();
$check($r['action'] === 'error' && $plug->setCalls === $callsBefore + 3, 'Lệnh không đạt không thử lại đủ 3 lần.');
$plug->ignoreSet = false;
$r = $svc->run();
$check($r['action'] === 'on' && $plug->power === true, 'Sau khi ổ cắm ăn lệnh lại không bật được.');

// Pin thấp không điện: cảnh báo Telegram một lần, chống spam trong 30 phút.
// Xóa mốc chống spam của ca lỗi trước để đo riêng ca cảnh báo này.
$stateFile = $home . '/.tms-os/config/smart-charging-state.json';
$state = json_decode((string)file_get_contents($stateFile), true); unset($state['last_alert_at']);
file_put_contents($stateFile, json_encode($state));
$telegramBefore = count($cron->telegram);
$plug->power = true; $GLOBALS['noCharge'] = true; // ổ cắm bật nhưng máy không nhận sạc
$batteryPct = 20;
$svc->run();
$check(count($cron->telegram) === $telegramBefore + 1, 'Pin thấp không điện không cảnh báo Telegram.');
$svc->run();
$check(count($cron->telegram) === $telegramBefore + 1, 'Cảnh báo pin thấp bị spam lặp ngay.');

// Giao diện + route + worker + version.
$view = (string)file_get_contents($root . '/app/Views/monitoring/index.php');
$check(str_contains($view, 'Quản lý nguồn điện') && str_contains($view, '/monitoring/smart-charging/save') && str_contains($view, 'Cách lấy IP và token'), 'Thẻ Quản lý nguồn điện thiếu trong trang Giám sát.');
$check(!str_contains($view, $token), 'Token mẫu lọt vào view.');
$web = (string)file_get_contents($root . '/routes/web.php');
$check(str_contains($web, '/monitoring/smart-charging/save') && str_contains($web, '/monitoring/smart-charging/test'), 'Thiếu route sạc thông minh.');
$check(is_file($root . '/scripts/tms-smart-charging.php'), 'Thiếu worker vòng canh.');
$check(str_contains((string)file_get_contents($root . '/config/app.php'), 'Platform V17.1.40'), 'Chưa bump V17.1.38.');
$check(str_contains((string)file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.40'), 'Service worker chưa bump V17.1.38.');

echo "PASS: miIO mã hóa/gói/checksum, ngưỡng 20/80, token kín quyền 600, vòng canh chống bật/tắt thừa, lỗi ổ cắm thử lại vòng sau.\n";
