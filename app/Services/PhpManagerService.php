<?php
declare(strict_types=1);

/**
 * PhpManagerService — quản lý PHP hệ thống + các bản PHP đặt riêng (V17.1.33).
 *
 * Nghiên cứu nguồn gói trên Termux (01/01/2027):
 * - Kho chính thức Termux chỉ có MỘT gói `php` (kèm php-* extension cùng ABI),
 *   không có php8.3/php8.4 cài song song kiểu Debian/aaPanel.
 * - TUR (kho cộng đồng) chỉ có php7 (7.4.33) và php7.2 (7.2.34), cả hai đều
 *   khai CONFLICTS=php và cài cùng $PREFIX/bin/php nên KHÔNG cài song song
 *   được với PHP hệ thống bằng apt; bản thân chúng cũng đã hết hỗ trợ bảo mật.
 * Vì vậy đa phiên bản thật chỉ khả thi khi có một bản PHP biên dịch/đóng gói
 * riêng đặt trong ~/.tms-os/php-versions/<id>/ (bin/php-fpm hoặc bin/php-cgi).
 * Service này nhận diện các bản đó, cấp cổng fastcgi riêng (9010+) và cho
 * từng website chọn; panel luôn ở PHP hệ thống cổng 9000, không bị kéo theo.
 * Không có bản riêng nào thì giao diện nói rõ giới hạn, không bịa nút cài giả.
 *
 * Tự động cập nhật chỉ áp dụng bản vá trong cùng nhánh major.minor
 * (8.5.1 -> 8.5.14). Nhảy nhánh (8.5 -> 8.6/9.0) luôn cần Cường xác nhận tay
 * vì extension php-* đổi ABI và website có thể vỡ.
 */
final class PhpManagerService
{
    public const SYSTEM_ID = 'system';
    public const SYSTEM_PORT = 9000;
    public const EXTRA_PORT_BASE = 9010;
    private const CRON_JOB_ID = 'tms-php-auto-update';

    private string $home;
    private string $prefix;
    private string $stateDir;
    private string $configFile;
    private string $stateFile;
    private string $lockFile;
    private string $logFile;
    private string $versionsDir;
    /** @var callable(array<int,string>,int):array{out:string,code:int} */
    private $runner;
    /** @var callable():bool */
    private $healthChecker;

    public function __construct(?callable $runner = null, ?callable $healthChecker = null)
    {
        $this->home = getenv('HOME') ?: '/data/data/com.termux/files/home';
        $this->prefix = getenv('PREFIX') ?: '/data/data/com.termux/files/usr';
        $this->stateDir = $this->home . '/.tms-os';
        $this->configFile = $this->stateDir . '/config/php-manager.json';
        $this->stateFile = $this->stateDir . '/config/php-manager-state.json';
        $this->lockFile = $this->stateDir . '/config/php-manager.lock';
        $this->logFile = $this->home . '/logs/services/php-manager.log';
        $this->versionsDir = $this->stateDir . '/php-versions';
        $this->runner = $runner ?? static fn(array $cmd, int $timeout): array => CommandRunner::proc($cmd, $timeout);
        $this->healthChecker = $healthChecker ?? fn(): bool => $this->defaultHealthCheck();
        @mkdir(dirname($this->configFile), 0700, true);
        @mkdir(dirname($this->logFile), 0700, true);
    }

    // ===== Trạng thái / cấu hình =====

    public function config(): array
    {
        $data = @json_decode((string)@file_get_contents($this->configFile), true);
        $data = is_array($data) ? $data : [];
        return ['auto_update' => (bool)($data['auto_update'] ?? false)];
    }

    public function state(): array
    {
        $data = @json_decode((string)@file_get_contents($this->stateFile), true);
        return is_array($data) ? $data : [];
    }

    public function status(): array
    {
        $state = $this->state();
        $current = $this->currentVersion();
        $candidate = (string)($state['candidate'] ?? '');
        return [
            'current_version' => $current,
            'candidate_version' => $candidate,
            'update_kind' => $candidate !== '' ? self::classifyUpdate($current, $candidate) : 'unknown',
            'auto_update' => $this->config()['auto_update'],
            'last_check_at' => (string)($state['last_check_at'] ?? ''),
            'last_result' => (string)($state['last_result'] ?? ''),
            'versions' => $this->versions(),
            'legacy' => $this->legacyCatalog(),
        ];
    }

    public function setAutoUpdate(bool $enabled, ?object $cron = null): array
    {
        $this->writeJson($this->configFile, ['auto_update' => $enabled, 'updated_at' => date('c')]);
        $cron ??= new CronJobService();
        if ($enabled) {
            $cron->save([
                'id' => self::CRON_JOB_ID,
                'name' => 'TMS PHP Auto Update',
                'command' => 'php ' . dirname(__DIR__, 2) . '/scripts/tms-php-auto-update.php',
                'schedule' => '15 4 * * *',
                'enabled' => true,
                'notify_telegram' => false,
            ]);
        } else {
            $cron->delete(self::CRON_JOB_ID);
        }
        $this->log($enabled ? 'Bật tự động cập nhật bản vá PHP (04:15 hằng ngày).' : 'Tắt tự động cập nhật PHP.');
        return ['ok' => true, 'message' => $enabled
            ? 'Đã bật tự động cập nhật bản vá PHP. Chỉ cập nhật trong cùng nhánh, ví dụ 8.5.x; nhảy nhánh vẫn cần bạn xác nhận.'
            : 'Đã tắt tự động cập nhật PHP.'];
    }

    // ===== Kiểm tra kho gói =====

    public function currentVersion(): string
    {
        // PHP_VERSION của tiến trình panel là bản hệ thống đang chạy thật.
        return PHP_VERSION;
    }

    /** Phân tích output `apt-cache policy php`. */
    public static function parseAptPolicy(string $output): array
    {
        $installed = '';
        $candidate = '';
        $versions = [];
        foreach (preg_split('/\R/', $output) ?: [] as $line) {
            if (preg_match('/^\s*Installed:\s*(\S+)/', $line, $m)) $installed = $m[1];
            if (preg_match('/^\s*Candidate:\s*(\S+)/', $line, $m)) $candidate = $m[1];
            if (preg_match('/^\s*\*?\s*(\d+\.\d+\.\d+(?:[-+~][^\s]*)?)\s+\d+\s*$/', $line, $m)) $versions[] = $m[1];
        }
        return [
            'installed' => $installed === '(none)' ? '' : $installed,
            'candidate' => $candidate === '(none)' ? '' : $candidate,
            'versions' => array_values(array_unique($versions)),
        ];
    }

    /** none | patch | branch | downgrade | unknown */
    public static function classifyUpdate(string $current, string $candidate): string
    {
        $cur = self::versionParts($current);
        $cand = self::versionParts($candidate);
        if ($cur === null || $cand === null) return 'unknown';
        $cmp = $cand <=> $cur;
        if ($cmp === 0) return 'none';
        if ($cmp < 0) return 'downgrade';
        return ($cand[0] === $cur[0] && $cand[1] === $cur[1]) ? 'patch' : 'branch';
    }

    /** @return array{0:int,1:int,2:int}|null bỏ hậu tố đóng gói -1, +dfsg... */
    public static function versionParts(string $version): ?array
    {
        if (!preg_match('/^(\d+)\.(\d+)\.(\d+)/', trim($version), $m)) return null;
        return [(int)$m[1], (int)$m[2], (int)$m[3]];
    }

    public function checkForUpdate(bool $refreshIndex = true): array
    {
        if ($refreshIndex) {
            $this->run(['apt-get', 'update'], 180);
        }
        $policy = $this->run(['apt-cache', 'policy', 'php'], 60);
        $parsed = self::parseAptPolicy($policy['out']);
        $current = $this->currentVersion();
        $candidate = $parsed['candidate'];
        $kind = $candidate !== '' ? self::classifyUpdate($current, $candidate) : 'unknown';
        $message = match ($kind) {
            'none' => 'PHP ' . $current . ' đã là bản mới nhất trong kho gói.',
            'patch' => 'Có bản vá PHP ' . $candidate . ' (đang chạy ' . $current . ').',
            'branch' => 'Kho gói đã sang nhánh PHP ' . $candidate . ' (đang chạy ' . $current . '). Nhảy nhánh cần bạn xác nhận tay, không tự động cập nhật.',
            'downgrade' => 'Kho gói đang thấp hơn bản đang chạy, không cập nhật.',
            default => 'Không đọc được phiên bản PHP từ kho gói. Kiểm tra mạng rồi thử lại.',
        };
        $state = $this->state();
        $state['candidate'] = $candidate;
        $state['installed_package'] = $parsed['installed'];
        $state['available_versions'] = $parsed['versions'];
        $state['last_check_at'] = date('c');
        $state['last_result'] = $message;
        $this->writeJson($this->stateFile, $state);
        $this->log('Kiểm tra cập nhật PHP: hiện tại ' . $current . ', ứng viên ' . ($candidate ?: '?') . ' (' . $kind . ').');
        return ['ok' => $kind !== 'unknown', 'current_version' => $current, 'candidate_version' => $candidate,
            'update_kind' => $kind, 'message' => $message];
    }

    // ===== Cập nhật =====

    /**
     * Cập nhật PHP hệ thống. $allowBranchJump chỉ true khi Cường bấm xác nhận
     * nhảy nhánh trong panel; vòng tự động luôn gọi với false.
     */
    public function runUpdate(bool $allowBranchJump = false): array
    {
        $lock = @fopen($this->lockFile, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            return ['ok' => false, 'skipped' => true, 'message' => 'Đang có một vòng cập nhật PHP khác chạy, bỏ qua lần này.'];
        }
        try {
            return $this->runUpdateLocked($allowBranchJump);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function runUpdateLocked(bool $allowBranchJump): array
    {
        $check = $this->checkForUpdate(true);
        $kind = $check['update_kind'];
        if ($kind === 'none' || $kind === 'downgrade') {
            return ['ok' => true, 'message' => $check['message']];
        }
        if ($kind === 'unknown') {
            return ['ok' => false, 'message' => $check['message']];
        }
        if ($kind === 'branch' && !$allowBranchJump) {
            $this->log('Bỏ qua nhảy nhánh PHP ' . $check['candidate_version'] . ' vì chưa được xác nhận tay.');
            return ['ok' => false, 'needs_confirmation' => true, 'message' => $check['message']];
        }

        $packages = $this->installedPhpPackages();
        if ($packages === []) $packages = ['php'];
        $backupDir = $this->backupConfig($packages);
        $oldVersions = $this->installedPackageVersions($packages);
        $this->log('Bắt đầu cập nhật PHP ' . $check['current_version'] . ' -> ' . $check['candidate_version']
            . ' (' . $kind . '), gói: ' . implode(', ', $packages) . ', sao lưu cấu hình tại ' . $backupDir);

        $install = $this->run(array_merge(['apt-get', 'install', '-y', '--only-upgrade'], $packages), 900);
        if ($install['code'] !== 0) {
            $message = 'Cập nhật PHP thất bại ở bước cài gói. Panel vẫn chạy bản cũ. Chi tiết trong nhật ký PHP Manager.';
            $this->log($message . ' apt exit=' . $install['code'] . ' ' . $this->tail($install['out']));
            $this->recordResult($message);
            return ['ok' => false, 'message' => $message];
        }

        $this->restartPhpEngine();
        if (($this->healthChecker)()) {
            $message = 'Đã cập nhật PHP lên ' . $check['candidate_version'] . ' và kiểm tra sức khỏe panel/website đạt.';
            $this->log($message);
            $this->recordResult($message);
            return ['ok' => true, 'message' => $message];
        }

        // Sức khỏe không đạt: thử quay lại đúng phiên bản gói cũ nếu kho còn giữ.
        $this->log('Kiểm tra sức khỏe sau cập nhật PHP không đạt, thử quay lại bản cũ.');
        $rollback = $this->rollbackPackages($oldVersions);
        $this->restoreConfig($backupDir);
        $this->restartPhpEngine();
        $healthy = ($this->healthChecker)();
        $message = $rollback['ok']
            ? 'Bản PHP mới không khỏe nên đã quay lại phiên bản cũ' . ($healthy ? ' và panel đã ổn định.' : ', nhưng kiểm tra sức khỏe vẫn chưa đạt — cần kiểm tra tay trong Terminal.')
            : 'Bản PHP mới không khỏe và kho gói không còn bản cũ để quay lại (' . $rollback['message'] . '). Đã khôi phục cấu hình cũ; cần kiểm tra tay trong Terminal.';
        $this->log($message);
        $this->recordResult($message);
        return ['ok' => false, 'rolled_back' => $rollback['ok'], 'message' => $message];
    }

    /** Vòng tự động: chỉ chạy khi đã bật và chỉ bản vá. */
    public function runAutoUpdate(): array
    {
        if (!$this->config()['auto_update']) {
            return ['ok' => true, 'skipped' => true, 'message' => 'Tự động cập nhật PHP đang tắt.'];
        }
        return $this->runUpdate(false);
    }

    /** @return array<int,string> gói php/php-* đang cài (cùng ABI, phải lên cùng nhau) */
    public function installedPhpPackages(): array
    {
        $result = $this->run(['dpkg-query', '-W', '-f=${Package} ${Status}\n', 'php', 'php-*'], 60);
        $packages = [];
        foreach (preg_split('/\R/', $result['out']) ?: [] as $line) {
            if (preg_match('/^(\S+)\s+install ok installed$/', trim($line), $m)) $packages[] = $m[1];
        }
        sort($packages);
        return array_values(array_unique($packages));
    }

    /** @param array<int,string> $packages @return array<string,string> */
    private function installedPackageVersions(array $packages): array
    {
        $versions = [];
        foreach ($packages as $package) {
            $policy = self::parseAptPolicy($this->run(['apt-cache', 'policy', $package], 60)['out']);
            if ($policy['installed'] !== '') $versions[$package] = $policy['installed'];
        }
        return $versions;
    }

    /** @param array<string,string> $oldVersions */
    private function rollbackPackages(array $oldVersions): array
    {
        if ($oldVersions === []) return ['ok' => false, 'message' => 'không ghi được phiên bản cũ'];
        $args = ['apt-get', 'install', '-y', '--allow-downgrades'];
        foreach ($oldVersions as $package => $version) $args[] = $package . '=' . $version;
        $result = $this->run($args, 900);
        if ($result['code'] !== 0) {
            $this->log('Quay lại bản PHP cũ thất bại apt exit=' . $result['code'] . ' ' . $this->tail($result['out']));
            return ['ok' => false, 'message' => 'apt không cài lại được bản cũ'];
        }
        return ['ok' => true, 'message' => 'đã cài lại bản cũ'];
    }

    private function backupConfig(array $packages): string
    {
        $dir = $this->stateDir . '/backups/php-' . date('Ymd-His');
        @mkdir($dir, 0700, true);
        $files = [
            $this->prefix . '/etc/php.ini',
            $this->prefix . '/etc/php-fpm.conf',
            $this->stateDir . '/php-runtime.ini',
            $this->stateDir . '/php-fpm-runtime.conf',
            $this->stateDir . '/php-engine-policy',
        ];
        foreach ($files as $file) {
            if (is_file($file)) @copy($file, $dir . '/' . basename($file));
        }
        $this->writeJson($dir . '/packages.json', [
            'at' => date('c'),
            'php_version' => $this->currentVersion(),
            'packages' => $packages,
            'versions' => $this->installedPackageVersions($packages),
        ]);
        return $dir;
    }

    private function restoreConfig(string $backupDir): void
    {
        $map = [
            'php.ini' => $this->prefix . '/etc/php.ini',
            'php-fpm.conf' => $this->prefix . '/etc/php-fpm.conf',
            'php-runtime.ini' => $this->stateDir . '/php-runtime.ini',
            'php-fpm-runtime.conf' => $this->stateDir . '/php-fpm-runtime.conf',
            'php-engine-policy' => $this->stateDir . '/php-engine-policy',
        ];
        foreach ($map as $name => $target) {
            if (is_file($backupDir . '/' . $name)) @copy($backupDir . '/' . $name, $target);
        }
    }

    private function restartPhpEngine(): void
    {
        $script = dirname(__DIR__, 2) . '/scripts/tms-php-engine.sh';
        if (is_file($script)) $this->run(['bash', $script, 'restart'], 120);
        // Pool PHP riêng từng website cũng nạp lại binary mới nếu có.
        $pool = dirname(__DIR__, 2) . '/scripts/tms-php-pool.sh';
        if (is_file($pool)) $this->run(['bash', $pool, 'restart-all'], 120);
    }

    private function defaultHealthCheck(): bool
    {
        // Panel phải trả lời trên cổng 8888 và PHP engine cổng 9000 còn nghe.
        foreach ([8888, self::SYSTEM_PORT] as $port) {
            $socket = @fsockopen('127.0.0.1', $port, $errno, $error, 2.0);
            if (!is_resource($socket)) return false;
            fclose($socket);
        }
        $context = stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true]]);
        $body = @file_get_contents('http://127.0.0.1:8888/login', false, $context);
        return is_string($body) && $body !== '';
    }

    // ===== Đa phiên bản đặt riêng =====

    /**
     * Danh sách PHP dùng được cho website: bản hệ thống + bản đặt riêng trong
     * ~/.tms-os/php-versions/<id>/{bin,sbin}/php-fpm|php-cgi.
     * Cổng cấp ổn định theo thứ tự id để cấu hình nginx không nhảy cổng.
     */
    public function versions(): array
    {
        $versions = [[
            'id' => self::SYSTEM_ID,
            'label' => 'PHP hệ thống ' . $this->currentVersion(),
            'version' => $this->currentVersion(),
            'port' => self::SYSTEM_PORT,
            'system' => true,
            'running' => $this->portListening(self::SYSTEM_PORT),
            'binary' => $this->prefix . '/bin/php-fpm',
        ]];
        $ids = [];
        foreach (glob($this->versionsDir . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $id = basename($dir);
            if (!preg_match('/^[a-zA-Z0-9._-]{1,40}$/', $id) || $id === self::SYSTEM_ID) continue;
            $binary = $this->extraBinary($dir);
            if ($binary === '') continue;
            $ids[] = ['id' => $id, 'dir' => $dir, 'binary' => $binary];
        }
        usort($ids, static fn(array $a, array $b): int => strnatcasecmp($a['id'], $b['id']));
        foreach ($ids as $index => $item) {
            $port = self::EXTRA_PORT_BASE + $index;
            $version = $this->binaryVersion($item['binary']);
            $versions[] = [
                'id' => $item['id'],
                'label' => 'PHP ' . ($version !== '' ? $version : $item['id']) . ' (đặt riêng)',
                'version' => $version,
                'port' => $port,
                'system' => false,
                'running' => $this->portListening($port),
                'binary' => $item['binary'],
            ];
        }
        return $versions;
    }

    public function portForVersion(string $id): int
    {
        foreach ($this->versions() as $version) {
            if ($version['id'] === $id) return (int)$version['port'];
        }
        return self::SYSTEM_PORT;
    }

    public function versionExists(string $id): bool
    {
        foreach ($this->versions() as $version) if ($version['id'] === $id) return true;
        return false;
    }

    private function extraBinary(string $dir): string
    {
        foreach (['bin/php-fpm', 'sbin/php-fpm', 'bin/php-cgi'] as $relative) {
            $path = $dir . '/' . $relative;
            if (is_file($path) && is_executable($path)) return $path;
        }
        return '';
    }

    private function binaryVersion(string $binary): string
    {
        $dir = dirname(dirname($binary));
        $libPath = $dir . '/usr/lib:' . $dir . '/usr/lib/openssl-1.1:' . $this->prefix . '/lib';
        $result = $this->run(['bash', '-c', 'LD_LIBRARY_PATH=' . escapeshellarg($libPath) . ' ' . escapeshellarg($binary) . ' -v'], 15);
        return preg_match('/PHP\s+(\d+\.\d+\.\d+)/', $result['out'], $m) ? $m[1] : '';
    }

    private function portListening(int $port): bool
    {
        $socket = @fsockopen('127.0.0.1', $port, $errno, $error, 0.2);
        if (is_resource($socket)) { fclose($socket); return true; }
        return false;
    }

    // ===== PHP legacy đặt riêng (7.4 từ TUR) =====

    /**
     * Danh mục bản cũ cho website legacy, kèm bằng chứng nguồn gói:
     * - 7.4: TUR có php7 7.4.33 + php7-fpm, trích xuất .deb vào thư mục riêng.
     * - 8.0-8.4: kho chính thức Termux chỉ có một gói php (bản mới nhất) và
     *   TUR không có gói php8.x nào (kiểm chứng cây gói TUR 01/01/2027),
     *   nên không có nguồn cài song song an toàn; không bịa nút cài.
     */
    public function legacyCatalog(): array
    {
        $installed = [];
        foreach ($this->versions() as $v) $installed[$v['id']] = $v;
        $catalog = [[
            'id' => 'php74', 'label' => 'PHP 7.4', 'available' => true,
            'installed' => isset($installed['php74']),
            'note' => 'Gói php7/php7-fpm của kho cộng đồng TUR, trích xuất vào thư mục riêng, không xung đột PHP hệ thống. PHP 7.4 đã hết hỗ trợ bảo mật từ 28/11/2022, chỉ dùng cho website cũ.',
        ]];
        foreach (['8.0', '8.1', '8.2', '8.3', '8.4'] as $branch) {
            $catalog[] = [
                'id' => 'php' . str_replace('.', '', $branch), 'label' => 'PHP ' . $branch,
                'available' => false, 'installed' => false,
                'note' => 'Không có gói cài song song trên Termux/TUR. Chỉ dùng được nếu đặt bản biên dịch riêng vào ~/.tms-os/php-versions/.',
            ];
        }
        return $catalog;
    }

    /** Cài PHP 7.4 đặt riêng bằng cách trích xuất .deb, không cài vào hệ thống. */
    public function installLegacyPhp74(): array
    {
        $dest = $this->versionsDir . '/php74';
        if ($this->versionExists('php74')) {
            return ['ok' => true, 'message' => 'PHP 7.4 đặt riêng đã có sẵn.'];
        }
        $lock = @fopen($this->lockFile, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            return ['ok' => false, 'skipped' => true, 'message' => 'Đang có thao tác PHP khác chạy, thử lại sau.'];
        }
        try {
            // TUR là kho cộng đồng; tur-repo nằm trong kho chính thức Termux.
            $policy = self::parseAptPolicy($this->run(['apt-cache', 'policy', 'php7'], 60)['out']);
            if ($policy['candidate'] === '') {
                $this->run(['apt-get', 'install', '-y', 'tur-repo'], 300);
                $this->run(['apt-get', 'update'], 300);
                $policy = self::parseAptPolicy($this->run(['apt-cache', 'policy', 'php7'], 60)['out']);
                if ($policy['candidate'] === '') {
                    return ['ok' => false, 'message' => 'Không thấy gói php7 trong kho gói. Kiểm tra mạng/mirror Termux rồi thử lại.'];
                }
            }
            $tmp = $this->stateDir . '/tmp/php74-' . bin2hex(random_bytes(4));
            @mkdir($tmp, 0700, true);
            // Tải .deb (không cài): php7 + php7-fpm + thư viện phụ thuộc chính.
            // Thư viện còn thiếu sẽ lộ ở bước kiểm chứng binary bên dưới.
            $packages = ['php7', 'php7-fpm', 'openssl-1.1', 'libandroid-glob', 'libandroid-support',
                'libbz2', 'libc++', 'libcrypt', 'libcurl', 'libffi', 'libgd', 'libgmp', 'libiconv',
                'libicu', 'liblzma', 'libsqlite', 'libxml2', 'libxslt', 'libzip', 'oniguruma',
                'pcre2', 'readline', 'tidy', 'zlib', 'freetype'];
            $downloaded = 0;
            foreach ($packages as $package) {
                $result = $this->run(['bash', '-c', 'cd ' . escapeshellarg($tmp) . ' && apt-get download ' . escapeshellarg($package)], 300);
                if ($result['code'] === 0) $downloaded++;
            }
            $debs = glob($tmp . '/*.deb') ?: [];
            $hasPhp = false; $hasFpm = false;
            foreach ($debs as $deb) {
                if (preg_match('/^php7_/', basename($deb))) $hasPhp = true;
                if (preg_match('/^php7-fpm_/', basename($deb))) $hasFpm = true;
            }
            if (!$hasPhp || !$hasFpm) {
                $this->removeTree($tmp);
                return ['ok' => false, 'message' => 'Tải gói PHP 7.4 từ TUR không đủ (thiếu php7 hoặc php7-fpm). Chưa thay đổi gì trên máy.'];
            }
            @mkdir($dest, 0700, true);
            foreach ($debs as $deb) {
                $this->run(['dpkg-deb', '-x', $deb, $dest], 120);
            }
            $this->removeTree($tmp);
            // Bố cục chuẩn của TMS-OS: bin/php-fpm trỏ vào binary đã trích xuất.
            $realBinary = '';
            foreach (['usr/bin/php-fpm', 'usr/sbin/php-fpm'] as $relative) {
                if (is_file($dest . '/' . $relative)) { $realBinary = $dest . '/' . $relative; break; }
            }
            if ($realBinary === '') {
                $this->removeTree($dest);
                return ['ok' => false, 'message' => 'Gói PHP 7.4 trích xuất xong nhưng không thấy php-fpm. Đã dọn thư mục riêng, PHP hệ thống không bị ảnh hưởng.'];
            }
            @mkdir($dest . '/bin', 0700, true);
            @symlink('../' . substr($realBinary, strlen($dest) + 1), $dest . '/bin/php-fpm');
            // Kiểm chứng thật: binary phải chạy được với thư viện riêng.
            $version = $this->binaryVersion($dest . '/bin/php-fpm');
            if (!str_starts_with($version, '7.4.')) {
                $this->removeTree($dest);
                return ['ok' => false, 'message' => 'PHP 7.4 trích xuất xong nhưng binary không chạy được trên máy này (thiếu thư viện tương thích). Đã dọn sạch, PHP hệ thống không bị ảnh hưởng.'];
            }
            $this->log('Đã cài PHP ' . $version . ' đặt riêng từ TUR (' . $downloaded . ' gói .deb trích xuất).');
            return ['ok' => true, 'message' => 'Đã cài PHP ' . $version . ' đặt riêng. Vào trang Website, mục Chi tiết và cài đặt của website cũ để chọn PHP 7.4.'];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** Gỡ bản PHP đặt riêng khi không website nào còn dùng. */
    public function removeLegacy(string $id): array
    {
        if ($id === self::SYSTEM_ID || !preg_match('/^[a-zA-Z0-9._-]{1,40}$/', $id)) {
            return ['ok' => false, 'message' => 'Không gỡ được PHP hệ thống.'];
        }
        foreach (glob($this->stateDir . '/sites/*.json') ?: [] as $file) {
            $meta = @json_decode((string)@file_get_contents($file), true);
            if (is_array($meta) && (string)($meta['php_version'] ?? '') === $id) {
                return ['ok' => false, 'message' => 'Website ' . basename($file, '.json') . ' vẫn đang dùng phiên bản PHP này. Chuyển website về PHP hệ thống trước khi gỡ.'];
            }
        }
        $pool = dirname(__DIR__, 2) . '/scripts/tms-php-pool.sh';
        if (is_file($pool)) $this->run(['bash', $pool, 'stop', $id], 60);
        $this->removeTree($this->versionsDir . '/' . $id);
        $this->log('Đã gỡ PHP đặt riêng ' . $id . '.');
        return ['ok' => true, 'message' => 'Đã gỡ PHP đặt riêng ' . $id . '.'];
    }

    private function removeTree(string $dir): void
    {
        if (!is_dir($dir)) return;
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }

    // ===== Tiện ích =====

    private function run(array $command, int $timeout): array
    {
        $result = ($this->runner)($command, $timeout);
        return ['out' => (string)($result['out'] ?? ''), 'code' => (int)($result['code'] ?? -1)];
    }

    private function recordResult(string $message): void
    {
        $state = $this->state();
        $state['last_result'] = $message;
        $state['last_update_at'] = date('c');
        $this->writeJson($this->stateFile, $state);
    }

    private function tail(string $text, int $chars = 600): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        return strlen($text) > $chars ? substr($text, -$chars) : $text;
    }

    private function log(string $line): void
    {
        @file_put_contents($this->logFile, '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        @chmod($this->logFile, 0600);
    }

    private function writeJson(string $path, array $data): void
    {
        @mkdir(dirname($path), 0700, true);
        $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json) || file_put_contents($tmp, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Không thể lưu trạng thái Quản lý PHP.');
        }
        @chmod($tmp, 0600);
        if (!@rename($tmp, $path)) { @unlink($tmp); throw new RuntimeException('Không thể hoàn tất ghi trạng thái Quản lý PHP.'); }
        @chmod($path, 0600);
    }
}
