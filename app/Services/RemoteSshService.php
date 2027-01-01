<?php
declare(strict_types=1);

/**
 * RemoteSshService — SSH từ xa qua Cloudflare Tunnel (V17.1.37).
 *
 * Xperia chạy Android 7 không cài được Tailscale, nên đường cứu hộ từ xa
 * đi qua chính Cloudflare Tunnel TMS-OS đang chạy: một Public Hostname
 * kiểu SSH trỏ localhost:8022 + ứng dụng Cloudflare Access chỉ cho email
 * của chủ máy. Phía TMS-OS chỉ đảm bảo sshd chạy và tự bật cùng hệ thống;
 * việc tạo hostname/Access trên Cloudflare dashboard là thao tác tay của
 * Cường — công tắc chỉ bật được khi Cường tích xác nhận đã tạo Access,
 * tránh phơi SSH ra Internet không lớp xác thực.
 *
 * Không lưu mật khẩu SSH ở bất cứ đâu. Không kill PID mù: chỉ tắt tiến
 * trình đã xác minh cmdline là sshd.
 */
final class RemoteSshService
{
    public const SSH_PORT = 8022;

    private string $home;
    private string $configFile;
    private string $autostartFile;
    private string $logFile;
    private string $cloudflareConfigFile;

    public function __construct(?string $home = null)
    {
        $this->home = rtrim($home ?: (getenv('HOME') ?: '/data/data/com.termux/files/home'), '/');
        $this->configFile = $this->home . '/.tms-os/config/remote-ssh.json';
        $this->autostartFile = $this->home . '/.tms-os/scripts/start-filebrowser-ssh-remote.sh';
        $this->logFile = $this->home . '/logs/services/remote-ssh.log';
        $this->cloudflareConfigFile = $this->home . '/.tms-os/cloudflare-hosting/config.json';
    }

    public function config(): array
    {
        $cfg = $this->readJson($this->configFile);
        return [
            'enabled' => ($cfg['enabled'] ?? false) === true,
            'manage_sshd' => ($cfg['manage_sshd'] ?? false) === true,
            'hostname' => strtolower(trim((string)($cfg['hostname'] ?? ''))),
            'access_confirmed_at' => (int)($cfg['access_confirmed_at'] ?? 0),
            'updated_at' => (int)($cfg['updated_at'] ?? 0),
        ];
    }

    public function status(): array
    {
        $cfg = $this->config();
        $panelHostname = strtolower(trim((string)($this->readJson($this->cloudflareConfigFile)['panel_hostname'] ?? '')));
        $hostname = $cfg['hostname'] !== '' ? $cfg['hostname'] : $this->suggestedHostname($panelHostname);
        $username = $this->termuxUsername();
        return [
            'enabled' => $cfg['enabled'],
            'hostname' => $hostname,
            'hostname_saved' => $cfg['hostname'] !== '',
            'panel_hostname' => $panelHostname,
            'username' => $username,
            'port' => self::SSH_PORT,
            'sshd_installed' => $this->commandExists('sshd'),
            'sshd_running' => $this->sshdPids() !== [],
            'port_listening' => $this->portListening(),
            'tunnel_running' => $this->processRunning('cloudflared'),
            'autostart_installed' => is_file($this->autostartFile),
            'access_confirmed_at' => $cfg['access_confirmed_at'],
            'commands' => $this->commands($username, $hostname),
            'checked_at' => time(),
        ];
    }

    /** Gợi ý ssh.<domain gốc của panel>: taone.thc.io.vn → ssh.thc.io.vn. */
    public function suggestedHostname(string $panelHostname): string
    {
        $panelHostname = strtolower(trim($panelHostname));
        if (!$this->validHostname($panelHostname)) return '';
        $labels = explode('.', $panelHostname);
        // Domain gốc: hậu tố hai cấp kiểu io.vn/com.vn/co.uk tính 3 nhãn,
        // còn lại 2 nhãn. Bỏ nhãn tên máy phía trước domain gốc.
        $twoLevel = ['io.vn', 'com.vn', 'net.vn', 'org.vn', 'edu.vn', 'gov.vn', 'co.uk', 'com.au', 'co.jp'];
        $rootLabels = in_array(implode('.', array_slice($labels, -2)), $twoLevel, true) ? 3 : 2;
        return 'ssh.' . implode('.', array_slice($labels, -$rootLabels));
    }

    public function validHostname(string $hostname): bool
    {
        return (bool)preg_match('/^(?=.{4,253}$)[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+\.[a-z]{2,}$/', strtolower(trim($hostname)));
    }

    /** Lệnh SSH sẵn copy; cloudflared phía máy khách làm ProxyCommand qua Access. */
    public function commands(string $username, string $hostname): array
    {
        if ($username === '' || !$this->validHostname($hostname)) {
            return ['windows' => '', 'unix' => ''];
        }
        return [
            'windows' => 'ssh -o ProxyCommand="cloudflared access ssh --hostname %h" ' . $username . '@' . $hostname,
            'unix' => "ssh -o ProxyCommand='cloudflared access ssh --hostname %h' " . $username . '@' . $hostname,
        ];
    }

    public function enable(string $hostname, bool $accessConfirmed): array
    {
        $hostname = strtolower(trim($hostname));
        if (!$this->validHostname($hostname)) {
            throw new RuntimeException('Tên miền SSH chưa hợp lệ, ví dụ ssh.thc.io.vn.');
        }
        if (!$accessConfirmed) {
            throw new RuntimeException('Chưa bật được: hãy tạo ứng dụng Cloudflare Access cho tên miền này trước, rồi tích xác nhận. Bật SSH khi chưa có Access là phơi cổng SSH ra Internet.');
        }
        if (!$this->commandExists('sshd')) {
            throw new RuntimeException('Máy chưa cài OpenSSH (sshd). Hãy cài gói openssh trong Gói runtime rồi thử lại.');
        }
        $cfg = $this->config();
        $cfg['enabled'] = true;
        $cfg['manage_sshd'] = true;
        $cfg['hostname'] = $hostname;
        $cfg['access_confirmed_at'] = time();
        $cfg['updated_at'] = time();
        $this->writeJson($this->configFile, $cfg);
        $this->writeAutostartScript();
        $started = $this->ensureSshdRunning();
        $this->log('Bật SSH từ xa qua Cloudflare Tunnel: ' . $hostname . ' (Access đã xác nhận, sshd ' . ($started ? 'đang chạy' : 'chưa lên') . ').');
        return [
            'ok' => $started,
            'message' => $started
                ? 'Đã bật SSH từ xa: sshd đang chạy cổng ' . self::SSH_PORT . ' và sẽ tự bật cùng TMS-OS. Dùng lệnh SSH trong thẻ này từ máy đã cài cloudflared.'
                : 'Đã lưu cấu hình SSH từ xa và script tự khởi động, nhưng sshd chưa lên được — kiểm tra nhật ký remote-ssh.log và thử bật OpenSSH trong trang Dịch vụ.',
        ];
    }

    public function disable(bool $stopSshd): array
    {
        $cfg = $this->config();
        $cfg['enabled'] = false;
        $cfg['manage_sshd'] = true;
        $cfg['updated_at'] = time();
        $this->writeJson($this->configFile, $cfg);
        @unlink($this->autostartFile);
        $stopped = 0;
        if ($stopSshd) $stopped = $this->stopSshdVerified();
        $this->log('Tắt SSH từ xa qua Cloudflare Tunnel' . ($stopSshd ? ' và dừng sshd (' . $stopped . ' tiến trình đã xác minh).' : ', giữ sshd chạy cho mạng nội bộ.'));
        return [
            'ok' => true,
            'message' => $stopSshd
                ? 'Đã tắt SSH từ xa, gỡ tự khởi động và dừng sshd. Nhớ xóa Public Hostname SSH trên Cloudflare nếu không dùng nữa.'
                : 'Đã tắt SSH từ xa và gỡ tự khởi động; sshd vẫn chạy cho mạng nội bộ. Nhớ xóa Public Hostname SSH trên Cloudflare để đóng đường từ Internet.',
        ];
    }

    /** Script tự khởi động: start-tms.sh quét start-filebrowser-*.sh mỗi lần boot. */
    public function autostartScript(): string
    {
        return <<<'SH'
#!/data/data/com.termux/files/usr/bin/bash
# SSH từ xa qua Cloudflare Tunnel (V17.1.37) — tự bật sshd cùng TMS-OS.
# Idempotent: sshd đã chạy (xác minh đúng tên tiến trình) thì thoát ngay.
HOME="${HOME:-/data/data/com.termux/files/home}"
CFG="$HOME/.tms-os/config/remote-ssh.json"
grep -q '"enabled": true' "$CFG" 2>/dev/null || exit 0
if pgrep -x sshd >/dev/null 2>&1; then
  exit 0
fi
mkdir -p "$HOME/logs/services"
sshd >>"$HOME/logs/services/sshd.log" 2>&1 || true
SH;
    }

    private function writeAutostartScript(): void
    {
        @mkdir(dirname($this->autostartFile), 0700, true);
        file_put_contents($this->autostartFile, $this->autostartScript() . "\n");
        @chmod($this->autostartFile, 0700);
    }

    private function ensureSshdRunning(): bool
    {
        if ($this->sshdPids() !== []) return true;
        $core = $this->home . '/tms-os/scripts/tms-service-core.sh';
        if (!is_file($core)) $core = dirname(__DIR__, 2) . '/scripts/tms-service-core.sh';
        if (is_file($core)) {
            @exec('bash ' . escapeshellarg($core) . ' ssh start >/dev/null 2>&1');
        } else {
            @exec('sshd >/dev/null 2>&1');
        }
        for ($i = 0; $i < 20; $i++) {
            if ($this->sshdPids() !== []) return true;
            usleep(200000);
        }
        return $this->sshdPids() !== [];
    }

    /** Chỉ tắt tiến trình xác minh cmdline là sshd, không kill theo PID mù. */
    private function stopSshdVerified(): int
    {
        $stopped = 0;
        foreach ($this->sshdPids() as $pid) {
            if ($pid > 1 && function_exists('posix_kill') && @posix_kill($pid, SIGTERM)) $stopped++;
        }
        return $stopped;
    }

    /** @return int[] PID tiến trình sshd thật, quét /proc xác minh cmdline. */
    public function sshdPids(): array
    {
        $pids = [];
        foreach (glob('/proc/[0-9]*/cmdline') ?: [] as $file) {
            $raw = @file_get_contents($file);
            if (!is_string($raw) || $raw === '') continue;
            $argv0 = explode("\0", $raw)[0];
            if (basename($argv0) === 'sshd' || str_starts_with($argv0, 'sshd:')) {
                $pids[] = (int)basename(dirname($file));
            }
        }
        sort($pids);
        return $pids;
    }

    private function processRunning(string $name): bool
    {
        foreach (glob('/proc/[0-9]*/cmdline') ?: [] as $file) {
            $raw = @file_get_contents($file);
            if (!is_string($raw) || $raw === '') continue;
            if (basename(explode("\0", $raw)[0]) === $name) return true;
        }
        return false;
    }

    private function portListening(): bool
    {
        $socket = @fsockopen('127.0.0.1', self::SSH_PORT, $errno, $error, 1);
        if (is_resource($socket)) {
            fclose($socket);
            return true;
        }
        return false;
    }

    public function termuxUsername(): string
    {
        $user = trim((string)(getenv('USER') ?: ''));
        if ($user === '' && function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $info = @posix_getpwuid(posix_geteuid());
            $user = trim((string)($info['name'] ?? ''));
        }
        if ($user === '') $user = trim((string)@shell_exec('whoami 2>/dev/null'));
        return preg_match('/^[a-z_][a-z0-9_-]*$/i', $user) ? $user : '';
    }

    private function commandExists(string $command): bool
    {
        @exec('command -v ' . escapeshellarg($command) . ' >/dev/null 2>&1', $output, $code);
        return $code === 0;
    }

    private function log(string $message): void
    {
        @mkdir(dirname($this->logFile), 0700, true);
        @file_put_contents($this->logFile, '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n", FILE_APPEND);
    }

    private function readJson(string $path): array
    {
        if (!is_file($path)) return [];
        $data = json_decode((string)@file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    private function writeJson(string $path, array $data): void
    {
        @mkdir(dirname($path), 0700, true);
        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
        @chmod($tmp, 0600);
        rename($tmp, $path);
    }
}
