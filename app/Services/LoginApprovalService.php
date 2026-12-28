<?php
declare(strict_types=1);

/**
 * Phê duyệt đăng nhập panel qua Telegram (V17.1.30).
 *
 * Thiết bị đã được phê duyệt giữ cookie token ngẫu nhiên dài hạn; máy chủ chỉ
 * lưu hash SHA-256 của token. Thiết bị lạ nhập đúng mật khẩu vẫn chưa được
 * tạo phiên: một yêu cầu phê duyệt hết hạn sau 5 phút được gửi tới đúng chat
 * Telegram đã cấu hình kèm nút Phê duyệt/Từ chối (mã một lần, chỉ lưu hash).
 * Từ chối, hết hạn hoặc Telegram lỗi gửi đều chặn đăng nhập (fail-closed).
 * Token thô, mật khẩu không bao giờ ghi vào trạng thái hay nhật ký.
 */
final class LoginApprovalService
{
    public const COOKIE_NAME = 'tms_trusted_device';
    public const REQUEST_TTL_SECONDS = 300;
    private const MAX_PENDING_PER_IP = 3;
    private const MAX_CREATIONS_PER_IP = 5;
    private const CREATION_WINDOW_SECONDS = 600;
    private const DEVICE_COOKIE_SECONDS = 31536000;

    private string $home;
    private string $stateFile;
    private string $logFile;

    public function __construct()
    {
        $this->home = getenv('HOME') ?: '/data/data/com.termux/files/home';
        $this->stateFile = $this->home . '/.tms-os/login-approval.json';
        $this->logFile = $this->home . '/.tms-os/logs/login-approval.log';
    }

    public function enabled(): bool
    {
        return !empty($this->readState()['enabled']);
    }

    /** Danh sách thiết bị tin cậy an toàn để hiển thị (không kèm hash token). */
    public function devices(): array
    {
        $devices = [];
        foreach ((array)($this->readState()['devices'] ?? []) as $device) {
            if (!is_array($device)) {
                continue;
            }
            $devices[] = [
                'id' => (string)($device['id'] ?? ''),
                'name' => (string)($device['name'] ?? 'Thiết bị'),
                'ip' => (string)($device['ip'] ?? ''),
                'created_at' => (int)($device['created_at'] ?? 0),
                'last_used_at' => (int)($device['last_used_at'] ?? 0),
            ];
        }
        usort($devices, fn($a, $b) => $b['last_used_at'] <=> $a['last_used_at']);
        return $devices;
    }

    /**
     * Bật tính năng và tin cậy luôn thiết bị hiện tại (trả token để đặt cookie)
     * để người dùng không tự khóa mình ngoài panel.
     */
    public function enable(string $ip, string $userAgent): string
    {
        return $this->mutate(function (array &$state) use ($ip, $userAgent): string {
            $state['enabled'] = true;
            $token = $this->addDevice($state, $ip, $userAgent);
            $this->log('enabled', '', $ip, $userAgent);
            return $token;
        });
    }

    public function disable(): void
    {
        $this->mutate(function (array &$state): void {
            $state['enabled'] = false;
            $state['pending'] = [];
            $this->log('disabled', '', '', '');
        });
    }

    /** Thu hồi một thiết bị theo id, hoặc tất cả khi $id rỗng. */
    public function revokeDevice(string $id): int
    {
        return $this->mutate(function (array &$state) use ($id): int {
            $before = count((array)($state['devices'] ?? []));
            $state['devices'] = $id === ''
                ? []
                : array_values(array_filter(
                    (array)($state['devices'] ?? []),
                    fn($device) => is_array($device) && (string)($device['id'] ?? '') !== $id
                ));
            $removed = $before - count($state['devices']);
            if ($removed > 0) {
                $this->log('device_revoked', '', '', $id === '' ? 'all' : $id);
            }
            return $removed;
        });
    }

    /** Cookie thiết bị có thuộc danh sách tin cậy không; đúng thì cập nhật lần dùng cuối. */
    public function isTrustedDevice(string $cookieToken, string $ip): bool
    {
        if ($cookieToken === '') {
            return false;
        }
        $hash = hash('sha256', $cookieToken);
        return $this->mutate(function (array &$state) use ($hash, $ip): bool {
            foreach ((array)($state['devices'] ?? []) as $index => $device) {
                if (is_array($device) && hash_equals((string)($device['token_hash'] ?? ''), $hash)) {
                    $state['devices'][$index]['last_used_at'] = time();
                    $state['devices'][$index]['ip'] = $ip;
                    return true;
                }
            }
            return false;
        });
    }

    /**
     * Tạo yêu cầu phê duyệt cho thiết bị lạ đã nhập đúng mật khẩu.
     * Trả null khi vượt giới hạn tần suất. Mã phê duyệt Telegram và token
     * trình duyệt chỉ trả về một lần cho nơi gọi, trạng thái chỉ giữ hash.
     *
     * @return array{id:string,browser_token:string,callback_code:string,expires_at:int}|null
     */
    public function createRequest(string $username, string $ip, string $userAgent): ?array
    {
        return $this->mutate(function (array &$state) use ($username, $ip, $userAgent): ?array {
            $now = time();
            $this->prune($state, $now);
            $pendingFromIp = 0;
            foreach ((array)$state['pending'] as $request) {
                if (is_array($request) && ($request['ip'] ?? '') === $ip && ($request['status'] ?? '') === 'pending') {
                    $pendingFromIp++;
                }
            }
            $recentCreations = 0;
            foreach ((array)($state['creations'] ?? []) as $creation) {
                if (is_array($creation) && ($creation['ip'] ?? '') === $ip
                    && (int)($creation['at'] ?? 0) > $now - self::CREATION_WINDOW_SECONDS) {
                    $recentCreations++;
                }
            }
            if ($pendingFromIp >= self::MAX_PENDING_PER_IP || $recentCreations >= self::MAX_CREATIONS_PER_IP) {
                $this->log('rate_limited', $username, $ip, $userAgent);
                return null;
            }

            $id = bin2hex(random_bytes(8));
            $browserToken = bin2hex(random_bytes(32));
            $callbackCode = bin2hex(random_bytes(16));
            $state['pending'][] = [
                'id' => $id,
                'browser_token_hash' => hash('sha256', $browserToken),
                'callback_code_hash' => hash('sha256', $callbackCode),
                'username' => $username,
                'ip' => $ip,
                'user_agent' => mb_substr($userAgent, 0, 300),
                'status' => 'pending',
                'created_at' => $now,
                'expires_at' => $now + self::REQUEST_TTL_SECONDS,
            ];
            $state['creations'][] = ['ip' => $ip, 'at' => $now];
            $this->log('request_created', $username, $ip, $userAgent);
            return [
                'id' => $id,
                'browser_token' => $browserToken,
                'callback_code' => $callbackCode,
                'expires_at' => $now + self::REQUEST_TTL_SECONDS,
            ];
        });
    }

    /** Hủy yêu cầu khi không gửi được Telegram: fail-closed, không để chờ vô ích. */
    public function cancelRequest(string $id): void
    {
        $this->mutate(function (array &$state) use ($id): void {
            $state['pending'] = array_values(array_filter(
                (array)($state['pending'] ?? []),
                fn($request) => !is_array($request) || (string)($request['id'] ?? '') !== $id
            ));
        });
    }

    /**
     * Phê duyệt/từ chối từ callback Telegram. Chỉ đúng mã một lần của yêu cầu
     * còn hạn mới đổi được trạng thái; trả 'approved'|'denied'|null.
     */
    public function resolveFromTelegram(string $id, string $callbackCode, bool $approve): ?string
    {
        return $this->mutate(function (array &$state) use ($id, $callbackCode, $approve): ?string {
            $now = time();
            foreach ((array)($state['pending'] ?? []) as $index => $request) {
                if (!is_array($request) || (string)($request['id'] ?? '') !== $id) {
                    continue;
                }
                if (($request['status'] ?? '') !== 'pending'
                    || (int)($request['expires_at'] ?? 0) < $now
                    || !hash_equals((string)($request['callback_code_hash'] ?? ''), hash('sha256', $callbackCode))) {
                    return null;
                }
                $status = $approve ? 'approved' : 'denied';
                $state['pending'][$index]['status'] = $status;
                $state['pending'][$index]['resolved_at'] = $now;
                $this->log($status, (string)($request['username'] ?? ''), (string)($request['ip'] ?? ''), (string)($request['user_agent'] ?? ''));
                return $status;
            }
            return null;
        });
    }

    /**
     * Trình duyệt chờ hỏi trạng thái bằng token của chính yêu cầu.
     * Khi đã phê duyệt: tiêu thụ yêu cầu một lần, tạo thiết bị tin cậy và trả
     * token cookie. Trả ['status' => pending|approved|denied|expired|invalid].
     */
    public function pollStatus(string $id, string $browserToken, string $ip): array
    {
        return $this->mutate(function (array &$state) use ($id, $browserToken, $ip): array {
            $now = time();
            foreach ((array)($state['pending'] ?? []) as $index => $request) {
                if (!is_array($request) || (string)($request['id'] ?? '') !== $id) {
                    continue;
                }
                if (!hash_equals((string)($request['browser_token_hash'] ?? ''), hash('sha256', $browserToken))) {
                    return ['status' => 'invalid'];
                }
                $status = (string)($request['status'] ?? 'pending');
                if ($status === 'pending' && (int)($request['expires_at'] ?? 0) < $now) {
                    $status = 'expired';
                    $this->log('expired', (string)($request['username'] ?? ''), (string)($request['ip'] ?? ''), (string)($request['user_agent'] ?? ''));
                }
                if ($status === 'pending') {
                    return ['status' => 'pending', 'expires_at' => (int)$request['expires_at']];
                }
                // Trạng thái cuối: tiêu thụ một lần rồi xóa yêu cầu.
                $username = (string)($request['username'] ?? '');
                $userAgent = (string)($request['user_agent'] ?? '');
                array_splice($state['pending'], $index, 1);
                if ($status !== 'approved') {
                    return ['status' => $status];
                }
                $deviceToken = $this->addDevice($state, $ip, $userAgent);
                return ['status' => 'approved', 'username' => $username, 'device_token' => $deviceToken];
            }
            return ['status' => 'invalid'];
        });
    }

    /** Đặt cookie thiết bị tin cậy (dài hạn, HttpOnly). */
    public static function setDeviceCookie(string $token): void
    {
        setcookie(self::COOKIE_NAME, $token, [
            'expires' => time() + self::DEVICE_COOKIE_SECONDS,
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function clientIp(): string
    {
        $candidates = [
            (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''),
            trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]),
            (string)($_SERVER['REMOTE_ADDR'] ?? ''),
        ];
        foreach ($candidates as $candidate) {
            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
        return 'không rõ';
    }

    /** Tên thiết bị đọc được từ User-Agent cho thông báo và danh sách tin cậy. */
    public static function deviceName(string $userAgent): string
    {
        $os = match (true) {
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Thiết bị lạ',
        };
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'trình duyệt lạ',
        };
        return $browser . ' trên ' . $os;
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    private function addDevice(array &$state, string $ip, string $userAgent): string
    {
        $token = bin2hex(random_bytes(32));
        $now = time();
        $state['devices'][] = [
            'id' => bin2hex(random_bytes(8)),
            'token_hash' => hash('sha256', $token),
            'name' => self::deviceName($userAgent),
            'user_agent' => mb_substr($userAgent, 0, 300),
            'ip' => $ip,
            'created_at' => $now,
            'last_used_at' => $now,
        ];
        return $token;
    }

    private function prune(array &$state, int $now): void
    {
        $state['pending'] = array_values(array_filter(
            (array)($state['pending'] ?? []),
            fn($request) => is_array($request)
                && (($request['status'] ?? '') !== 'pending' || (int)($request['expires_at'] ?? 0) >= $now)
                && (int)($request['expires_at'] ?? 0) >= $now - 3600
        ));
        $state['creations'] = array_values(array_filter(
            (array)($state['creations'] ?? []),
            fn($creation) => is_array($creation)
                && (int)($creation['at'] ?? 0) > $now - self::CREATION_WINDOW_SECONDS
        ));
        $state['devices'] = array_values(array_filter(
            (array)($state['devices'] ?? []),
            fn($device) => is_array($device) && (string)($device['token_hash'] ?? '') !== ''
        ));
    }

    private function readState(): array
    {
        $data = @json_decode((string)@file_get_contents($this->stateFile), true);
        return is_array($data) ? $data : [];
    }

    /** Đọc-sửa-ghi trạng thái dưới khóa độc quyền (web + poller Telegram cùng ghi). */
    private function mutate(callable $callback): mixed
    {
        $dir = dirname($this->stateFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $lock = @fopen($this->stateFile . '.lock', 'c');
        if ($lock !== false) {
            flock($lock, LOCK_EX);
        }
        try {
            $state = $this->readState();
            $state += ['enabled' => false, 'devices' => [], 'pending' => [], 'creations' => []];
            $result = $callback($state);
            $tmp = $this->stateFile . '.tmp-' . bin2hex(random_bytes(4));
            if (@file_put_contents($tmp, json_encode($state, JSON_UNESCAPED_UNICODE) . "\n", LOCK_EX) !== false) {
                @chmod($tmp, 0600);
                @rename($tmp, $this->stateFile);
            } else {
                @unlink($tmp);
            }
            return $result;
        } finally {
            if ($lock !== false) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    private function log(string $event, string $username, string $ip, string $detail): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $line = date('c') . ' ' . $event
            . ' user=' . preg_replace('/\s+/', '_', $username)
            . ' ip=' . $ip
            . ' device=' . self::deviceName($detail) . "\n";
        @file_put_contents($this->logFile, $line, FILE_APPEND | LOCK_EX);
        @chmod($this->logFile, 0600);
    }
}
