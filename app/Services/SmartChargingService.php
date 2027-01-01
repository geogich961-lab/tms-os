<?php
declare(strict_types=1);

/**
 * SmartChargingService — Quản lý nguồn điện cho Sony Xperia SO-04J (không root)
 * chạy TMS-OS 24/7, dây sạc luôn cắm qua ổ cắm Xiaomi Mi Smart Plug.
 *
 * Ổ cắm Xiaomi Mi Smart Plug (Mi Home) điều khiển qua miIO nội bộ
 * (MiioClient, UDP 54321). Vòng canh chạy mỗi 5 phút qua cron:
 * pin <= ngưỡng bật (mặc định 40%, chỉnh được 5–95%) thì bật ổ cắm,
 * pin >= ngưỡng tắt (mặc định 80%) thì tắt, đỡ chai pin và đỡ nóng máy.
 *
 * Bài học cứng 12/11/2026: lịch hẹn giờ Mi Home từng không chạy khiến máy
 * hết pin sập hệ thống. Vì vậy không tin lịch hẹn/trạng thái giả định:
 * sau mỗi lệnh phải đọc lại trạng thái thật của ổ cắm và đối chiếu máy
 * có đang sạc thật không; lệnh không đạt thì thử lại, ghi nhật ký, cảnh báo.
 * Pin thấp mà không có điện vào thì cảnh báo Telegram, lặp có giới hạn.
 *
 * Token ổ cắm lưu trong ~/.tms-os/config/smart-charging.json quyền 600,
 * không hiện lại trong panel, không ghi vào log. Mặc định tắt tính năng
 * tới khi Cường nhập IP/token và bật công tắc.
 */
final class SmartChargingService
{
    private const CRON_JOB_ID = 'tms-smart-charging';
    private const DEFAULT_ON = 40;
    private const ALERT_COOLDOWN_SECONDS = 1800; // nhắc lại tối đa mỗi 30 phút
    private const MAX_ATTEMPTS = 3;
    private const DEFAULT_OFF = 80;

    private string $home;
    private string $configFile;
    private string $stateFile;
    private string $logFile;
    /** @var null|callable():array */
    private $batteryProvider;
    /** @var null|callable(string,string):object */
    private $plugFactory;
    private ?object $cron;

    /**
     * Các callable/object được truyền động để unit test stub được:
     * $batteryProvider trả mảng pin kiểu MonitoringService::batteryStatus(),
     * $plugFactory tạo client ổ cắm (powerState/setPower/close),
     * $cron cần save/delete/sendTelegramNotification.
     */
    public function __construct(
        ?string $home = null,
        ?callable $batteryProvider = null,
        ?callable $plugFactory = null,
        ?object $cron = null,
    ) {
        $this->home = $home ?: (getenv('HOME') ?: '/data/data/com.termux/files/home');
        $this->configFile = $this->home . '/.tms-os/config/smart-charging.json';
        $this->stateFile = $this->home . '/.tms-os/config/smart-charging-state.json';
        $this->logFile = $this->home . '/logs/services/smart-charging.log';
        $this->batteryProvider = $batteryProvider;
        $this->plugFactory = $plugFactory;
        $this->cron = $cron;
    }

    /** Cấu hình đầy đủ (kể cả token) — chỉ dùng nội bộ, không đưa ra view. */
    public function config(): array
    {
        $defaults = [
            'enabled' => false,
            'plug_ip' => '',
            'plug_token' => '',
            'on_percent' => self::DEFAULT_ON,
            'off_percent' => self::DEFAULT_OFF,
            'notify_telegram' => true,
            'alert_percent' => 25,
        ];
        $raw = @file_get_contents($this->configFile);
        $data = is_string($raw) ? @json_decode($raw, true) : null;
        if (!is_array($data)) return $defaults;
        $config = array_merge($defaults, array_intersect_key($data, $defaults));
        $config['enabled'] = (bool)$config['enabled'];
        $config['notify_telegram'] = (bool)$config['notify_telegram'];
        $config['on_percent'] = (int)$config['on_percent'];
        $config['off_percent'] = (int)$config['off_percent'];
        $config['alert_percent'] = (int)($config['alert_percent'] ?? 25);
        return $config;
    }

    /** Trạng thái cho panel — tuyệt đối không chứa token. */
    public function status(bool $probePlug = true): array
    {
        $config = $this->config();
        $battery = $this->battery();
        $state = $this->state();
        $plugPower = null;
        $plugError = '';
        if ($probePlug && $config['plug_ip'] !== '' && $config['plug_token'] !== '') {
            try {
                $plug = $this->plug($config);
                $plugPower = $plug->powerState();
                if ($plugPower === null) $plugError = 'Ổ cắm không trả trạng thái (kiểm tra IP/token).';
                $plug->close();
            } catch (Throwable $e) {
                $plugError = $e->getMessage();
            }
        }
        return [
            'enabled' => $config['enabled'],
            'configured' => $config['plug_ip'] !== '' && $config['plug_token'] !== '',
            'plug_ip' => $config['plug_ip'],
            'has_token' => $config['plug_token'] !== '',
            'on_percent' => $config['on_percent'],
            'off_percent' => $config['off_percent'],
            'notify_telegram' => $config['notify_telegram'],
            'alert_percent' => $config['alert_percent'],
            'battery_percent' => $battery['percentage'] ?? null,
            'battery_label' => (string)($battery['state_label'] ?? 'Không xác định'),
            'charging' => $battery['charging'] ?? null,
            'plug_power' => $plugPower,
            'plug_error' => $plugError,
            'last_action' => $state['last_action'] ?? null,
            'last_action_at' => $state['last_action_at'] ?? null,
            'last_check_at' => $state['last_check_at'] ?? null,
            'last_error' => $state['last_error'] ?? '',
        ];
    }

    /**
     * Lưu cấu hình từ panel. Token để trống nghĩa là giữ token cũ
     * (panel không hiện lại token nên không bắt nhập lại mỗi lần sửa ngưỡng).
     */
    public function save(array $input): array
    {
        $config = $this->config();
        $ip = trim((string)($input['plug_ip'] ?? ''));
        $token = trim((string)($input['plug_token'] ?? ''));
        $on = (int)($input['on_percent'] ?? self::DEFAULT_ON);
        $off = (int)($input['off_percent'] ?? self::DEFAULT_OFF);
        $enabled = !empty($input['enabled']);
        $alert = (int)($input['alert_percent'] ?? 25);

        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return ['ok' => false, 'message' => 'Địa chỉ IP ổ cắm không hợp lệ.'];
        }
        if ($token !== '' && !MiioClient::validToken($token)) {
            return ['ok' => false, 'message' => 'Token ổ cắm phải là 32 ký tự hex (0-9, a-f).'];
        }
        if ($alert < 5 || $alert > 95) {
            return ['ok' => false, 'message' => 'Ngưỡng cảnh báo pin thấp phải trong 5–95%.'];
        }
        if ($on < 5 || $on > 95 || $off < 5 || $off > 95 || $on >= $off) {
            return ['ok' => false, 'message' => 'Ngưỡng phải trong 5–95% và ngưỡng bật nhỏ hơn ngưỡng tắt.'];
        }
        if ($token !== '') $config['plug_token'] = strtolower($token);
        if ($enabled && ($ip === '' || $config['plug_token'] === '')) {
            return ['ok' => false, 'message' => 'Nhập IP và token ổ cắm trước khi bật quản lý nguồn điện.'];
        }
        $config['plug_ip'] = $ip;
        $config['on_percent'] = $on;
        $config['off_percent'] = $off;
        $config['enabled'] = $enabled;
        $config['notify_telegram'] = !empty($input['notify_telegram']);
        $config['alert_percent'] = $alert;

        $dir = dirname($this->configFile);
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (@file_put_contents($this->configFile, $json, LOCK_EX) === false) {
            return ['ok' => false, 'message' => 'Không ghi được cấu hình quản lý nguồn điện.'];
        }
        @chmod($this->configFile, 0600);
        $this->syncCron($config);
        $this->log('Lưu cấu hình: ' . ($enabled ? 'bật' : 'tắt') . ", ngưỡng {$on}%–{$off}%, IP " . ($ip ?: '(chưa nhập)'));
        return ['ok' => true, 'message' => $enabled
            ? "Đã bật quản lý nguồn điện: pin ≤ {$on}% bật sạc, ≥ {$off}% tắt sạc."
            : 'Đã lưu cấu hình quản lý nguồn điện (đang tắt).'];
    }

    /** Bật/tắt ổ cắm thử ngay từ panel (không phụ thuộc ngưỡng pin). */
    public function testPlug(bool $on): array
    {
        $config = $this->config();
        if ($config['plug_ip'] === '' || $config['plug_token'] === '') {
            return ['ok' => false, 'message' => 'Nhập IP và token ổ cắm rồi lưu trước khi thử.'];
        }
        try {
            $plug = $this->plug($config);
            $this->setPowerVerified($plug, $on);
            $plug->close();
        } catch (Throwable $e) {
            $this->log('Thử ổ cắm thất bại: ' . $e->getMessage());
            return ['ok' => false, 'message' => $e->getMessage()];
        }
        $this->recordAction($on ? 'on' : 'off', 'thử tay từ panel');
        return ['ok' => true, 'message' => 'Đã ' . ($on ? 'bật' : 'tắt') . ' ổ cắm.'];
    }

    /**
     * Một vòng canh (cron mỗi 5 phút). Chỉ đổi trạng thái khi cần để
     * chống bật/tắt liên tục; lỗi ổ cắm ghi log, vòng sau thử lại.
     */
    public function run(): array
    {
        $config = $this->config();
        $result = ['action' => 'none', 'battery_percent' => null, 'message' => ''];
        if (!$config['enabled']) {
            $result['message'] = 'Quản lý nguồn điện đang tắt.';
            return $result;
        }
        $battery = $this->battery();
        $percent = $battery['percentage'] ?? null;
        $result['battery_percent'] = $percent;
        $this->touchCheck();
        if ($percent === null) {
            $result['message'] = 'Không đọc được pin, bỏ qua vòng này.';
            $this->log($result['message']);
            return $result;
        }
        $want = self::desiredPower((int)$percent, $config['on_percent'], $config['off_percent']);
        $charging = $battery['charging'] ?? null;
        if ($want === null) {
            $result['message'] = "Pin {$percent}% trong vùng giữ nguyên ({$config['on_percent']}–{$config['off_percent']}%).";
            $this->checkLowBatteryNoPower($config, (int)$percent, $charging, null);
            return $result;
        }
        try {
            $plug = $this->plug($config);
            $current = $plug->powerState();
            if ($current === $want) {
                $plug->close();
                $result['message'] = "Pin {$percent}%, ổ cắm đã " . ($want ? 'bật' : 'tắt') . ' sẵn (đã đọc lại xác nhận).';
                // Ổ cắm bật mà máy không sạc thật = dây/củ sạc có vấn đề.
                if ($want && $charging === false) {
                    $this->alertNoPower($config, (int)$percent, 'Ổ cắm đang bật nhưng máy không nhận sạc (kiểm tra dây/củ sạc).');
                }
                return $result;
            }
            $this->setPowerVerified($plug, $want);
            $plug->close();
        } catch (Throwable $e) {
            $result['action'] = 'error';
            $result['message'] = $e->getMessage();
            $this->recordError($e->getMessage());
            $this->log("Pin {$percent}%: lỗi điều khiển ổ cắm — " . $e->getMessage());
            $this->checkLowBatteryNoPower($config, (int)$percent, $charging, $e->getMessage());
            return $result;
        }
        $result['action'] = $want ? 'on' : 'off';
        $result['message'] = $want
            ? "Pin {$percent}% ≤ {$config['on_percent']}%: đã bật sạc."
            : "Pin {$percent}% ≥ {$config['off_percent']}%: đã tắt sạc.";
        $this->recordAction($result['action'], $result['message']);
        $this->log($result['message']);
        if ($config['notify_telegram']) $this->notifyTelegram($result['message']);
        return $result;
    }


    /**
     * Gửi lệnh rồi đọc lại trạng thái thật của ổ cắm để xác nhận,
     * thử lại tối đa MAX_ATTEMPTS lần. Không tin trạng thái giả định —
     * bài học lịch Mi Home không chạy làm sập máy đêm 12/11/2026.
     */
    private function setPowerVerified(object $plug, bool $want): void
    {
        $lastError = '';
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $plug->setPower($want);
                $actual = $plug->powerState();
                if ($actual === $want) return;
                $lastError = 'Ổ cắm báo trạng thái ' . ($actual === null ? 'không đọc được' : ($actual ? 'bật' : 'tắt'))
                    . ' sau lệnh ' . ($want ? 'bật' : 'tắt') . " (lần {$attempt}).";
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
            }
            $this->log('Kiểm chứng ổ cắm chưa đạt: ' . $lastError);
        }
        throw new RuntimeException('Lệnh ' . ($want ? 'bật' : 'tắt') . ' ổ cắm không đạt sau '
            . self::MAX_ATTEMPTS . ' lần thử. ' . $lastError);
    }

    /** Pin thấp mà không sạc thật: cảnh báo Telegram, lặp tối đa mỗi 30 phút. */
    private function checkLowBatteryNoPower(array $config, int $percent, mixed $charging, ?string $plugError): void
    {
        if ($percent > $config['alert_percent']) return;
        if ($charging === true) return;
        $reason = $plugError !== null
            ? 'Không điều khiển được ổ cắm: ' . $plugError
            : 'Máy không đang sạc.';
        $this->alertNoPower($config, $percent, $reason);
    }

    private function alertNoPower(array $config, int $percent, string $reason): void
    {
        $state = $this->state();
        $last = (int)($state['last_alert_at'] ?? 0);
        if (time() - $last < self::ALERT_COOLDOWN_SECONDS) return;
        $state['last_alert_at'] = time();
        $this->writeState($state);
        $message = "⚠️ Pin còn {$percent}% mà không có điện vào. {$reason} Kiểm tra ổ cắm/dây sạc ngay để máy không sập nguồn.";
        $this->log('Cảnh báo pin thấp không điện: ' . $message);
        if ($config['notify_telegram']) $this->notifyTelegram($message);
    }

    /** Quyết định ngưỡng: true = cần bật, false = cần tắt, null = giữ nguyên. */
    public static function desiredPower(int $percent, int $onPercent, int $offPercent): ?bool
    {
        if ($percent <= $onPercent) return true;
        if ($percent >= $offPercent) return false;
        return null;
    }

    /** Đăng ký/gỡ cron vòng canh 5 phút theo công tắc tính năng. */
    public function syncCron(?array $config = null): void
    {
        $config ??= $this->config();
        $cron = $this->cron ?? new CronJobService();
        if (!$config['enabled']) {
            $cron->delete(self::CRON_JOB_ID);
            return;
        }
        $cron->save([
            'id' => self::CRON_JOB_ID,
            'name' => 'TMS Quản lý nguồn điện',
            'command' => 'php ' . $this->home . '/tms-os/scripts/tms-smart-charging.php',
            'schedule' => '*/5 * * * *',
            'enabled' => true,
            'notify_telegram' => false,
        ]);
    }

    private function battery(): array
    {
        if ($this->batteryProvider !== null) {
            return (array)call_user_func($this->batteryProvider);
        }
        $monitor = new MonitoringService(new SystemService());
        return $monitor->batteryStatus();
    }

    private function plug(array $config): object
    {
        if ($this->plugFactory !== null) {
            return call_user_func($this->plugFactory, $config['plug_ip'], $config['plug_token']);
        }
        return new MiioClient($config['plug_ip'], $config['plug_token']);
    }

    private function state(): array
    {
        $raw = @file_get_contents($this->stateFile);
        $data = is_string($raw) ? @json_decode($raw, true) : null;
        return is_array($data) ? $data : [];
    }

    private function writeState(array $state): void
    {
        $dir = dirname($this->stateFile);
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents($this->stateFile, json_encode($state, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private function touchCheck(): void
    {
        $state = $this->state();
        $state['last_check_at'] = time();
        $this->writeState($state);
    }

    private function recordAction(string $action, string $message): void
    {
        $state = $this->state();
        $state['last_action'] = $action;
        $state['last_action_at'] = time();
        $state['last_action_message'] = $message;
        $state['last_error'] = '';
        $this->writeState($state);
    }

    private function recordError(string $message): void
    {
        $state = $this->state();
        $state['last_error'] = $message;
        $state['last_error_at'] = time();
        $this->writeState($state);
    }

    private function notifyTelegram(string $message): void
    {
        try {
            $cron = $this->cron ?? new CronJobService();
            $cron->sendTelegramNotification('🔌 TMS OS — Quản lý nguồn điện' . "\n" . $message);
        } catch (Throwable) {
            // Lỗi Telegram không được chặn vòng canh sạc.
        }
    }

    private function log(string $message): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents(
            $this->logFile,
            '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
