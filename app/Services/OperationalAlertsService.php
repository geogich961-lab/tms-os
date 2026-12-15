<?php
declare(strict_types=1);

/**
 * OperationalAlertsService — cảnh báo vận hành qua Telegram theo ngưỡng.
 *
 * Chạy mỗi 15 phút qua cron job "tms-alerts-check". Thu thập chỉ số đặc thù
 * của điện thoại cắm điện 24/7: dung lượng, RAM, pin cạn khi không có điện vào
 * (nguy cơ tắt nguồn — bổ sung V17.1.14), pin 100% quá lâu (nguy cơ phồng pin),
 * nhiệt độ (termux-api nếu có) và Cloudflare Tunnel rớt.
 * Mỗi loại cảnh báo chỉ gửi lại sau khoảng cooldown để không spam; khi một
 * bất thường đang theo dõi trở lại bình thường, gửi một tin "đã hồi phục".
 *
 * V17.1.15 — chống lặp tin + tự dọn tiến trình treo (sự cố 15/12/2026:
 * RAM chạm 90% và Telegram nhận 3 tin cảnh báo giống hệt nhau cùng phút):
 * - run() giữ khóa flock độc quyền: nhiều lượt cron chạy chồng nhau (cron
 *   engine + crond, hoặc vòng trước đo pin lâu) không còn cùng đọc state cũ
 *   rồi cùng gửi một cảnh báo.
 * - Cảnh báo theo cạnh: mỗi đợt vượt ngưỡng chỉ báo MỘT lần (riêng pin nguy
 *   kịch vẫn nhắc lại theo cooldown khẩn), hồi phục chỉ báo một lần và chỉ
 *   cho loại đã từng được báo.
 * - Trước khi đo, tự dọn tiến trình Termux API treo quá 120 giây
 *   (StuckProcessCleaner) — chính các tiến trình đo pin bị treo tích tụ là
 *   nguyên nhân phụ đẩy RAM lên ngưỡng.
 */
final class OperationalAlertsService
{
    private string $home;
    private string $configFile;
    private string $stateFile;
    private const CRON_JOB_ID = 'tms-alerts-check';

    /** $cron được truyền động để unit test stub được (cần all/save/delete/sendTelegramNotification). */
    public function __construct(private $cron)
    {
        $this->home = getenv('HOME') ?: '/data/data/com.termux/files/home';
        $this->configFile = $this->home . '/.tms-os/config/alerts.json';
        $this->stateFile = $this->home . '/.tms-os/config/alerts-state.json';
    }

    public function config(): array
    {
        $data = @json_decode((string)@file_get_contents($this->configFile), true);
        $config = is_array($data) ? $data : [];
        $low = max(10, min(60, (int)($config['battery_low_percent'] ?? 30)));
        $critical = max(5, min(40, (int)($config['battery_critical_percent'] ?? 20)));
        if ($critical >= $low) {
            $critical = max(5, $low - 5);
        }
        return [
            'enabled' => (bool)($config['enabled'] ?? false),
            'cooldown_minutes' => max(5, min(720, (int)($config['cooldown_minutes'] ?? 60))),
            'storage_min_free_percent' => max(1, min(50, (int)($config['storage_min_free_percent'] ?? 10))),
            'ram_max_percent' => max(50, min(99, (int)($config['ram_max_percent'] ?? 85))),
            'battery_full_max_minutes' => max(30, min(2880, (int)($config['battery_full_max_minutes'] ?? 240))),
            'temp_max_c' => max(35, min(80, (int)($config['temp_max_c'] ?? 48))),
            'check_tunnel' => (bool)($config['check_tunnel'] ?? true),
            'check_battery' => (bool)($config['check_battery'] ?? true),
            'check_battery_low' => (bool)($config['check_battery_low'] ?? true),
            'battery_low_percent' => $low,
            'battery_critical_percent' => $critical,
            'battery_critical_cooldown_minutes' => max(5, min(60, (int)($config['battery_critical_cooldown_minutes'] ?? 15))),
            'cleanup_stuck_api' => (bool)($config['cleanup_stuck_api'] ?? true),
        ];
    }

    public function saveConfig(array $input): array
    {
        $low = max(10, min(60, (int)($input['battery_low_percent'] ?? 30)));
        $critical = max(5, min(40, (int)($input['battery_critical_percent'] ?? 20)));
        if ($critical >= $low) {
            $critical = max(5, $low - 5);
        }
        $config = [
            'enabled' => (bool)($input['enabled'] ?? false),
            'cooldown_minutes' => max(5, min(720, (int)($input['cooldown_minutes'] ?? 60))),
            'storage_min_free_percent' => max(1, min(50, (int)($input['storage_min_free_percent'] ?? 10))),
            'ram_max_percent' => max(50, min(99, (int)($input['ram_max_percent'] ?? 85))),
            'battery_full_max_minutes' => max(30, min(2880, (int)($input['battery_full_max_minutes'] ?? 240))),
            'temp_max_c' => max(35, min(80, (int)($input['temp_max_c'] ?? 48))),
            'check_tunnel' => (bool)($input['check_tunnel'] ?? true),
            'check_battery' => (bool)($input['check_battery'] ?? true),
            'check_battery_low' => (bool)($input['check_battery_low'] ?? true),
            'battery_low_percent' => $low,
            'battery_critical_percent' => $critical,
            'battery_critical_cooldown_minutes' => max(5, min(60, (int)($input['battery_critical_cooldown_minutes'] ?? 15))),
            'cleanup_stuck_api' => (bool)($input['cleanup_stuck_api'] ?? false),
        ];
        $this->writeJson($this->configFile, $config);
        $this->syncCron();
        return $config;
    }

    /**
     * Đăng ký/gỡ cron job chạy mỗi 15 phút theo cấu hình.
     * Cron còn cần khi chỉ bật tự dọn tiến trình treo mà tắt cảnh báo.
     */
    public function syncCron(): void
    {
        $config = $this->config();
        if (!$config['enabled'] && !$config['cleanup_stuck_api']) {
            $this->cron->delete(self::CRON_JOB_ID);
            return;
        }
        $this->cron->save([
            'id' => self::CRON_JOB_ID,
            'name' => 'TMS Alerts Check',
            'command' => 'php ' . $this->home . '/tms-os/scripts/tms-alerts-check.php',
            'schedule' => '*/15 * * * *',
            'enabled' => true,
            'notify_telegram' => false,
        ]);
    }

    /** Thu thập chỉ số; thiếu nền tảng (Windows, không termux-api) trả null ở mục đó. */
    public function collectMetrics(): array
    {
        $home = $this->home;
        $total = @disk_total_space($home);
        $free = @disk_free_space($home);
        $metrics = [
            'storage_free_percent' => ($total && $free) ? (int)round($free / $total * 100) : null,
            'ram_used_percent' => null,
            'battery' => ['available' => false, 'percentage' => null, 'status' => '', 'plugged' => '', 'temperature_c' => null],
            'tunnel' => ['configured' => is_file($home . '/.tms-os/cloudflare-hosting/config.json'), 'running' => false],
        ];

        $meminfo = @file_get_contents('/proc/meminfo');
        if (is_string($meminfo) && preg_match('/MemTotal:\s+(\d+) kB/', $meminfo, $totalM) && preg_match('/MemAvailable:\s+(\d+) kB/', $meminfo, $availM)) {
            $totalKb = (int)$totalM[1];
            if ($totalKb > 0) {
                $metrics['ram_used_percent'] = (int)round((1 - (int)$availM[1] / $totalKb) * 100);
            }
        }

        $battery = CommandRunner::proc(['termux-battery-status'], 10);
        $data = @json_decode(trim($battery['out']), true);
        if ($battery['code'] === 0 && is_array($data) && isset($data['percentage'])) {
            $metrics['battery'] = [
                'available' => true,
                'percentage' => (int)$data['percentage'],
                'status' => (string)($data['status'] ?? ''),
                'plugged' => (string)($data['plugged'] ?? ''),
                'temperature_c' => isset($data['temperature']) ? (float)$data['temperature'] : null,
            ];
        }

        if ($metrics['tunnel']['configured']) {
            $pid = trim((string)@file_get_contents($home . '/.tms-os/cloudflare-hosting/tunnel.pid'));
            if (preg_match('/^\d+$/', $pid) && is_dir('/proc/' . $pid)) {
                $cmdline = @file_get_contents('/proc/' . $pid . '/cmdline');
                $metrics['tunnel']['running'] = is_string($cmdline) && str_contains($cmdline, 'cloudflared');
            }
        }
        return $metrics;
    }

    /** Nhãn thân thiện cho tin "đã hồi phục". */
    private const LABELS = [
        'storage' => 'Bộ nhớ sắp đầy',
        'ram' => 'RAM quá tải',
        'battery' => 'Pin đầy quá lâu',
        'battery_low' => 'Pin thấp, không có điện vào',
        'battery_critical' => 'Pin nguy kịch, không có điện vào',
        'temp' => 'Nhiệt độ cao',
        'tunnel' => 'Cloudflare Tunnel rớt',
    ];

    /**
     * So ngưỡng và chọn cảnh báo cần gửi, tôn trọng cooldown trong state.
     * Hàm thuần để test; không đụng mạng.
     *
     * Ngoài alerts cần gửi, hàm còn cập nhật vào $state:
     * - 'active': danh sách key đang vượt ngưỡng ở vòng này.
     * - 'recovered': key từng vượt ngưỡng ở vòng trước nhưng vòng này đã hết.
     *
     * @return array<string,string> alert_key => message
     */
    public function evaluate(array $config, array $metrics, array &$state): array
    {
        $state['battery_full_since'] = $state['battery_full_since'] ?? null;
        $state['last_sent'] = $state['last_sent'] ?? [];
        $battery = $metrics['battery'] ?? [];
        $isFull = ($battery['available'] ?? false)
            && (($battery['percentage'] ?? 0) >= 99 || ($battery['status'] ?? '') === 'FULL');

        if ($config['check_battery'] && $isFull) {
            if ($state['battery_full_since'] === null) {
                $state['battery_full_since'] = time();
            }
        } else {
            $state['battery_full_since'] = null;
        }

        $previousActive = array_values(array_filter((array)($state['active'] ?? []), 'is_string'));

        // --- Điều kiện vượt ngưỡng hiện tại (chưa lọc cooldown) ---
        $conditions = [];

        $storageFree = $metrics['storage_free_percent'] ?? null;
        if ($storageFree !== null && $storageFree <= $config['storage_min_free_percent']) {
            $conditions['storage'] = '💾 Bộ nhớ còn trống ' . $storageFree . '% (ngưỡng ' . $config['storage_min_free_percent'] . '%). Hãy dọn bớt file hoặc backup rồi xoá.';
        }

        $ramUsed = $metrics['ram_used_percent'] ?? null;
        if ($ramUsed !== null && $ramUsed >= $config['ram_max_percent']) {
            $conditions['ram'] = '🧠 RAM đang dùng ' . $ramUsed . '% (ngưỡng ' . $config['ram_max_percent'] . '%). Nhiều dịch vụ có thể bị kill ngẫu nhiên.';
        }

        if ($config['check_battery'] && $isFull && $state['battery_full_since'] !== null) {
            $fullMinutes = (int)round((time() - (int)$state['battery_full_since']) / 60);
            if ($fullMinutes >= $config['battery_full_max_minutes']) {
                $hours = (int)round($fullMinutes / 60);
                $conditions['battery'] = '🔋 Pin đã đầy ' . $hours . ' giờ liên tục. Pin sạc 100% quá lâu dễ phồng — nên ngắt sạc một lát nếu không dùng.';
            }
        }

        // Pin cạn + không có điện vào: tổ hợp làm máy tắt nguồn (bổ sung V17.1.14).
        $pct = $battery['percentage'] ?? null;
        if (($config['check_battery_low'] ?? true) && ($battery['available'] ?? false) && $pct !== null) {
            $status = strtoupper((string)($battery['status'] ?? ''));
            $plugged = strtoupper((string)($battery['plugged'] ?? ''));
            $charging = in_array($status, ['CHARGING', 'FULL'], true)
                || ($plugged !== '' && $plugged !== 'UNPLUGGED');
            if (!$charging && $pct <= (int)$config['battery_critical_percent']) {
                $conditions['battery_critical'] = '🆘 Pin chỉ còn ' . $pct . '% và KHÔNG có điện vào! Máy sắp tắt nguồn — xử lý ngay: bật ổ cắm qua ứng dụng Mi Home hoặc nhờ người ở nhà cắm sạc.';
            } elseif (!$charging && $pct <= (int)$config['battery_low_percent']) {
                $conditions['battery_low'] = '🔋 Pin còn ' . $pct . '% và đang không có điện vào (ngưỡng ' . (int)$config['battery_low_percent'] . '%). Nếu để cạn, máy sẽ tắt nguồn — hãy kiểm tra ổ cắm/bộ sạc sớm.';
            }
        }

        $temp = $battery['temperature_c'] ?? null;
        if ($temp !== null && $temp >= $config['temp_max_c']) {
            $conditions['temp'] = '🌡️ Nhiệt độ pin ' . $temp . '°C (ngưỡng ' . $config['temp_max_c'] . '°C). Kiểm tra chỗ thoát nhiệt của thiết bị.';
        }

        if ($config['check_tunnel'] && ($metrics['tunnel']['configured'] ?? false) && !($metrics['tunnel']['running'] ?? true)) {
            $conditions['tunnel'] = '🌐 Cloudflare Tunnel đã cấu hình nhưng cloudflared không chạy. Website công khai đang offline — vào Guardian/Cloudflare để khởi động lại.';
        }

        // --- Báo theo cạnh: mỗi đợt vượt ngưỡng chỉ báo một lần ---
        // 'notified' = các loại đã báo trong đợt vi phạm hiện tại. State cũ
        // chưa có khóa này thì coi các loại đang vi phạm là đã báo (tránh
        // báo lại + vẫn gửi được tin hồi phục sau nâng cấp).
        $notified = array_values(array_filter(
            (array)($state['notified'] ?? $previousActive),
            'is_string'
        ));
        $cooldown = $config['cooldown_minutes'] * 60;
        $criticalCooldown = (int)($config['battery_critical_cooldown_minutes'] ?? 15) * 60;
        $alerts = [];
        foreach ($conditions as $key => $message) {
            $limit = $key === 'battery_critical' ? $criticalCooldown : $cooldown;
            $cooldownElapsed = (int)($state['last_sent'][$key] ?? 0) <= time() - $limit;
            // Pin nguy kịch nhắc lại theo cooldown khẩn; loại khác chỉ báo
            // lần đầu của đợt (cooldown vẫn chặn báo dồn khi chỉ số nhấp
            // nhô quanh ngưỡng: chưa báo được vòng này thì vòng sau báo).
            $shouldSend = $key === 'battery_critical'
                ? $cooldownElapsed
                : (!in_array($key, $notified, true) && $cooldownElapsed);
            if ($shouldSend) {
                $alerts[$key] = $message;
                $state['last_sent'][$key] = time();
                if (!in_array($key, $notified, true)) {
                    $notified[] = $key;
                }
            }
        }

        $state['active'] = array_keys($conditions);
        // Hồi phục: chỉ báo cho loại đã từng được báo, đúng một lần.
        $recoveredAll = array_values(array_diff($previousActive, $state['active']));
        $state['recovered'] = array_values(array_intersect($recoveredAll, $notified));
        $state['notified'] = array_values(array_diff($notified, $recoveredAll));
        return $alerts;
    }

    /**
     * Một vòng kiểm tra: khóa chống chạy chồng → dọn tiến trình treo →
     * thu thập → đánh giá → gửi Telegram → lưu state.
     */
    public function run(): array
    {
        $config = $this->config();

        // Khóa độc quyền không chờ: lượt cron khác đang chạy thì lượt này
        // bỏ qua lặng lẽ. Đây là chốt chống gửi trùng nhiều tin cùng phút
        // khi cron engine/crond cùng kích hoạt hoặc vòng trước chạy lâu.
        $lockDir = dirname($this->stateFile);
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0700, true);
        }
        $lockHandle = @fopen($lockDir . '/alerts-check.lock', 'c');
        if ($lockHandle !== false && !flock($lockHandle, LOCK_EX | LOCK_NB)) {
            fclose($lockHandle);
            return ['ok' => true, 'alerts' => [], 'metrics' => [], 'skipped' => 'locked'];
        }

        try {
            return $this->runLocked($config);
        } finally {
            if ($lockHandle !== false) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
            }
        }
    }

    private function runLocked(array $config): array
    {
        $state = @json_decode((string)@file_get_contents($this->stateFile), true);
        $state = is_array($state) ? $state : [];

        // Dọn tiến trình Termux API treo trước khi đo để chỉ số RAM phản
        // ánh đúng sau khi đã giải phóng; ghi nhật ký khi có dọn thật.
        if ($config['cleanup_stuck_api']) {
            try {
                $cleanup = (new StuckProcessCleaner())->clean();
                $state['last_cleanup'] = ['at' => date('c')] + $cleanup;
                if ($cleanup['killed'] > 0) {
                    $this->logCleanup($cleanup);
                }
            } catch (Throwable) {
                // Dọn lỗi không được chặn vòng cảnh báo.
            }
        }

        $metrics = $this->collectMetrics();
        $alerts = $config['enabled'] ? $this->evaluate($config, $metrics, $state) : [];
        if ($alerts !== []) {
            $message = "⚠️ TMS OS cảnh báo vận hành\n" . implode("\n", $alerts);
            try {
                $this->cron->sendTelegramNotification($message);
            } catch (Throwable) {
                // Không cho lỗi gửi Telegram chặn vòng kiểm tra.
            }
        }
        $recovered = $config['enabled'] ? array_values((array)($state['recovered'] ?? [])) : [];
        if ($recovered !== []) {
            $labels = array_map(static fn(string $key): string => self::LABELS[$key] ?? $key, $recovered);
            try {
                $this->cron->sendTelegramNotification("✅ TMS OS — đã hồi phục\nCác bất thường sau đã trở lại bình thường: " . implode('; ', $labels) . '.');
            } catch (Throwable) {
                // Không cho lỗi gửi Telegram chặn vòng kiểm tra.
            }
            $state['last_recovered'] = $recovered;
        }
        unset($state['recovered']);
        $state['last_run'] = date('c');
        $state['last_alerts'] = array_keys($alerts);
        $state['last_metrics'] = $metrics;
        $this->writeJson($this->stateFile, $state);
        return ['ok' => true, 'alerts' => $alerts, 'metrics' => $metrics];
    }

    public function status(): array
    {
        $state = @json_decode((string)@file_get_contents($this->stateFile), true);
        $registered = false;
        foreach ((array)$this->cron->all() as $job) {
            if ((string)($job['id'] ?? '') === self::CRON_JOB_ID) {
                $registered = true;
            }
        }
        return [
            'config' => $this->config(),
            'state' => is_array($state) ? $state : null,
            'cron_registered' => $registered,
            'termux_api_available' => CommandRunner::proc(['termux-battery-status'], 5)['code'] === 0,
        ];
    }

    /** Nhật ký mỗi lần dọn được tiến trình treo: số lượng + RAM trước/sau. */
    private function logCleanup(array $cleanup): void
    {
        $dir = $this->home . '/logs/services';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $file = $dir . '/alerts-cleanup.log';
        // Cắt ngắn khi nhật ký phình quá 256 KB (giữ phần mới nhất).
        if (is_file($file) && (int)@filesize($file) > 262144) {
            $tail = (string)@file_get_contents($file, false, null, -65536);
            @file_put_contents($file, $tail, LOCK_EX);
        }
        $line = sprintf(
            "%s da don %d tien trinh Termux API treo (pid: %s), RAM kha dung %s MB -> %s MB\n",
            date('Y-m-d H:i:s'),
            (int)$cleanup['killed'],
            implode(',', (array)$cleanup['pids']),
            $cleanup['avail_before_mb'] === null ? '?' : (string)$cleanup['avail_before_mb'],
            $cleanup['avail_after_mb'] === null ? '?' : (string)$cleanup['avail_after_mb']
        );
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    private function writeJson(string $file, array $data): void
    {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $tmp = $file . '.tmp-' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n", LOCK_EX) !== false) {
            @chmod($tmp, 0600);
            @rename($tmp, $file);
        } else {
            @unlink($tmp);
        }
    }
}
