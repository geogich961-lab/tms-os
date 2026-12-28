<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/Services/LoginApprovalService.php';

final class AuthController
{
    private LoginApprovalService $loginApproval;
    private ?TelegramCommandService $telegram;

    public function __construct(
        private AuthService $auth,
        ?LoginApprovalService $loginApproval = null,
        ?TelegramCommandService $telegram = null,
    ) {
        $this->loginApproval = $loginApproval ?? new LoginApprovalService();
        $this->telegram = $telegram;
    }

    public function loginForm(): void
    {
        $next = $this->safeNextPath($_GET['next'] ?? null);
        if ($this->auth->check()) {
            tms_redirect($next);
        }

        tms_view('auth.login', [
            'error' => '',
            'csrf' => tms_csrf_token(),
            'next' => $next,
            'notice' => ($_GET['reason'] ?? '') === 'update-restart'
                ? 'TMS OS đã khởi động lại sau cập nhật. Vui lòng đăng nhập lại để tiếp tục.'
                : '',
        ]);
    }

    public function login(): void
    {
        $next = $this->safeNextPath($_POST['next'] ?? null);
        if (!tms_verify_csrf($_POST['csrf'] ?? null)) {
            $this->loginError('Phiên đăng nhập đã hết hạn.', $next);
            return;
        }

        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $lockSeconds = $this->auth->lockedFor();
        if ($lockSeconds > 0) {
            $minutes = (int)ceil($lockSeconds / 60);
            $this->loginError('Đã khoá tạm thời do sai mật khẩu quá nhiều lần. Thử lại sau ' . $minutes . ' phút.', $next);
            return;
        }

        if (!$this->auth->verifyCredentials($username, $password)) {
            $this->loginError('Sai tài khoản hoặc mật khẩu.', $next);
            return;
        }

        // Mật khẩu đúng. Thiết bị tin cậy (hoặc tính năng đang tắt) vào thẳng;
        // thiết bị lạ phải chờ phê duyệt Telegram, chưa tạo phiên.
        $ip = LoginApprovalService::clientIp();
        $userAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (!$this->loginApproval->enabled()
            || $this->loginApproval->isTrustedDevice((string)($_COOKIE[LoginApprovalService::COOKIE_NAME] ?? ''), $ip)) {
            $this->auth->establishSession($username);
            tms_redirect($next);
        }

        $request = $this->loginApproval->createRequest($username, $ip, $userAgent);
        if ($request === null) {
            $this->loginError('Đã có quá nhiều yêu cầu phê duyệt đăng nhập. Vui lòng chờ vài phút rồi thử lại.', $next);
            return;
        }

        if (!$this->sendApprovalRequest($username, $ip, $userAgent, $request)) {
            // Fail-closed: Telegram lỗi gửi thì từ chối, không cho qua.
            $this->loginApproval->cancelRequest($request['id']);
            $this->loginError('Thiết bị này chưa được tin cậy và không gửi được yêu cầu phê duyệt qua Telegram. Đăng nhập bị từ chối để an toàn; hãy kiểm tra Telegram rồi thử lại.', $next);
            return;
        }

        tms_view('auth.login', [
            'error' => '',
            'csrf' => tms_csrf_token(),
            'next' => $next,
            'notice' => '',
            'waiting' => [
                'id' => $request['id'],
                'browser_token' => $request['browser_token'],
                'expires_at' => $request['expires_at'],
            ],
        ]);
    }

    /** Trình duyệt đang chờ hỏi kết quả phê duyệt; duyệt xong mới tạo phiên. */
    public function approvalStatus(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        // Không kiểm tra CSRF/phiên ở đây: trình duyệt đang chờ chưa đăng
        // nhập, cookie phiên có thể mất (Safari/Cloudflare) làm poll bị chặn
        // oan. Token trình duyệt một lần 256-bit gắn đúng yêu cầu đã đủ xác
        // thực và chống đoán mã; sai token pollStatus trả 'invalid'.
        $input = json_decode((string)file_get_contents('php://input'), true);
        $id = is_array($input) ? (string)($input['id'] ?? '') : '';
        $token = is_array($input) ? (string)($input['token'] ?? '') : '';
        $next = $this->safeNextPath(is_array($input) ? ($input['next'] ?? null) : null);
        $result = $this->loginApproval->pollStatus($id, $token, LoginApprovalService::clientIp());
        if (($result['status'] ?? '') === 'approved') {
            LoginApprovalService::setDeviceCookie((string)$result['device_token']);
            $this->auth->establishSession((string)$result['username']);
            echo json_encode(['status' => 'approved', 'next' => $next]);
            return;
        }
        echo json_encode(['status' => (string)($result['status'] ?? 'invalid')]);
    }

    private function sendApprovalRequest(string $username, string $ip, string $userAgent, array $request): bool
    {
        try {
            $telegram = $this->telegram ??= new TelegramCommandService(
                new CronJobService(),
                new MonitoringService(new SystemService()),
                new CloudflareDomainService(),
                null,
                null,
                $this->loginApproval,
            );
            $text = "TMS OS · Yêu cầu đăng nhập panel\n\n"
                . 'Một thiết bị chưa được tin cậy vừa nhập đúng mật khẩu và đang chờ phê duyệt.' . "\n\n"
                . 'Tài khoản: ' . $username . "\n"
                . 'Thiết bị: ' . LoginApprovalService::deviceName($userAgent) . "\n"
                . 'IP: ' . $ip . "\n"
                . 'Thời gian: ' . date('d/m/Y H:i:s') . "\n\n"
                . 'Phê duyệt để cho thiết bị này đăng nhập và thành thiết bị tin cậy. '
                . 'Không phê duyệt trong 5 phút, yêu cầu tự hết hạn và đăng nhập bị từ chối.';
            $sent = $telegram->sendConfiguredMessage($text, [
                'inline_keyboard' => [[
                    ['text' => '✅ Phê duyệt', 'callback_data' => 'la:' . $request['id'] . ':' . $request['callback_code']],
                    ['text' => '⛔ Từ chối', 'callback_data' => 'ld:' . $request['id'] . ':' . $request['callback_code']],
                ]],
            ]);
            return !empty($sent['ok']);
        } catch (Throwable) {
            return false;
        }
    }

    private function loginError(string $error, string $next): void
    {
        tms_view('auth.login', [
            'error' => $error,
            'csrf' => tms_csrf_token(),
            'next' => $next,
            'notice' => '',
        ]);
    }

    private function safeNextPath(mixed $next): string
    {
        $path = trim((string)$next);
        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, "\r") || str_contains($path, "\n")) {
            return '/dashboard';
        }
        return $path;
    }

    public function logout(): void
    {
        if (tms_verify_csrf($_POST['csrf'] ?? null)) {
            $this->auth->logout();
        }
        tms_redirect('/login');
    }
}
