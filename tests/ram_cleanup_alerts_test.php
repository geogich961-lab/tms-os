<?php
declare(strict_types=1);

/**
 * Hồi quy V17.1.15 — Tự dọn tiến trình Termux API treo + cảnh báo hết lặp.
 * Sự cố gốc 15/12/2026: RAM chạm 90%, Telegram nhận 3 tin giống hệt nhau
 * cùng phút; nguyên nhân phụ là hơn chục tiến trình TermuxApiReceiver treo
 * từ nhiều ngày, mỗi tiến trình giữ ~17 MB RAM.
 *
 * 1. StuckProcessCleaner: chỉ giết TermuxApiReceiver chạy quá 120 giây,
 *    không đụng tiến trình trẻ, tiến trình khác, hay chính mình.
 * 2. evaluate(): RAM vượt ngưỡng báo đúng một lần mỗi đợt, hồi phục báo
 *    đúng một lần; pin nguy kịch vẫn nhắc lại theo cooldown khẩn.
 * 3. run(): khóa flock — lượt thứ hai chạy chồng bị bỏ qua, không gửi trùng.
 */

function failRC(string $message): never { fwrite(STDERR, "FAIL: {$message}\n"); exit(1); }
function expectRC(bool $condition, string $message): void { if (!$condition) { failRC($message); } }

$root = realpath(dirname(__DIR__));
$temp = sys_get_temp_dir() . '/tms-ram-cleanup-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
putenv('HOME=' . $home);
@mkdir($home . '/.tms-os/config', 0700, true);

require $root . '/app/Core/helpers.php';
require $root . '/app/Core/CommandRunner.php';
require $root . '/app/Services/StuckProcessCleaner.php';
require $root . '/app/Services/OperationalAlertsService.php';

final class StubRamCron
{
    public array $saved = [];
    public array $deletedIds = [];
    public array $telegram = [];
    public function save(array $job): void { $this->saved[$job['id']] = $job; }
    public function delete(string $id): void { $this->deletedIds[] = $id; unset($this->saved[$id]); }
    public function all(): array { return array_values($this->saved); }
    public function sendTelegramNotification(string $message): array { $this->telegram[] = $message; return ['ok' => true]; }
}

try {
    // ---------- 1. Bộ dọn tiến trình treo (cây /proc giả lập) ----------
    $proc = $temp . '/proc';
    $now = 1_800_000_000;
    $btime = $now - 7 * 86400; // boot 7 ngày trước
    @mkdir($proc, 0700, true);
    file_put_contents($proc . '/stat', "cpu  1 2 3\nbtime {$btime}\n");
    file_put_contents($proc . '/meminfo', "MemTotal:        3821568 kB\nMemAvailable:     534016 kB\n");

    $makeProc = static function (int $pid, string $cmdline, int $ageSeconds) use ($proc, $btime, $now): void {
        @mkdir($proc . '/' . $pid, 0700, true);
        file_put_contents($proc . '/' . $pid . '/cmdline', str_replace(' ', "\0", $cmdline) . "\0");
        // starttime (trường 22) tính theo tick 100/giây kể từ boot.
        $startTicks = ($now - $ageSeconds - $btime) * 100;
        $rest = array_merge(['S'], array_fill(0, 18, '0'), [(string)$startTicks]);
        file_put_contents($proc . '/' . $pid . '/stat', $pid . ' (app_process) ' . implode(' ', $rest) . "\n");
    };

    $receiver = '/system/bin/app_process -Xnoimage-dex2oat / com.termux.termuxam.Am broadcast --user 0 -n com.termux.api/.TermuxApiReceiver --es api_method BatteryStatus';
    $makeProc(101, $receiver, 3 * 86400);   // treo 3 ngày → phải dọn
    $makeProc(102, $receiver, 3600);        // treo 1 giờ → phải dọn
    $makeProc(103, $receiver, 30);          // mới 30 giây (đang đo pin) → giữ
    $makeProc(104, 'node chay-game.js 8101 --lan --no-open', 86400); // game → giữ
    $makeProc(105, 'mariadbd --defaults-file=/home/qlcv-db/my.cnf', 86400); // DB → giữ

    $killedPids = [];
    $cleaner = new StuckProcessCleaner($proc, static function (int $pid) use (&$killedPids): bool {
        $killedPids[] = $pid;
        return true;
    });
    $result = $cleaner->clean($now);
    sort($killedPids);
    expectRC($killedPids === [101, 102], 'Chỉ được dọn TermuxApiReceiver treo quá 120 giây, thực tế: ' . implode(',', $killedPids));
    expectRC($result['killed'] === 2, 'Kết quả dọn phải báo đúng 2 tiến trình.');
    expectRC($result['avail_before_mb'] === 522, 'RAM khả dụng trước dọn phải đọc từ meminfo (534016 kB ≈ 522 MB).');

    // ---------- 2. Cảnh báo RAM báo một lần, hồi phục một lần ----------
    $cron = new StubRamCron();
    $service = new OperationalAlertsService($cron);
    $config = $service->saveConfig(['enabled' => '1', 'cooldown_minutes' => 60, 'ram_max_percent' => 85, 'cleanup_stuck_api' => '1']);
    expectRC($config['ram_max_percent'] === 85, 'Ngưỡng RAM cấu hình 85% phải được giữ.');
    expectRC(isset($cron->saved['tms-alerts-check']), 'Bật cảnh báo phải đăng ký cron 15 phút.');

    $metrics = static fn(int $ram): array => [
        'storage_free_percent' => 50,
        'ram_used_percent' => $ram,
        'battery' => ['available' => false, 'percentage' => null, 'status' => '', 'plugged' => '', 'temperature_c' => null],
        'tunnel' => ['configured' => false, 'running' => false],
    ];

    $state = [];
    $a1 = $service->evaluate($config, $metrics(92), $state);
    expectRC(isset($a1['ram']), 'RAM 92% vượt ngưỡng 85% phải báo lần đầu.');
    // Ba vòng liên tiếp vẫn cao (mô phỏng 3 tin trùng 15/12): không báo nữa,
    // kể cả khi cooldown 60 phút đã trôi qua mà đợt vi phạm chưa kết thúc.
    $state['last_sent']['ram'] = time() - 7200;
    $a2 = $service->evaluate($config, $metrics(93), $state);
    $a3 = $service->evaluate($config, $metrics(91), $state);
    expectRC(!isset($a2['ram']) && !isset($a3['ram']), 'Cùng một đợt RAM cao chỉ được báo đúng một lần.');
    // Hồi phục: báo đúng một lần.
    $service->evaluate($config, $metrics(70), $state);
    expectRC(($state['recovered'] ?? []) === ['ram'], 'RAM về bình thường phải sinh đúng một tin hồi phục.');
    $service->evaluate($config, $metrics(70), $state);
    expectRC(($state['recovered'] ?? []) === [], 'Hồi phục không được báo lặp vòng sau.');
    // Đợt mới sau khi đã hồi phục: báo lại bình thường (cooldown đã qua).
    $state['last_sent']['ram'] = time() - 7200;
    $a4 = $service->evaluate($config, $metrics(95), $state);
    expectRC(isset($a4['ram']), 'Đợt RAM cao mới phải báo lại.');

    // Pin nguy kịch vẫn nhắc lại theo cooldown khẩn (an toàn tắt nguồn).
    $crit = ['storage_free_percent' => 50, 'ram_used_percent' => 40,
        'battery' => ['available' => true, 'percentage' => 15, 'status' => 'DISCHARGING', 'plugged' => 'UNPLUGGED', 'temperature_c' => 30.0],
        'tunnel' => ['configured' => false, 'running' => false]];
    $state = [];
    $c1 = $service->evaluate($config, $crit, $state);
    $state['last_sent']['battery_critical'] = time() - 20 * 60;
    $c2 = $service->evaluate($config, $crit, $state);
    expectRC(isset($c1['battery_critical'], $c2['battery_critical']), 'Pin nguy kịch phải nhắc lại sau cooldown khẩn 15 phút.');

    // Tắt cảnh báo nhưng bật tự dọn: cron vẫn còn; tắt cả hai: gỡ cron.
    $service->saveConfig(['enabled' => '', 'cleanup_stuck_api' => '1']);
    expectRC(isset($cron->saved['tms-alerts-check']), 'Chỉ bật tự dọn tiến trình treo vẫn phải giữ cron 15 phút.');
    $service->saveConfig(['enabled' => '', 'cleanup_stuck_api' => '']);
    expectRC(!isset($cron->saved['tms-alerts-check']), 'Tắt cả cảnh báo lẫn tự dọn phải gỡ cron.');

    // ---------- 3. Khóa chống chạy chồng ----------
    $service->saveConfig(['enabled' => '1', 'cleanup_stuck_api' => '']);
    $lockFile = $home . '/.tms-os/config/alerts-check.lock';
    $held = fopen($lockFile, 'c');
    expectRC($held !== false && flock($held, LOCK_EX), 'Test phải giữ được khóa trước.');
    $before = count($cron->telegram);
    $skipped = $service->run();
    expectRC(($skipped['skipped'] ?? '') === 'locked', 'Lượt chạy chồng phải bị bỏ qua nhờ khóa.');
    expectRC(count($cron->telegram) === $before, 'Lượt bị bỏ qua không được gửi Telegram trùng.');
    flock($held, LOCK_UN);
    fclose($held);
    $ran = $service->run();
    expectRC(($ran['skipped'] ?? '') !== 'locked', 'Sau khi nhả khóa, vòng kiểm tra phải chạy bình thường.');

    echo "OK: ram cleanup + alerts V17.1.15\n";
} finally {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($temp);
}
