<?php
declare(strict_types=1);

/**
 * UpdateService — V14.1.3: Update Center hoàn chỉnh.
 * Chức năng: kiểm tra bản mới trên GitHub, tải về và staging an toàn,
 * áp dụng cập nhật 1 chạm (backup → staging → swap → health check → rollback nếu lỗi),
 * hỗ trợ API token cho lệnh tự cập nhật không cần đăng nhập UI.
 */
final class UpdateService
{
    private string $home;
    private string $dir;
    private string $target;
    private string $stateFile;
    private string $tokenFile;
    private string $channelFile;
    private string $queueFile;
    private string $workerLock;
    private string $workerScript;
    private string $workerLog;
    private string $updatePasswordFile;
    private string $telegramChallengeFile;
    private string $telegramChallengeLock;
    private ?Closure $releaseLookup;
    private ?Closure $githubEnqueuer;
    private ?Closure $httpClient;
    private const JOB_TIMEOUT_SECONDS = 900;
    private const UPDATE_PASSWORD_MIN_LENGTH = 8;
    private const TELEGRAM_CHALLENGE_TTL_SECONDS = 300;
    private const TELEGRAM_CHALLENGE_MAX_ATTEMPTS = 3;
    private const TELEGRAM_CHALLENGE_LOCK_STALE_SECONDS = 600;

    public function __construct(?callable $releaseLookup = null, ?callable $githubEnqueuer = null, ?callable $httpClient = null)
    {
        $this->home = getenv('HOME') ?: '/data/data/com.termux/files/home';
        $this->dir = $this->home . '/.tms-os/updates';
        $this->target = $this->home . '/tms-os';
        $this->stateFile = $this->dir . '/apply-state.json';
        $this->tokenFile = $this->home . '/.tms-os/update-token';
        $this->channelFile = $this->home . '/.tms-os/update-channel.json';
        $this->queueFile = $this->dir . '/github-apply.job.json';
        $this->workerLock = $this->dir . '/github-apply.worker.lock';
        $this->workerScript = $this->target . '/scripts/tms-update-worker.php';
        $this->workerLog = $this->home . '/logs/services/update-worker.log';
        $this->updatePasswordFile = $this->home . '/.tms-os/update-password.json';
        $this->telegramChallengeFile = $this->home . '/.tms-os/telegram-update-challenge.json';
        $this->telegramChallengeLock = $this->home . '/.tms-os/telegram-update-challenge.lock';
        $this->releaseLookup = $releaseLookup !== null ? Closure::fromCallable($releaseLookup) : null;
        $this->githubEnqueuer = $githubEnqueuer !== null ? Closure::fromCallable($githubEnqueuer) : null;
        $this->httpClient = $httpClient !== null ? Closure::fromCallable($httpClient) : null;
        @mkdir($this->dir, 0700, true);
        @mkdir($this->home . '/.tms-os', 0700, true);
        @mkdir($this->home . '/logs/services', 0700, true);
    }

    /** Kiểm tra version hiện tại so với release mới nhất của kênh đã chọn. */
    public function check(): array
    {
        $current = $this->currentVersion();
        $channel = $this->updateChannel();
        try {
            $release = $this->releaseLookup !== null ? ($this->releaseLookup)() : $this->latestReleaseForChannel($channel);
            if (!is_array($release)) {
                throw new RuntimeException('Dữ liệu release không hợp lệ.');
            }
        } catch (Throwable $e) {
            return ['current' => $current, 'channel' => $channel, 'available' => null, 'error' => 'Không thể kiểm tra bản mới: ' . $e->getMessage()];
        }
        $available = $this->normalizeVersion((string)($release['version'] ?? ''));
        return [
            'current' => $current,
            'channel' => $channel,
            'available' => $available !== '' && $this->isNewer($available, $current) ? $release : null,
            'error' => null,
        ];
    }

    public function updateChannel(): string
    {
        $state = $this->readJson($this->channelFile);
        return (($state['channel'] ?? '') === 'beta') ? 'beta' : 'stable';
    }

    public function setUpdateChannel(string $channel): array
    {
        $channel = strtolower(trim($channel));
        if (!in_array($channel, ['stable', 'beta'], true)) {
            throw new RuntimeException('Kênh cập nhật không hợp lệ.');
        }
        $this->writeJsonAtomically($this->channelFile, [
            'channel' => $channel,
            'updated_at' => date('c'),
        ]);
        return [
            'ok' => true,
            'channel' => $channel,
            'message' => $channel === 'beta'
                ? 'Đã bật kênh Beta/Test. TMS OS sẽ hiển thị cả bản thử nghiệm mới nhất.'
                : 'Đã chuyển về kênh Stable. Chỉ bản phát hành ổn định được đề xuất tự động.',
        ];
    }

    public function currentVersion(): string
    {
        $app = $this->target . '/config/app.php';
        if (!is_file($app)) {
            return 'unknown';
        }
        $config = [];
        try {
            $config = require $app;
        } catch (Throwable) {
            return 'unknown';
        }
        return str_replace('Platform ', '', (string)($config['build'] ?? 'unknown'));
    }

    /** Chỉ trả trạng thái tối thiểu, tuyệt đối không đưa hash vào UI hoặc API. */
    public function updatePasswordStatus(): array
    {
        return ['configured' => $this->updatePasswordHash() !== ''];
    }

    /** Đặt hoặc đổi mật khẩu riêng cho yêu cầu cập nhật từ Telegram. */
    public function setUpdatePassword(string $currentPassword, string $newPassword, string $confirmation): array
    {
        if ($newPassword !== $confirmation) {
            throw new RuntimeException('Xác nhận mật khẩu nâng cấp chưa khớp.');
        }
        if (strlen($newPassword) < self::UPDATE_PASSWORD_MIN_LENGTH) {
            throw new RuntimeException('Mật khẩu nâng cấp cần có ít nhất ' . self::UPDATE_PASSWORD_MIN_LENGTH . ' ký tự.');
        }

        $existingHash = $this->updatePasswordHash();
        if ($existingHash !== '' && ($currentPassword === '' || !password_verify($currentPassword, $existingHash))) {
            throw new RuntimeException('Mật khẩu nâng cấp hiện tại không đúng.');
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        if (!is_string($hash) || $hash === '') {
            throw new RuntimeException('Không thể bảo vệ mật khẩu nâng cấp trên thiết bị này.');
        }
        $this->writeJsonAtomically($this->updatePasswordFile, [
            'hash' => $hash,
            'updated_at' => date('c'),
        ]);
        $this->withTelegramChallengeLock(function (): void {
            $this->clearTelegramUpdateChallenge();
        });
        return ['configured' => true, 'message' => 'Đã lưu mật khẩu nâng cấp riêng cho Telegram.'];
    }

    /** Tắt xác thực cập nhật Telegram; luôn yêu cầu xác nhận mật khẩu hiện tại. */
    public function clearUpdatePassword(string $currentPassword): array
    {
        $existingHash = $this->updatePasswordHash();
        if ($existingHash === '') {
            throw new RuntimeException('Chưa thiết lập mật khẩu nâng cấp.');
        }
        if ($currentPassword === '' || !password_verify($currentPassword, $existingHash)) {
            throw new RuntimeException('Mật khẩu nâng cấp hiện tại không đúng.');
        }
        if (is_file($this->updatePasswordFile) && !@unlink($this->updatePasswordFile)) {
            throw new RuntimeException('Không thể tắt mật khẩu nâng cấp. Hãy thử lại.');
        }
        $this->withTelegramChallengeLock(function (): void {
            $this->clearTelegramUpdateChallenge();
        });
        return ['configured' => false, 'message' => 'Đã tắt mật khẩu nâng cấp Telegram.'];
    }

    /** Tạo đề nghị cập nhật ngắn hạn, chỉ gắn với đúng chat và người đã gọi lệnh. */
    public function createTelegramUpdateOffer(string $chatId, string $userId, string $version, string $nonce): array
    {
        if (!$this->validTelegramChallengeValues($chatId, $userId, $version, $nonce)) {
            throw new RuntimeException('Không thể tạo yêu cầu cập nhật Telegram.');
        }
        return $this->withTelegramChallengeLock(function () use ($chatId, $userId, $version, $nonce): array {
            $this->writeJsonAtomically($this->telegramChallengeFile, [
                'status' => 'offered',
                'chat_id' => $chatId,
                'user_id' => $userId,
                'version' => $version,
                'nonce' => $nonce,
                'expires_at' => time() + self::TELEGRAM_CHALLENGE_TTL_SECONDS,
                'attempts' => 0,
            ]);
            return ['ok' => true];
        });
    }

    /** Chuyển đề nghị hợp lệ thành phiên chờ mật khẩu; không cập nhật ở bước này. */
    public function beginTelegramUpdateChallenge(string $chatId, string $userId, string $nonce): array
    {
        return $this->withTelegramChallengeLock(function () use ($chatId, $userId, $nonce): array {
            $state = $this->liveTelegramChallenge();
            if (!$this->matchesTelegramChallenge($state, $chatId, $userId, $nonce, 'offered')) {
                return ['ok' => false, 'code' => 'expired'];
            }
            if (!$this->updatePasswordStatus()['configured']) {
                return ['ok' => false, 'code' => 'password_unconfigured'];
            }

            $check = $this->check();
            $available = $this->normalizeVersion((string)(is_array($check['available'] ?? null) ? ($check['available']['version'] ?? '') : ''));
            if ($available === '' || !hash_equals((string)$state['version'], $available)) {
                $this->clearTelegramUpdateChallenge();
                return ['ok' => false, 'code' => 'no_longer_available'];
            }

            $state['status'] = 'password_pending';
            $state['attempts'] = 0;
            $state['expires_at'] = time() + self::TELEGRAM_CHALLENGE_TTL_SECONDS;
            $this->writeJsonAtomically($this->telegramChallengeFile, $state);
            return ['ok' => true, 'code' => 'password_pending'];
        });
    }

    /** Bỏ qua đề nghị hiện tại; callback cũ không còn có thể kích hoạt cập nhật. */
    public function skipTelegramUpdateOffer(string $chatId, string $userId, string $nonce): array
    {
        return $this->withTelegramChallengeLock(function () use ($chatId, $userId, $nonce): array {
            $state = $this->liveTelegramChallenge();
            if (!$this->matchesTelegramChallenge($state, $chatId, $userId, $nonce, 'offered')) {
                return ['ok' => false, 'code' => 'expired'];
            }
            $this->clearTelegramUpdateChallenge();
            return ['ok' => true, 'code' => 'skipped'];
        });
    }

    /** Cho Telegram biết liệu tin nhắn thường có thể là mật khẩu của một phiên còn hiệu lực hay không. */
    public function hasPendingTelegramUpdateChallenge(string $chatId, string $userId): bool
    {
        $state = $this->liveTelegramChallenge();
        return $this->matchesTelegramChallenge($state, $chatId, $userId, null, 'password_pending');
    }

    /** Xác thực một lần rồi mới gọi đúng hàng đợi GitHub có backup/rollback hiện hữu. */
    public function authorizeTelegramUpdate(string $chatId, string $userId, string $password): array
    {
        $authorized = $this->withTelegramChallengeLock(function () use ($chatId, $userId, $password): array {
            $state = $this->liveTelegramChallenge();
            if (!$this->matchesTelegramChallenge($state, $chatId, $userId, null, 'password_pending')) {
                return ['ok' => false, 'code' => 'expired'];
            }
            $hash = $this->updatePasswordHash();
            if ($hash === '' || !password_verify($password, $hash)) {
                $attempts = (int)($state['attempts'] ?? 0) + 1;
                if ($attempts >= self::TELEGRAM_CHALLENGE_MAX_ATTEMPTS) {
                    $this->clearTelegramUpdateChallenge();
                    return ['ok' => false, 'code' => 'locked', 'remaining' => 0];
                }
                $state['attempts'] = $attempts;
                $this->writeJsonAtomically($this->telegramChallengeFile, $state);
                return ['ok' => false, 'code' => 'wrong_password', 'remaining' => self::TELEGRAM_CHALLENGE_MAX_ATTEMPTS - $attempts];
            }

            // Thu hồi phiên trước side effect để retry webhook không thể enqueue hai lần.
            $this->clearTelegramUpdateChallenge();
            return ['ok' => true, 'code' => 'authorized'];
        });
        if (empty($authorized['ok'])) {
            return $authorized;
        }

        try {
            $queued = $this->githubEnqueuer !== null ? ($this->githubEnqueuer)() : $this->enqueueGitHubApply();
        } catch (Throwable $e) {
            return ['ok' => false, 'code' => 'queue_error', 'message' => $this->safeUpdateMessage($e)];
        }
        if (!empty($queued['skipped'])) {
            return ['ok' => false, 'code' => 'no_longer_available', 'message' => (string)($queued['message'] ?? '')];
        }
        return ['ok' => !empty($queued['queued']), 'code' => !empty($queued['queued']) ? 'queued' : 'queue_error', 'message' => (string)($queued['message'] ?? '')];
    }

    /** Lấy thông tin release mới nhất từ GitHub API (release v14.0.4+ đều có TMS_OS_LATEST.zip). */
    public function latestRelease(): array
    {
        $apiUrl = 'https://api.github.com/repos/geogich961-lab/tms-os/releases/latest';
        $metadataUrl = 'https://github.com/geogich961-lab/tms-os/releases/latest/download/RELEASE.json';
        $data = null;
        $apiResult = $this->httpGetDetailed($apiUrl, 20, 'TMS-OS-Updater/1.4');
        $parsed = json_decode($apiResult['body'], true);
        if (is_array($parsed) && !empty($parsed['tag_name'])) {
            $data = $parsed;
        }
        if ($data === null) {
            // Một số mạng/PHP trên Android 7 không truy cập được api.github.com,
            // nhưng vẫn truy cập được asset redirect của GitHub Releases.
            $metadataResult = $this->httpGetDetailed($metadataUrl, 20, 'TMS-OS-Updater/1.4');
            $metadata = json_decode($metadataResult['body'], true);
            if (is_array($metadata) && !empty($metadata['version'])) {
                $version = ltrim((string)$metadata['version'], 'vV');
                $tag = (string)($metadata['tag'] ?? ('v' . $version));
                $data = [
                    'tag_name' => $tag,
                    'body' => (string)($metadata['notes'] ?? ''),
                    'published_at' => '',
                    'assets' => [[
                        'name' => 'TMS_OS_LATEST.zip',
                        'browser_download_url' => 'https://github.com/geogich961-lab/tms-os/releases/download/' . rawurlencode($tag) . '/TMS_OS_LATEST.zip',
                    ]],
                ];
            }
        }
        if ($data === null) {
            // V17.1.19: một số mạng chặn toàn bộ dải IP GitHub (đo thực tế
            // 26/12/2026: api/github/raw/codeload/objects/github.io đều
            // không kết nối được) trong khi CDN jsDelivr/statically vẫn vào
            // được. Kênh gương: nhánh update-mirror chứa RELEASE.json +
            // gói ZIP theo thư mục phiên bản, quy trình phát hành tự đẩy.
            $mirror = $this->latestReleaseFromCdnMirror();
            if ($mirror !== null) {
                return $mirror;
            }
        }
        if ($data === null) {
            $errors = [
                'api.github.com' => $apiResult['error'] !== '' ? $apiResult['error'] : 'phản hồi không hợp lệ',
                'github.com (metadata)' => isset($metadataResult) && $metadataResult['error'] !== '' ? $metadataResult['error'] : 'phản hồi không hợp lệ',
            ];
            $detail = '';
            foreach ($errors as $endpoint => $error) {
                $detail .= ($detail === '' ? '' : '; ') . $endpoint . ': ' . $error;
            }
            throw new RuntimeException('Không thể kết nối GitHub (' . $detail . ') — kiểm tra thiết bị đã có mạng và thử lại sau vài giây.');
        }
        $zipUrl = '';
        $zipApiUrl = '';
        $manifestApiUrl = '';
        $zipName = '';
        foreach ((array)($data['assets'] ?? []) as $asset) {
            $name = (string)($asset['name'] ?? '');
            if ($name === 'TMS_OS_LATEST.zip') {
                $zipUrl = (string)($asset['browser_download_url'] ?? '');
                $zipApiUrl = (string)($asset['url'] ?? '');
                $zipName = $name;
            } elseif ($name === 'RELEASE.json') {
                $manifestApiUrl = (string)($asset['url'] ?? '');
            }
        }
        if ($zipUrl === '') {
            throw new RuntimeException('Release mới nhất không có gói cài đặt.');
        }
        // Phiên bản dạng v14.1.3
        $tag = (string)$data['tag_name'];
        $version = ltrim($tag, 'vV');
        return [
            'version' => $version,
            'tag' => $tag,
            'zip_url' => $zipUrl,
            'zip_name' => $zipName,
            'zip_api_url' => $zipApiUrl,
            'manifest_api_url' => $manifestApiUrl,
            'notes' => (string)($data['body'] ?? ''),
            'published_at' => (string)($data['published_at'] ?? ''),
        ];
    }

    /**
     * V17.1.19: URL gói/thông tin bản phát hành trên CDN gương (nhánh
     * update-mirror). Thứ tự fastly -> cdn -> statically theo đo thực tế
     * trên thiết bị; checksum SHA-256 vẫn bắt buộc khớp như kênh GitHub.
     */
    private function cdnMirrorUrls(string $version, string $file): array
    {
        $version = ltrim(trim($version), 'vV');
        if (!preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/', $version)) {
            return [];
        }
        $path = 'v' . $version . '/' . $file;
        return [
            'https://fastly.jsdelivr.net/gh/geogich961-lab/tms-os@update-mirror/' . $path,
            'https://cdn.jsdelivr.net/gh/geogich961-lab/tms-os@update-mirror/' . $path,
            'https://cdn.statically.io/gh/geogich961-lab/tms-os/update-mirror/' . $path,
        ];
    }

    /**
     * V17.1.20: tìm bản mới nhất qua CDN khi GitHub không kết nối được.
     * Đo thực tế 27/12/2026: data.jsdelivr resolved?branch=update-mirror
     * trả về số phiên bản mới nhất (không phải commit như dự kiến ban đầu),
     * nên dùng số đó đọc RELEASE.json theo thẻ phiên bản, dự phòng thêm
     * RELEASE.json ở gốc nhánh gương; gói ZIP tải từ thư mục phiên bản
     * trên nhánh gương qua cdnMirrorUrls().
     */
    private function latestReleaseFromCdnMirror(): ?array
    {
        $metadataUrls = [
            'https://fastly.jsdelivr.net/gh/geogich961-lab/tms-os@update-mirror/RELEASE.json',
            'https://cdn.jsdelivr.net/gh/geogich961-lab/tms-os@update-mirror/RELEASE.json',
            'https://cdn.statically.io/gh/geogich961-lab/tms-os/update-mirror/RELEASE.json',
        ];
        $resolved = $this->httpGetDetailed(
            'https://data.jsdelivr.com/v1/packages/gh/geogich961-lab/tms-os/resolved?branch=update-mirror',
            20,
            'TMS-OS-Updater/1.5'
        );
        $info = json_decode($resolved['body'], true);
        $hint = is_array($info) ? ltrim((string)($info['version'] ?? ''), 'vV') : '';
        if (preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/', $hint)) {
            array_unshift(
                $metadataUrls,
                'https://fastly.jsdelivr.net/gh/geogich961-lab/tms-os@v' . $hint . '/RELEASE.json',
                'https://cdn.jsdelivr.net/gh/geogich961-lab/tms-os@v' . $hint . '/RELEASE.json'
            );
        }
        $metadata = json_decode($this->httpGetWithFallback($metadataUrls, 20, 'TMS-OS-Updater/1.5')['body'], true);
        if (!is_array($metadata) || empty($metadata['version'])) {
            return null;
        }
        $version = ltrim((string)$metadata['version'], 'vV');
        $zipUrls = $this->cdnMirrorUrls($version, 'TMS_OS_LATEST.zip');
        if ($zipUrls === []) {
            return null;
        }
        return [
            'version' => $version,
            'tag' => 'v' . $version,
            'zip_url' => $zipUrls[0],
            'zip_name' => 'TMS_OS_LATEST.zip',
            'zip_api_url' => $zipUrls[1] ?? '',
            'manifest_api_url' => '',
            'notes' => (string)($metadata['notes'] ?? ''),
            'published_at' => (string)($metadata['released_at'] ?? ''),
            'source' => 'cdn-mirror',
        ];
    }

    public function latestReleaseForChannel(?string $channel = null): array
    {
        $channel = $channel ?? $this->updateChannel();
        return $channel === 'beta' ? $this->latestBetaRelease() : $this->latestRelease();
    }

    public function releases(int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));
        $url = 'https://api.github.com/repos/geogich961-lab/tms-os/releases?per_page=' . $limit;
        $result = $this->httpGetDetailed($url, 20, 'TMS-OS-Updater/1.5');
        $data = json_decode($result['body'], true);
        if (!is_array($data)) {
            throw new RuntimeException('Không đọc được danh sách release từ GitHub' . ($result['error'] !== '' ? ': ' . $result['error'] : '.'));
        }

        $items = [];
        foreach ($data as $release) {
            if (!is_array($release) || !empty($release['draft'])) {
                continue;
            }
            try {
                $normalized = $this->normalizeGitHubRelease($release);
            } catch (Throwable) {
                continue;
            }
            // Chỉ hiện release có worker restart tự động tương thích với rollback qua Web Panel.
            if (version_compare($normalized['version'], '17.0.5', '<')) {
                continue;
            }
            $items[] = $normalized;
        }
        return $items;
    }

    public function releaseByTag(string $tag): array
    {
        $tag = trim($tag);
        if (!preg_match('/^v?[0-9]+\.[0-9]+\.[0-9]+(?:[-.][0-9A-Za-z.-]+)?$/', $tag)) {
            throw new RuntimeException('Tag release không hợp lệ.');
        }
        if (!str_starts_with($tag, 'v')) {
            $tag = 'v' . $tag;
        }
        $url = 'https://api.github.com/repos/geogich961-lab/tms-os/releases/tags/' . rawurlencode($tag);
        $result = $this->httpGetDetailed($url, 20, 'TMS-OS-Updater/1.5');
        $data = json_decode($result['body'], true);
        if (!is_array($data) || empty($data['tag_name'])) {
            throw new RuntimeException('Không tìm thấy release ' . $tag . ' trên GitHub.');
        }
        return $this->normalizeGitHubRelease($data);
    }

    private function latestBetaRelease(): array
    {
        foreach ($this->releases(30) as $release) {
            if (!empty($release['prerelease'])) {
                return $release;
            }
        }
        throw new RuntimeException('Hiện chưa có bản Beta/Test nào được phát hành.');
    }

    private function normalizeGitHubRelease(array $data): array
    {
        $zipUrl = '';
        $zipApiUrl = '';
        $manifestUrl = '';
        $manifestApiUrl = '';
        foreach ((array)($data['assets'] ?? []) as $asset) {
            $name = (string)($asset['name'] ?? '');
            if ($name === 'TMS_OS_LATEST.zip') {
                $zipUrl = (string)($asset['browser_download_url'] ?? '');
                $zipApiUrl = (string)($asset['url'] ?? '');
            } elseif ($name === 'RELEASE.json') {
                $manifestUrl = (string)($asset['browser_download_url'] ?? '');
                $manifestApiUrl = (string)($asset['url'] ?? '');
            }
        }
        if ($zipUrl === '' || $manifestUrl === '') {
            throw new RuntimeException('Release thiếu TMS_OS_LATEST.zip hoặc RELEASE.json.');
        }

        $tag = (string)($data['tag_name'] ?? '');
        if ($tag === '') {
            throw new RuntimeException('Release thiếu tag.');
        }
        $version = $this->normalizeVersion($tag);
        return [
            'version' => $version,
            'tag' => $tag,
            'zip_url' => $zipUrl,
            'zip_api_url' => $zipApiUrl,
            'manifest_api_url' => $manifestApiUrl,
            'zip_name' => 'TMS_OS_LATEST.zip',
            'notes' => (string)($data['body'] ?? ''),
            'published_at' => (string)($data['published_at'] ?? ''),
            'prerelease' => !empty($data['prerelease']),
            'channel' => !empty($data['prerelease']) ? 'beta' : 'stable',
        ];
    }

    /** Tải gói cập nhật từ GitHub vào thư mục staging, validate cấu trúc + checksum nếu có RELEASE.json. */
    public function stageFromGitHub(?string $zipUrl = null): array
    {
        $release = $this->latestReleaseForChannel();
        if ($zipUrl !== null) {
            $release['zip_url'] = $zipUrl;
        }
        return $this->stageResolvedRelease($release);
    }

    private function stageResolvedRelease(array $release): array
    {
        $zipUrl = (string)($release['zip_url'] ?? '');
        if ($zipUrl === '') {
            throw new RuntimeException('Release không có URL tải gói cập nhật.');
        }

        $tmp = $this->dir . '/.download-' . bin2hex(random_bytes(8));
        // V17.1.9: đường tải chính qua github.com từng 504 diện rộng (08/11/2026)
        // trong khi api.github.com vẫn thông — tự chuyển sang đường API asset
        // (api.github.com/repos/.../releases/assets/<id>) khi đường chính lỗi.
        $version = ltrim((string)($release['version'] ?? ''), 'vV');
        $download = $this->httpGetWithFallback(array_merge(
            [$zipUrl, (string)($release['zip_api_url'] ?? '')],
            $this->cdnMirrorUrls($version, 'TMS_OS_LATEST.zip')
        ), 90, 'TMS-OS-Updater/1.5');
        $content = $download['body'];
        $bytes = $content === '' ? false : @file_put_contents($tmp, $content);
        unset($content);
        if ($bytes === false || $bytes < 1000) {
            @unlink($tmp);
            $reason = $download['error'] !== '' ? ' (' . $download['error'] . ')' : '';
            throw new RuntimeException('Tải gói cập nhật thất bại' . $reason . ' — kiểm tra mạng và thử lại.');
        }
        $this->validateZip($tmp);

        $releaseJsonUrl = str_replace('TMS_OS_LATEST.zip', 'RELEASE.json', $zipUrl);
        $expectedHash = $this->fetchExpectedHash(array_merge(
            [$releaseJsonUrl, (string)($release['manifest_api_url'] ?? '')],
            $this->cdnMirrorUrls($version, 'RELEASE.json')
        ));
        $actualHash = hash_file('sha256', $tmp);
        if ($expectedHash === '' || !hash_equals(strtolower($expectedHash), strtolower($actualHash))) {
            @unlink($tmp);
            throw new RuntimeException($expectedHash === ''
                ? 'Release không có checksum SHA-256 hợp lệ; TMS OS từ chối cài để bảo vệ hệ thống.'
                : 'Checksum gói cập nhật không khớp — gói có thể bị hỏng.');
        }

        $name = 'tms-update-' . date('Ymd_His') . '-' . preg_replace('/[^0-9A-Za-z._-]+/', '-', (string)($release['version'] ?? 'release')) . '.zip';
        $dest = $this->dir . '/' . $name;
        if (!rename($tmp, $dest)) {
            @unlink($tmp);
            throw new RuntimeException('Không thể lưu gói cập nhật.');
        }
        @chmod($dest, 0600);
        return [
            'ok' => true,
            'name' => $name,
            'size' => $bytes,
            'sha256' => $actualHash,
            'version' => (string)($release['version'] ?? ''),
            'tag' => (string)($release['tag'] ?? ''),
            'message' => 'Đã tải bản ' . (string)($release['version'] ?? '') . ' từ GitHub. Sẵn sàng áp dụng.',
        ];
    }

    /** Stage file upload thủ công (giữ lại tính năng cũ). */
    public function stage(array $upload): array
    {
        $uploadError = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadErrorMessage($uploadError));
        }
        if (($upload['size'] ?? 0) > 100 * 1024 * 1024) {
            throw new RuntimeException('Gói cập nhật vượt quá 100 MB.');
        }
        $tmp = (string)$upload['tmp_name'];
        if ($tmp === '' || !is_file($tmp)) {
            throw new RuntimeException('Tệp tải lên không còn trong vùng tạm. Hãy chọn lại ZIP và thử một lần nữa.');
        }
        $this->validateZip($tmp);
        $name = 'tms-update-' . date('Ymd_His') . '.zip';
        $dest = $this->dir . '/' . $name;
        if (!move_uploaded_file($tmp, $dest)) {
            throw new RuntimeException('Không thể lưu gói cập nhật.');
        }
        return ['ok' => true, 'message' => 'Đã kiểm tra và lưu gói cập nhật.', 'name' => $name];
    }

    /** Diễn giải mã upload PHP theo cách an toàn, không hiển thị đường dẫn hoặc dữ liệu hệ thống. */
    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Tệp ZIP vượt giới hạn tải lên của PHP. Hãy dùng nút Cập nhật ngay hoặc chọn gói nhỏ hơn.',
            UPLOAD_ERR_PARTIAL => 'Tệp ZIP chưa được tải lên hoàn tất. Hãy kiểm tra kết nối rồi chọn lại tệp.',
            UPLOAD_ERR_NO_FILE => 'Chưa chọn tệp ZIP cập nhật.',
            UPLOAD_ERR_NO_TMP_DIR => 'Không có vùng tạm để nhận tệp. Hãy khởi động lại PHP Engine rồi thử lại.',
            UPLOAD_ERR_CANT_WRITE => 'Không thể ghi tệp ZIP vào vùng tạm. Hãy kiểm tra dung lượng lưu trữ rồi thử lại.',
            UPLOAD_ERR_EXTENSION => 'PHP đã chặn tệp ZIP do một tiện ích mở rộng. Hãy khởi động lại PHP Engine rồi thử lại.',
            default => 'Tải gói cập nhật thất bại (mã ' . $error . '). Hãy chọn lại ZIP hoặc dùng Cập nhật ngay.',
        };
    }

    public function delete(string|array $names): void
    {
        $names = is_array($names) ? $names : [$names];
        foreach ($names as $name) {
            $name = basename((string)$name);
            $file = $this->dir . '/' . $name;
            if (is_file($file) && str_ends_with($name, '.zip')) {
                @unlink($file);
            }
        }
    }

    public function staged(): array
    {
        $items = [];
        foreach (glob($this->dir . '/tms-update-*.zip') ?: [] as $file) {
            $items[] = [
                'name' => basename($file),
                'size' => filesize($file),
                'sha256' => hash_file('sha256', $file),
                'time' => filemtime($file),
            ];
        }
        usort($items, static fn($a, $b) => $b['time'] <=> $a['time']);
        return $items;
    }

    /** Áp dụng gói đã staging: backup → staging → swap → health check → rollback nếu lỗi. */
    public function apply(string $zipName): array
    {
        $zipName = basename($zipName);
        $zipFile = $this->dir . '/' . $zipName;
        if (!is_file($zipFile) || !str_ends_with($zipName, '.zip')) {
            throw new RuntimeException('Gói cập nhật không tồn tại.');
        }
        return $this->doApply($zipFile, null);
    }

    /** Tải bản mới nhất của kênh đang chọn rồi áp dụng. */
    public function applyFromGitHub(bool $deferRestart = false): array
    {
        $release = $this->latestReleaseForChannel();
        $current = $this->currentVersion();
        $available = $this->normalizeVersion((string)($release['version'] ?? ''));
        if ($available === '' || !$this->isNewer($available, $current)) {
            return ['ok'=>true,'skipped'=>true,'message'=>'Đã là phiên bản mới nhất của kênh '.$this->updateChannel().' ('.$current.').','version'=>$current];
        }
        return $this->applyResolvedRelease($release, $deferRestart);
    }

    public function applyReleaseTag(string $tag, bool $deferRestart = false): array
    {
        $release = $this->releaseByTag($tag);
        if ($this->normalizeVersion($this->currentVersion()) === $this->normalizeVersion((string)$release['version'])) {
            return ['ok'=>true,'skipped'=>true,'message'=>'Thiết bị đang chạy đúng release này.','version'=>$this->currentVersion()];
        }
        return $this->applyResolvedRelease($release, $deferRestart);
    }

    private function applyResolvedRelease(array $release, bool $deferRestart): array
    {
        $version = $this->normalizeVersion((string)($release['version'] ?? ''));
        if ($version === '') {
            throw new RuntimeException('Release không có version hợp lệ.');
        }
        $staged = $this->stageResolvedRelease($release);
        return $this->doApply($this->dir . '/' . $staged['name'], $version, $deferRestart);
    }

    /** Xếp hàng cập nhật lên bản mới nhất của kênh đang chọn. */
    public function enqueueGitHubApply(): array
    {
        $release = $this->latestReleaseForChannel();
        $current = $this->currentVersion();
        $available = $this->normalizeVersion((string)($release['version'] ?? ''));
        if ($available === '' || !$this->isNewer($available, $current)) {
            return ['ok'=>true,'skipped'=>true,'version'=>$current,'message'=>'Đã là phiên bản mới nhất của kênh '.$this->updateChannel().' ('.$current.').'];
        }
        return $this->enqueueResolvedRelease($release, 'channel');
    }

    /** Xếp hàng cài một release cụ thể; cho phép quay về bản cũ. */
    public function enqueueReleaseApply(string $tag): array
    {
        $release = $this->releaseByTag($tag);
        if ($this->normalizeVersion((string)$release['version']) === $this->normalizeVersion($this->currentVersion())) {
            return ['ok'=>true,'skipped'=>true,'version'=>$this->currentVersion(),'message'=>'Thiết bị đang chạy đúng release này.'];
        }
        return $this->enqueueResolvedRelease($release, 'release');
    }

    private function enqueueResolvedRelease(array $release, string $source): array
    {
        $state = $this->status()['state'] ?? [];
        if (!empty($state['applying']) || is_file($this->queueFile)) {
            throw new RuntimeException('Đang có một cập nhật trong hàng đợi. Vui lòng chờ hệ thống hoàn tất.');
        }

        $current = $this->currentVersion();
        $version = $this->normalizeVersion((string)($release['version'] ?? ''));
        $tag = (string)($release['tag'] ?? '');
        if ($version === '' || $tag === '') {
            throw new RuntimeException('Release đích không hợp lệ.');
        }

        $job = date('YmdHis').'-'.bin2hex(random_bytes(5));
        $payload = [
            'job'=>$job,
            'source'=>$source,
            'channel'=>(string)($release['channel'] ?? $this->updateChannel()),
            'tag'=>$tag,
            'from'=>$current,
            'to'=>$version,
            'direction'=>$this->isNewer($version, $current) ? 'upgrade' : 'rollback',
            'queued_at'=>date('c'),
        ];
        $this->writeJsonAtomically($this->queueFile, $payload);
        $this->writeJsonAtomically($this->stateFile, array_merge($payload, [
            'applying'=>true,
            'phase'=>'queued',
            'message'=>'Đã nhận yêu cầu chuyển sang '.$tag.'. Worker đang chuẩn bị gói an toàn.',
        ]));
        $this->launchUpdateWorker();
        return ['ok'=>true,'queued'=>true,'job'=>$job,'version'=>$version,'tag'=>$tag,'message'=>'Đã xếp hàng chuyển sang '.$tag.'. Panel sẽ tự xác minh sau khi dịch vụ khởi động lại.'];
    }

    /** Chỉ worker nội bộ được gọi phương thức này; không nhận input từ web. */
    public function runQueuedGitHubApply(): void
    {
        if (!@mkdir($this->workerLock, 0700)) {
            return;
        }
        try {
            $job = $this->readJson($this->queueFile);
            if ($job === []) {
                return;
            }
            $this->writeJsonAtomically($this->stateFile, array_merge($job, [
                'applying'=>true,
                'phase'=>'applying',
                'started_at'=>date('c'),
                'message'=>'Đang tải, kiểm tra checksum và áp dụng release ' . (string)($job['tag'] ?? '') . '.',
            ]));
            $tag = (string)($job['tag'] ?? '');
            $result = $tag !== '' ? $this->applyReleaseTag($tag, true) : $this->applyFromGitHub(true);
            $current = $this->currentVersion();
            $expected = $this->normalizeVersion((string)($job['to'] ?? ''));
            if (empty($result['skipped']) && $expected !== '' && $this->normalizeVersion($current) !== $expected) {
                throw new RuntimeException('Payload đã xử lý nhưng phiên bản source chưa đổi sang V' . $expected . '. Hệ thống đã giữ bản đang chạy để tránh báo thành công sai.');
            }
            $targetChannel = (string)($job['channel'] ?? '');
            if (in_array($targetChannel, ['stable', 'beta'], true)) {
                $this->setUpdateChannel($targetChannel);
            }
            $requiresRestart = empty($result['skipped']) && getenv('TMS_UPDATE_SKIP_RESTART') !== '1';
            if ($requiresRestart) {
                $this->writeJsonAtomically($this->stateFile, array_merge($job, [
                    'applying'=>true,
                    'ok'=>false,
                    'phase'=>'restarting',
                    'current'=>$current,
                    'message'=>'Đã áp dụng source. Đang khởi động lại và xác nhận panel local.',
                ]));
                if (!$this->scheduleRestart()) {
                    throw new RuntimeException('Không thể khởi chạy worker xác nhận sau cập nhật. Hệ thống giữ source mới; hãy chạy start-tms.sh một lần từ Termux.');
                }
                return;
            }
            $this->writeJsonAtomically($this->stateFile, array_merge($job, [
                'applying'=>false,
                'ok'=>true,
                'phase'=>!empty($result['skipped'])?'skipped':'completed',
                'finished_at'=>date('c'),
                'current'=>$current,
                'message'=>(string)($result['message'] ?? 'Đã áp dụng cập nhật.'),
            ]));
            @unlink($this->queueFile);
        } catch (Throwable $e) {
            $job = $this->readJson($this->queueFile);
            $message = mb_substr(preg_replace('/\s+/', ' ', trim($e->getMessage())), 0, 500);
            $this->writeJsonAtomically($this->stateFile, array_merge($job, [
                'applying'=>false,
                'ok'=>false,
                'phase'=>'failed',
                'finished_at'=>date('c'),
                'current'=>$this->currentVersion(),
                'message'=>$message,
            ]));
            @unlink($this->queueFile);
        } finally {
            @rmdir($this->workerLock);
        }
    }

    /** Khôi phục về bản trước (previous/quarantine backup gần nhất). */
    public function rollback(): array
    {
        $previous = $this->target . '.previous';
        $backupDir = $this->home . '/.tms-os/backups';
        $backups = [];
        foreach (glob($backupDir . '/*/tms-os') ?: [] as $b) {
            // Chỉ dùng bản sao lưu có đầy đủ các phần thiết yếu (bỏ qua backup rỗng/không đủ)
            if (is_dir($b) && is_dir($b . '/app') && is_dir($b . '/public') && is_dir($b . '/config')) {
                $backups[] = $b;
            }
        }
        usort($backups, static fn($a, $b) => strcmp($b, $a));
        $latestBackup = $backups[0] ?? null;

        if (!is_dir($previous) && $latestBackup === null) {
            throw new RuntimeException('Không có bản sao lưu nào để khôi phục.');
        }

        $quarantineDir = $this->home . '/.tms-os/quarantine/rollback-' . date('Ymd_His');
        @mkdir($quarantineDir, 0700, true);

        // Đưa target hiện tại vào quarantine trước
        if (is_dir($this->target)) {
            @mkdir($quarantineDir . '/tms-os', 0700, true);
            $parts = ['app', 'config', 'public', 'routes', 'scripts', 'storage'];
            foreach ($parts as $part) {
                if (is_dir($this->target . '/' . $part)) {
                    rename($this->target . '/' . $part, $quarantineDir . '/tms-os/' . $part) ?: @rename($this->target . '/' . $part, $quarantineDir . '/tms-os/' . $part);
                }
            }
        }

        // Khôi phục từ previous (swap gần nhất) hoặc backup cũ nhất
        if (is_dir($previous)) {
            rename($previous, $this->target);
            $source = 'swap trước đó';
        } else {
            @mkdir($this->target, 0700, true);
            foreach (['app', 'config', 'public', 'routes', 'scripts'] as $part) {
                if (is_dir($latestBackup . '/' . $part)) {
                    $this->copyDir($latestBackup . '/' . $part, $this->target . '/' . $part);
                }
            }
            $source = 'sao lưu ' . basename(dirname((string)$latestBackup));
        }

        @unlink($this->stateFile);
        return ['ok' => true, 'message' => 'Đã khôi phục bản trước (' . $source . '). Vui lòng khởi động lại dịch vụ nếu panel chưa hoạt động.'];
    }

    /** Trạng thái hiện tại của Update Center. */
    public function status(): array
    {
        $state = $this->readJson($this->stateFile);
        $queued = $this->readJson($this->queueFile);
        if ($state === [] && $queued !== []) {
            $state = array_merge($queued, [
                'applying' => true,
                'phase' => 'queued',
                'message' => 'Đang khôi phục trạng thái yêu cầu cập nhật nền.',
            ]);
        }
        $current = $this->currentVersion();
        $expected = $this->normalizeVersion((string)($state['to'] ?? $queued['to'] ?? ''));
        $active = !empty($state['applying']) || $queued !== [];
        if ($active && $expected !== '' && $this->normalizeVersion($current) === $expected && (string)($state['phase'] ?? '') !== 'restarting') {
            $state = array_merge($state, [
                'applying' => false,
                'ok' => true,
                'phase' => 'completed',
                'finished_at' => date('c'),
                'current' => $current,
                'message' => 'Đã xác nhận source đang chạy là V' . $current . '.',
            ]);
            $this->writeJsonAtomically($this->stateFile, $state);
            @unlink($this->queueFile);
        } elseif ($active && !$this->isWorkerActive() && $this->stateAgeSeconds() > self::JOB_TIMEOUT_SECONDS) {
            $state = array_merge($state, [
                'applying' => false,
                'ok' => false,
                'phase' => 'failed',
                'finished_at' => date('c'),
                'current' => $current,
                'message' => 'Worker cập nhật đã quá thời gian chờ mà chưa đổi source. Hệ thống đã dọn hàng đợi để bạn có thể thử lại.',
            ]);
            $this->writeJsonAtomically($this->stateFile, $state);
            @unlink($this->queueFile);
        }
        return [
            'current' => $current,
            'previous_exists' => is_dir($this->target . '.previous'),
            'applying' => !empty($state['applying']),
            'state' => $state,
        ];
    }

    // ===== API token (cập nhật 1 lệnh không cần đăng nhập UI) =====

    /** Token lưu ở ~/.tms-os/update-token (tự tạo nếu chưa có). */
    public function token(): string
    {
        if (is_file($this->tokenFile) && is_readable($this->tokenFile)) {
            $tok = trim((string)file_get_contents($this->tokenFile));
            if ($tok !== '') {
                return $tok;
            }
        }
        $tok = bin2hex(random_bytes(32));
        file_put_contents($this->tokenFile, $tok . "\n");
        chmod($this->tokenFile, 0600);
        return $tok;
    }

    public function verifyApiToken(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }
        return hash_equals($this->token(), $token);
    }

    // ===== Nội bộ =====

    private function launchUpdateWorker(): void
    {
        if (!is_file($this->workerScript)) {
            throw new RuntimeException('Thiếu worker cập nhật. Vui lòng Repair TMS OS trước khi thử lại.');
        }
        $setsid = is_executable('/data/data/com.termux/files/usr/bin/setsid') ? 'setsid ' : '';
        $cmd = 'nohup '.$setsid.'php '.escapeshellarg($this->workerScript)
            .' >>'.escapeshellarg($this->workerLog).' 2>&1 < /dev/null &';
        @exec($cmd);
    }

    private function readJson(string $file): array
    {
        $data = @json_decode((string)@file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    private function updatePasswordHash(): string
    {
        $hash = (string)($this->readJson($this->updatePasswordFile)['hash'] ?? '');
        return $hash !== '' ? $hash : '';
    }

    private function withTelegramChallengeLock(callable $callback): mixed
    {
        if (!@mkdir($this->telegramChallengeLock, 0700)) {
            $age = is_dir($this->telegramChallengeLock) ? time() - (int)@filemtime($this->telegramChallengeLock) : 0;
            if ($age > self::TELEGRAM_CHALLENGE_LOCK_STALE_SECONDS) {
                @rmdir($this->telegramChallengeLock);
            }
            if (!@mkdir($this->telegramChallengeLock, 0700)) {
                throw new RuntimeException('Yêu cầu cập nhật Telegram đang được xử lý. Hãy chờ vài giây rồi thử lại.');
            }
        }
        try {
            return $callback();
        } finally {
            @rmdir($this->telegramChallengeLock);
        }
    }

    private function liveTelegramChallenge(): array
    {
        $state = $this->readJson($this->telegramChallengeFile);
        if ($state !== [] && (int)($state['expires_at'] ?? 0) <= time()) {
            $this->clearTelegramUpdateChallenge();
            return [];
        }
        return $state;
    }

    private function clearTelegramUpdateChallenge(): void
    {
        if (is_file($this->telegramChallengeFile)) {
            @unlink($this->telegramChallengeFile);
        }
    }

    private function matchesTelegramChallenge(array $state, string $chatId, string $userId, ?string $nonce, string $status): bool
    {
        if ((string)($state['status'] ?? '') !== $status
            || !hash_equals((string)($state['chat_id'] ?? ''), $chatId)
            || !hash_equals((string)($state['user_id'] ?? ''), $userId)) {
            return false;
        }
        return $nonce === null || hash_equals((string)($state['nonce'] ?? ''), $nonce);
    }

    private function validTelegramChallengeValues(string $chatId, string $userId, string $version, string $nonce): bool
    {
        return $chatId !== '' && $userId !== '' && $this->normalizeVersion($version) !== ''
            && preg_match('/^[a-f0-9]{16,64}$/', $nonce) === 1;
    }

    private function safeUpdateMessage(Throwable $e): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $e->getMessage()) ?: '');
        return $message !== '' && strlen($message) <= 240 ? $message : 'Không thể xếp hàng cập nhật.';
    }

    private function isWorkerActive(): bool
    {
        return is_dir($this->workerLock);
    }

    private function stateAgeSeconds(): int
    {
        $mtime = 0;
        foreach ([$this->stateFile, $this->queueFile] as $file) {
            if (is_file($file)) {
                $mtime = max($mtime, (int)@filemtime($file));
            }
        }
        return $mtime > 0 ? max(0, time() - $mtime) : PHP_INT_MAX;
    }

    private function writeJsonAtomically(string $file, array $data): void
    {
        $tmp = $file.'.tmp-'.bin2hex(random_bytes(4));
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false || @file_put_contents($tmp, $json."\n", LOCK_EX) === false || !@rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException('Không thể lưu trạng thái cập nhật.');
        }
        @chmod($file, 0600);
    }

    private function doApply(string $zipFile, ?string $expectedVersion = null, bool $deferRestart = false): array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) {
            throw new RuntimeException('File ZIP không đọc được.');
        }

        // 1. Backup nhanh target hiện tại (chỉ các phần core, tránh sao lưu storage lớn)
        $backupStamp = 'upd-' . date('Ymd_His');
        $backupDir = $this->home . '/.tms-os/backups/' . $backupStamp . '/tms-os';
        @mkdir($backupDir, 0700, true);
        foreach (['app', 'config', 'public', 'routes', 'scripts'] as $part) {
            if (is_dir($this->target . '/' . $part)) {
                $this->copyDir($this->target . '/' . $part, $backupDir . '/' . $part);
            }
        }

        // 2. Giải nén vào staging
        $staging = $this->home . '/.tms-os-staging-' . $backupStamp;
        $this->rmdir($staging);
        @mkdir($staging, 0700, true);
        if (!$zip->extractTo($staging)) {
            $zip->close();
            $this->rmdir($staging);
            throw new RuntimeException('Không thể giải nén gói cập nhật.');
        }
        $zip->close();

        // 3. php -l toàn bộ file PHP trong staging
        $lintFail = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($staging));
        foreach ($it as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.php')) {
                $out = [];
                exec('php -l ' . escapeshellarg((string)$file->getPathname()) . ' 2>&1', $out, $code);
                if ($code !== 0) {
                    $lintFail[] = $file->getFilename();
                }
            }
        }
        if ($lintFail !== []) {
            $this->rmdir($staging);
            throw new RuntimeException('Gói cập nhật chứa lỗi cú pháp PHP: ' . implode(', ', array_slice($lintFail, 0, 3)));
        }

        // 4. Ghi state (phục vụ rollback nếu process chết giữa chừng)
        $queuedState = $this->readJson($this->stateFile);
        $state = array_merge($queuedState, [
            'applying' => true,
            'phase' => 'swapping',
            'staging' => $staging,
            'backup' => $backupDir,
            'zip' => $zipFile,
            'started_at' => time(),
        ]);
        $this->writeJsonAtomically($this->stateFile, $state);

        // 5. Swap an toàn: move từng phần source sang .previous, rồi move staging
        // vào target. Không xóa source đang chạy trước khi bản mới sẵn sàng.
        $previous = $this->target . '.previous';
        $this->rmdir($previous);
        @mkdir($previous, 0700, true);
        $parts = ['app', 'config', 'public', 'routes', 'scripts'];
        $movedOld = [];
        $movedNew = [];
        try {
            foreach ($parts as $part) {
                $src = $this->target . '/' . $part;
                if (is_dir($src)) {
                    if (!@rename($src, $previous . '/' . $part)) {
                        throw new RuntimeException('Không thể đưa phần source cũ vào vùng khôi phục: ' . $part . '.');
                    }
                    $movedOld[] = $part;
                }
            }
            foreach ($parts as $part) {
                $src = $staging . '/' . $part;
                if (is_dir($src)) {
                    if (!@rename($src, $this->target . '/' . $part)) {
                        throw new RuntimeException('Không thể kích hoạt phần source mới: ' . $part . '.');
                    }
                    $movedNew[] = $part;
                }
            }
        } catch (Throwable $e) {
            $quarantine = $this->home . '/.tms-os/quarantine/swap-' . $backupStamp;
            @mkdir($quarantine, 0700, true);
            foreach (array_reverse($movedNew) as $part) {
                $active = $this->target . '/' . $part;
                if (is_dir($active)) {
                    @rename($active, $quarantine . '/' . $part);
                }
            }
            foreach ($movedOld as $part) {
                $old = $previous . '/' . $part;
                if (is_dir($old)) {
                    @rename($old, $this->target . '/' . $part);
                }
            }
            $this->rmdir($staging);
            throw new RuntimeException('Không thể thay source cập nhật; hệ thống đã khôi phục bản trước. ' . $e->getMessage());
        }
        
        // Cố gắng xóa OPcache của PHP cưỡng bức
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        if (function_exists('clearstatcache')) {
            clearstatcache(true);
        }
        
        // Dọn dẹp staging sau khi mọi phần đã được kích hoạt thành công.
        $this->rmdir($staging);

        // 6. Health check — kiểm tra cú pháp PHP của source mới vừa swap vào
        // (không gọi HTTP vì request hiện tại đang chiếm worker php-cgi duy nhất).
        $healthy = false;
        $healthError = 'Cập nhật thất bại khi kiểm tra sức khỏe — đã tự động khôi phục bản trước.';
        try {
            $lintOk = true;
            foreach (['config/app.php', 'public/index.php', 'routes/web.php', 'app/Core/helpers.php', 'app/Core/Router.php'] as $critical) {
                $f = $this->target . '/' . $critical;
                if (!is_file($f)) {
                    $lintOk = false;
                    break;
                }
                $out = [];
                exec('php -l ' . escapeshellarg($f) . ' 2>&1', $out, $code);
                if ($code !== 0) {
                    $lintOk = false;
                    break;
                }
            }
            $versionOk = true;
            $expected = $this->normalizeVersion((string)$expectedVersion);
            if ($expected !== '' && $this->normalizeVersion($this->currentVersion()) !== $expected) {
                $versionOk = false;
                $healthError = 'Cập nhật chưa đổi được source sang V' . $expected . ' — đã tự động khôi phục bản trước.';
            }
            $healthy = $lintOk && $versionOk;
        } catch (Throwable) {
            // không healthy
        }
        if (!$healthy) {
            // Rollback: đưa previous về target
            $quarantineDir = $this->home . '/.tms-os/quarantine/' . $backupStamp;
            @mkdir($quarantineDir, 0700, true);
            foreach ($parts as $part) {
                if (is_dir($this->target . '/' . $part)) {
                    rename($this->target . '/' . $part, $quarantineDir . '/' . $part);
                }
            }
            if (is_dir($previous)) {
                foreach (['app', 'config', 'public', 'routes', 'scripts'] as $part) {
                    if (is_dir($previous . '/' . $part)) {
                        rename($previous . '/' . $part, $this->target . '/' . $part);
                    }
                }
            }
            @unlink($this->stateFile);
            throw new RuntimeException($healthError);
        }

        // 7. Worker nền không có session trình duyệt. Chỉ xóa cache để giữ
        // nguyên phiên đang dùng qua restart; nếu xóa session ở đây, poller
        // sau restart sẽ nhận AUTH_REQUIRED dù source đã cập nhật thành công.
        if (function_exists('tms_clear_cache')) {
            tms_clear_cache(false);
        }
        
        // Tăng asset version trong config để ép trình duyệt tải lại CSS/JS mới nhất (tránh lỗi 520 do cache cũ)
        $configPath = $this->target . '/config/app.php';
        if (is_file($configPath)) {
            $configContent = file_get_contents($configPath);
            $newVersion = date('Y.m.d.His');
            $configContent = preg_replace("/'asset_version' => '.*'/", "'asset_version' => '{$newVersion}'", $configContent);
            file_put_contents($configPath, $configContent);
        }

        // 8. Hoàn tất xử lý file và dọn dẹp. Worker giữ state đến khi đã ghi kết quả.
        if (!$deferRestart) {
            @unlink($this->stateFile);
        }

        // 9. Chuẩn bị khởi động lại bất đồng bộ
        // Chúng ta cần đảm bảo response được gửi về trình duyệt TRƯỚC khi kill tiến trình PHP
        if (!$deferRestart) {
            $this->scheduleRestart();
        }

        return [
            'ok' => true,
            'backup' => $backupDir,
            'message' => 'Đã áp dụng cập nhật thành công. Hệ thống đang khởi động lại dịch vụ (mất khoảng 5-10 giây), vui lòng đợi...',
            'restarting' => !$deferRestart,
            'restart_required' => $deferRestart,
        ];
    }

    private function scheduleRestart(): bool
    {
        $restartScript = $this->target . '/scripts/start-tms.sh';
        $restartWorker = $this->target . '/scripts/tms-update-restart.sh';
        if (!is_file($restartScript) || !is_file($restartWorker) || getenv('TMS_UPDATE_SKIP_RESTART') === '1') {
            return false;
        }
        // Worker riêng sẽ gọi start-tms.sh sau độ trễ ngắn, tránh tự dừng
        // tiến trình đang chịu trách nhiệm chuyển giao restart.
        $command = 'TMS_UPDATE_STATE_FILE=' . escapeshellarg($this->stateFile)
            . ' TMS_UPDATE_QUEUE_FILE=' . escapeshellarg($this->queueFile)
            . ' TMS_UPDATE_EXPECTED_VERSION=' . escapeshellarg($this->currentVersion())
            . ' nohup sh ' . escapeshellarg($restartWorker) . ' > /dev/null 2>&1 &';
        @exec($command);
        return true;
    }

    private function validateZip(string $tmp): void
    {
        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true) {
            throw new RuntimeException('File không phải ZIP hợp lệ.');
        }
        $required = ['config/app.php', 'public/index.php', 'scripts/install.sh'];
        foreach ($required as $r) {
            if ($zip->locateName($r) === false) {
                $zip->close();
                throw new RuntimeException('Gói cập nhật thiếu ' . $r);
            }
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (str_contains($n, '../') || str_starts_with($n, '/')) {
                $zip->close();
                throw new RuntimeException('ZIP chứa đường dẫn không an toàn.');
            }
        }
        $zip->close();
    }

    private function fetchExpectedHash(array $releaseJsonUrls): string
    {
        $json = $this->httpGetWithFallback($releaseJsonUrls, 15, 'TMS-OS-Updater/1.4')['body'];
        if ($json === '') {
            return '';
        }
        $data = json_decode($json, true);
        return (string)($data['checksum_sha256'] ?? '');
    }

    /**
     * V17.1.9: thử lần lượt các URL ứng viên (đường tải chính qua github.com,
     * đường dự phòng qua API asset của api.github.com) — trả kết quả đầu tiên
     * tải được; cả hai đường cùng lỗi thì trả lỗi của lượt thử cuối.
     */
    private function httpGetWithFallback(array $urls, int $timeout, string $ua): array
    {
        $seen = [];
        $last = ['body' => '', 'error' => 'Không có URL tải khả dụng.', 'url' => ''];
        foreach ($urls as $url) {
            $url = (string)$url;
            if ($url === '' || isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $result = $this->httpGetDetailed($url, $timeout, $ua);
            if ($result['body'] !== '') {
                return ['body' => $result['body'], 'error' => '', 'url' => $url];
            }
            $last = ['body' => '', 'error' => $result['error'], 'url' => $url];
        }
        return $last;
    }

    /**
     * Endpoint tải asset của GitHub API bắt buộc Accept: application/octet-stream;
     * thiếu header này API trả JSON mô tả asset thay vì nội dung file.
     */
    private function acceptHeaderFor(string $url): string
    {
        $host = (string)(parse_url($url, PHP_URL_HOST) ?? '');
        $path = (string)(parse_url($url, PHP_URL_PATH) ?? '');
        return $host === 'api.github.com' && str_contains($path, '/releases/assets/')
            ? 'application/octet-stream'
            : '*/*';
    }

    /** GET HTTP có retry, ưu tiên cURL và giữ fallback stream cho PHP Termux tối giản. */
    private function httpGet(string $url, int $timeout, string $ua): string
    {
        return $this->httpGetDetailed($url, $timeout, $ua)['body'];
    }

    /** Như httpGet nhưng trả kèm nguyên nhân lỗi cuối cùng để chẩn đoán kết nối. */
    private function httpGetDetailed(string $url, int $timeout, string $ua): array
    {
        $accept = $this->acceptHeaderFor($url);
        $lastError = '';
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            if ($this->httpClient !== null) {
                $result = ($this->httpClient)($url, $timeout, $ua);
                if (is_array($result)) {
                    if (($result['body'] ?? '') !== '') {
                        return ['body' => (string)$result['body'], 'error' => ''];
                    }
                    $lastError = (string)($result['error'] ?? '');
                } elseif (is_string($result) && $result !== '') {
                    return ['body' => $result, 'error' => ''];
                }
                if ($attempt < 3) {
                    usleep(1000000 * $attempt);
                }
                continue;
            }
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                if ($ch !== false) {
                    $options = [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
                        CURLOPT_TIMEOUT => $timeout,
                        CURLOPT_USERAGENT => $ua,
                        CURLOPT_HTTPHEADER => ['Accept: ' . $accept],
                        CURLOPT_SSL_VERIFYPEER => true,
                        CURLOPT_SSL_VERIFYHOST => 2,
                        // Trên nhiều máy Android, DNS trả về IPv6 không thể định tuyến
                        // và curl treo chờ kết nối; ép IPv4 giúp api.github.com phản hồi.
                        CURLOPT_NOSIGNAL => true,
                    ];
                    if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
                        $options[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
                    }
                    curl_setopt_array($ch, $options);
                    $content = curl_exec($ch);
                    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                    $curlError = (string) curl_error($ch);
                    curl_close($ch);
                    if (is_string($content) && $content !== '' && $status >= 200 && $status < 400) {
                        return ['body' => $content, 'error' => ''];
                    }
                    $lastError = $curlError !== '' ? $curlError : 'HTTP ' . ($status > 0 ? $status : 'không phản hồi');
                }
            }

            $ctx = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => $timeout,
                    'follow_location' => true,
                    'header' => "User-Agent: {$ua}\r\nAccept: {$accept}\r\n",
                    'ignore_errors' => false,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'SNI_enabled' => true,
                ],
            ]);
            $content = @file_get_contents($url, false, $ctx);
            if ($content !== false && $content !== '') {
                return ['body' => $content, 'error' => ''];
            }
            if ($lastError === '') {
                $warning = error_get_last()['message'] ?? '';
                $lastError = $warning !== '' ? preg_replace('/^file_get_contents\([^)]*\):\s*/', '', $warning) : 'Không có phản hồi.';
            }
            if ($attempt < 3) {
                usleep(1000000 * $attempt);
            }
        }
        return ['body' => '', 'error' => mb_substr($lastError, 0, 160)];
    }

    /** Dò từng endpoint GitHub để panel hiển thị đúng bước kết nối bị kẹt. */
    public function networkDiagnostics(): array
    {
        $endpoints = [
            'api.github.com (API release)' => 'https://api.github.com/repos/geogich961-lab/tms-os/releases/latest',
            'github.com (metadata RELEASE.json)' => 'https://github.com/geogich961-lab/tms-os/releases/latest/download/RELEASE.json',
        ];
        $results = [];
        foreach ($endpoints as $label => $url) {
            $result = $this->httpGetDetailed($url, 10, 'TMS-OS-Updater/1.4');
            $ok = $result['body'] !== '';
            if ($ok) {
                $decoded = json_decode($result['body'], true);
                $ok = is_array($decoded) && (!empty($decoded['tag_name']) || !empty($decoded['version']));
            }
            $results[] = [
                'endpoint' => $label,
                'ok' => $ok,
                'error' => $result['error'],
            ];
        }
        return [
            'curl' => function_exists('curl_init'),
            'json' => function_exists('json_decode'),
            'endpoints' => $results,
        ];
    }

    private function normalizeVersion(string $v): string
    {
        return ltrim(trim($v), 'vV');
    }

    /** So sánh SemVer, gồm cả prerelease như 17.1.0-beta.1. */
    private function isNewer(string $a, string $b): bool
    {
        $a = $this->normalizeVersion($a);
        $b = $this->normalizeVersion($b);
        if ($a === '' || $b === '' || $b === 'unknown') {
            return $a !== '' && $b === 'unknown';
        }
        return version_compare($a, $b, '>');
    }

    private function copyDir(string $src, string $dst): bool
    {
        @mkdir($dst, 0700, true);
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($it as $item) {
            $rel = substr((string)$item->getPathname(), strlen($src) + 1);
            $dest = $dst . '/' . $rel;
            if ($item->isDir()) {
                @mkdir($dest, 0700, true);
            } else {
                @copy((string)$item->getPathname(), $dest);
            }
        }
        return true;
    }

    private function rmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $item) {
            if ($item->isDir()) {
                @rmdir((string)$item->getPathname());
            } else {
                @unlink((string)$item->getPathname());
            }
        }
        @rmdir($dir);
    }
}
