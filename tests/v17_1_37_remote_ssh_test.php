<?php
declare(strict_types=1);
/**
 * V17.1.37: SSH từ xa qua Cloudflare Tunnel (Xperia Android 7 không cài
 * được Tailscale). Công tắc chỉ bật khi đã xác nhận Cloudflare Access,
 * sshd tự bật cùng TMS-OS qua script start-filebrowser-ssh-remote.sh,
 * tắt thì gỡ tự khởi động và chỉ dừng sshd đã xác minh cmdline.
 */
$root = dirname(__DIR__);
$fail = static function (string $m): void { fwrite(STDERR, "FAIL: $m\n"); exit(1); };
$check = static function (bool $c, string $m) use ($fail): void { if (!$c) $fail($m); };

$tmp = sys_get_temp_dir() . '/tms-v2137-' . bin2hex(random_bytes(4));
$home = $tmp . '/home'; $bin = $tmp . '/bin';
foreach ([$home . '/.tms-os/cloudflare-hosting', $home . '/logs/services', $bin] as $d) mkdir($d, 0700, true);
file_put_contents($home . '/.tms-os/cloudflare-hosting/config.json', json_encode(['panel_hostname' => 'taone.thc.io.vn']));

// sshd giả: tiến trình thật có argv0 là sshd để quét /proc xác minh được.
file_put_contents($bin . '/sshd', "#!/bin/bash\n(exec -a sshd sleep 60 >/dev/null 2>&1 &)\nexit 0\n");
chmod($bin . '/sshd', 0755);
putenv('PATH=' . $bin . ':' . getenv('PATH'));
putenv('USER=u0_a316');

require $root . '/app/Services/RemoteSshService.php';
$svc = new RemoteSshService($home);

// Gợi ý tên miền + lệnh SSH sẵn copy.
$check($svc->suggestedHostname('taone.thc.io.vn') === 'ssh.thc.io.vn', 'Gợi ý tên miền SSH sai.');
$check($svc->suggestedHostname('thc.io.vn') === 'ssh.thc.io.vn', 'Gợi ý từ domain gốc sai.');
$check($svc->validHostname('ssh.thc.io.vn'), 'Tên miền hợp lệ bị loại.');
$check(!$svc->validHostname('ssh'), 'Tên miền thiếu domain vẫn qua.');
$check(!$svc->validHostname('ssh.thc.io.vn; rm -rf /'), 'Tên miền chứa ký tự nguy hiểm vẫn qua.');
$cmds = $svc->commands('u0_a316', 'ssh.thc.io.vn');
$check($cmds['windows'] === 'ssh -o ProxyCommand="cloudflared access ssh --hostname %h" u0_a316@ssh.thc.io.vn', 'Lệnh SSH Windows sai: ' . $cmds['windows']);
$check($cmds['unix'] === "ssh -o ProxyCommand='cloudflared access ssh --hostname %h' u0_a316@ssh.thc.io.vn", 'Lệnh SSH macOS/Linux sai: ' . $cmds['unix']);

$status = $svc->status();
$check($status['enabled'] === false, 'Mặc định phải tắt.');
$check($status['hostname'] === 'ssh.thc.io.vn', 'Trạng thái chưa gợi ý tên miền từ panel.');
$check($status['username'] === 'u0_a316', 'Chưa hiện tên người dùng Termux thật.');
$check($status['port'] === 8022, 'Cổng SSH phải là 8022.');

// Chưa xác nhận Access thì không bật được, không ghi cấu hình.
try {
    $svc->enable('ssh.thc.io.vn', false);
    $fail('Bật được khi chưa xác nhận Access.');
} catch (RuntimeException $e) {
    $check(str_contains($e->getMessage(), 'Access'), 'Thông báo thiếu Access chưa rõ.');
}
$check(!is_file($home . '/.tms-os/config/remote-ssh.json'), 'Chưa xác nhận Access mà đã ghi cấu hình.');

// Bật đúng: cấu hình + script tự khởi động + sshd lên thật.
$result = $svc->enable('ssh.thc.io.vn', true);
$check($result['ok'] === true, 'Bật SSH từ xa thất bại: ' . $result['message']);
$cfg = json_decode((string)file_get_contents($home . '/.tms-os/config/remote-ssh.json'), true);
$check(($cfg['enabled'] ?? false) === true && ($cfg['hostname'] ?? '') === 'ssh.thc.io.vn', 'Cấu hình bật chưa đúng.');
$check(($cfg['access_confirmed_at'] ?? 0) > 0, 'Chưa ghi thời điểm xác nhận Access.');
$autostart = $home . '/.tms-os/scripts/start-filebrowser-ssh-remote.sh';
$check(is_file($autostart), 'Thiếu script tự khởi động sshd.');
$script = (string)file_get_contents($autostart);
$check(str_contains($script, 'pgrep -x sshd'), 'Script tự khởi động chưa idempotent theo tên tiến trình.');
$check(str_contains($script, '"enabled": true'), 'Script tự khởi động chưa kiểm tra công tắc.');
$check($svc->sshdPids() !== [], 'sshd giả chưa chạy sau khi bật.');
$check(str_contains((string)file_get_contents($home . '/logs/services/remote-ssh.log'), 'Bật SSH từ xa'), 'Chưa ghi nhật ký bật.');

// Tắt kèm dừng sshd: gỡ tự khởi động, sshd đã xác minh bị dừng.
$result = $svc->disable(true);
$check($result['ok'] === true, 'Tắt SSH từ xa thất bại.');
$check(!is_file($autostart), 'Tắt rồi vẫn còn script tự khởi động.');
$cfg = json_decode((string)file_get_contents($home . '/.tms-os/config/remote-ssh.json'), true);
$check(($cfg['enabled'] ?? true) === false && ($cfg['manage_sshd'] ?? false) === true, 'Cấu hình tắt chưa đúng.');
for ($i = 0; $i < 25 && $svc->sshdPids() !== []; $i++) usleep(200000);
$check($svc->sshdPids() === [], 'sshd vẫn chạy sau khi tắt kèm dừng.');

// Giao diện + route + start-tms + version.
$view = (string)file_get_contents($root . '/app/Views/network/index.php');
foreach (['SSH từ xa qua Cloudflare Tunnel', 'Public Hostname', 'Cloudflare Access', 'access_confirmed', 'cloudflared', 'authorized_keys', 'không lưu mật khẩu SSH'] as $needle) {
    $check(str_contains($view, $needle), 'Trang Mạng thiếu: ' . $needle);
}
$web = (string)file_get_contents($root . '/routes/web.php');
$check(str_contains($web, '/network/remote-ssh/enable') && str_contains($web, '/network/remote-ssh/disable'), 'Thiếu route bật/tắt SSH từ xa.');
$start = (string)file_get_contents($root . '/scripts/start-tms.sh');
$check(str_contains($start, 'manage_sshd'), 'start-tms chưa tôn trọng công tắc tắt sshd.');
$check(str_contains((string)file_get_contents($root . '/config/app.php'), 'Platform V17.1.38'), 'Chưa bump V17.1.38.');
$check(str_contains((string)file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.38'), 'Service worker chưa bump V17.1.38.');

echo "PASS v17_1_37_remote_ssh_test\n";
