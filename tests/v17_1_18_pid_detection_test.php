<?php
declare(strict_types=1);

// Hồi quy V17.1.18: nhận diện PID an toàn.
// Sự cố 26/12/2026 trên Xperia: `fuser 9000/tcp` trên Android/Termux trả
// danh sách PID không liên quan (gồm tiến trình node của ứng dụng khác),
// panel báo PID PHP Engine là PID ứng dụng lạ; guardian.pid chứa PID cũ
// đã chết khiến panel/watchdog tưởng Guardian dừng và thử khởi động lại
// mỗi phút trong khi daemon thật vẫn chạy.

$root = dirname(__DIR__);
$fail = static function (string $message): void {
    fwrite(STDERR, "FAIL: $message\n");
    exit(1);
};
$read = static fn(string $rel): string => (string) file_get_contents($root . '/' . $rel);

// 1. Không còn tra/tắt tiến trình theo cổng bằng fuser ở bất kỳ script nào.
foreach (glob($root . '/scripts/*.sh') ?: [] as $script) {
    foreach (file($script) ?: [] as $line) {
        $trimmed = ltrim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) continue;
        if (str_contains($line, 'fuser')) {
            $fail(basename($script) . ' vẫn dùng fuser ngoài comment: ' . trim($line));
        }
    }
}
$core = $read('scripts/tms-service-core.sh');
if (!str_contains($core, "first_pid -f 'php-fpm: master process")) {
    $fail('php_pid chưa nhận diện php-fpm master qua cmdline.');
}

// 2. Guardian/watchdog/panel đều quét daemon thật và tự lành pidfile.
$guardian = $read('scripts/tms-guardian.sh');
if (!str_contains($guardian, 'scan_daemon_pid')) $fail('Guardian chưa quét daemon thật.');
$watchdog = $read('scripts/tms-watchdog.sh');
if (!str_contains($watchdog, 'tms-guardian.sh daemon') || !str_contains($watchdog, '/proc/[0-9]*')) {
    $fail('Watchdog chưa quét daemon Guardian thật khi pidfile cũ.');
}
$service = $read('app/Services/GuardianService.php');
if (!str_contains($service, "glob('/proc/[0-9]*')")) $fail('GuardianService chưa quét daemon thật.');

// 3. Chạy thật Guardian trong HOME tạm: pidfile bị ghi PID cũ thì status
// phải tự lành về PID daemon thật; stop phải tắt đúng daemon đó.
$temp = sys_get_temp_dir() . '/tms-v17118-pid-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
mkdir($home . '/tms-os/scripts', 0700, true);
mkdir($home . '/.tms-os', 0700, true);
copy($root . '/scripts/tms-guardian.sh', $home . '/tms-os/scripts/tms-guardian.sh');
copy($root . '/scripts/tms-service-core.sh', $home . '/tms-os/scripts/tms-service-core.sh');
file_put_contents($home . '/.tms-os/guardian.conf',
    "ENABLED=1\nINTERVAL=30\nAUTO_REPAIR=0\nCHECK_PANEL=0\nCHECK_WEBSITE=0\nCHECK_DATABASE=0\nCHECK_TUNNEL=0\nCHECK_CRON=0\nMAX_REPAIRS_PER_HOUR=6\n");
file_put_contents($home . '/.tms-os/db-mode', "sqlite\n");
$run = static function (string $action) use ($home): int {
    $cmd = 'HOME=' . escapeshellarg($home) . ' bash '
        . escapeshellarg($home . '/tms-os/scripts/tms-guardian.sh') . ' ' . $action . ' >/dev/null 2>&1';
    exec($cmd, $out, $code);
    return $code;
};
try {
    if ($run('start') !== 0) $fail('Guardian không start được trong sandbox.');
    usleep(1500000);
    $pid = trim((string) file_get_contents($home . '/.tms-os/guardian.pid'));
    if (!preg_match('/^\d+$/', $pid) || !is_dir('/proc/' . $pid)) $fail('Pidfile sau start không trỏ daemon thật.');
    // Làm hỏng pidfile như sự cố thật rồi kiểm tra tự lành.
    file_put_contents($home . '/.tms-os/guardian.pid', "999999\n");
    if ($run('status') !== 0) $fail('Status báo dừng sai khi pidfile cũ nhưng daemon vẫn chạy.');
    $healed = trim((string) file_get_contents($home . '/.tms-os/guardian.pid'));
    if ($healed !== $pid) $fail("Pidfile chưa tự lành về PID thật ($healed !== $pid).");
    if ($run('start') !== 0) $fail('Start lại khi daemon đang chạy phải là no-op thành công.');
    if (trim((string) file_get_contents($home . '/.tms-os/guardian.pid')) !== $pid) {
        $fail('Start lại đã sinh daemon trùng hoặc ghi đè pidfile sai.');
    }
    if ($run('stop') !== 0) $fail('Guardian stop thất bại.');
    usleep(500000);
    $cmdline = (string) @file_get_contents('/proc/' . $pid . '/cmdline');
    if (str_contains(str_replace("\0", ' ', $cmdline), 'tms-guardian.sh daemon')) {
        $fail('Daemon vẫn sống sau stop.');
    }
    if ($run('status') === 0) $fail('Status vẫn báo chạy sau khi đã stop.');
} finally {
    $run('stop');
    exec('rm -rf ' . escapeshellarg($temp));
}

echo "PASS: V17.1.18 không dùng fuser theo cổng, PID PHP qua cmdline, Guardian tự lành pidfile cũ và stop đúng daemon.\n";
