<?php
declare(strict_types=1);
final class PhpManagerController
{
    public function __construct(private AuthService $auth, private PhpManagerService $php) {}
    private function guard(): void { if (!$this->auth->check()) tms_redirect('/login'); }
    private function csrf(): void { if (!tms_verify_csrf($_POST['csrf'] ?? null)) throw new RuntimeException('Phiên không hợp lệ.'); }

    public function index(): void
    {
        $this->guard();
        tms_view('php.index', ['status' => $this->php->status(), 'flash' => tms_pull_flash(), 'csrf' => tms_csrf_token()]);
    }

    public function check(): void
    {
        $this->guard();
        try {
            $this->csrf();
            $result = $this->php->checkForUpdate(true);
            tms_flash($result['ok'] ? 'success' : 'error', $result['message']);
        } catch (Throwable $e) { tms_flash('error', $e->getMessage()); }
        tms_redirect('/php');
    }

    public function update(): void
    {
        $this->guard();
        try {
            $this->csrf();
            // Nhảy nhánh chỉ khi Cường bấm đúng nút xác nhận nhảy nhánh.
            $allowBranchJump = ($_POST['confirm_branch'] ?? '') === '1';
            $result = $this->php->runUpdate($allowBranchJump);
            tms_flash($result['ok'] ? 'success' : 'error', $result['message']);
        } catch (Throwable $e) { tms_flash('error', $e->getMessage()); }
        tms_redirect('/php');
    }

    public function installLegacy(): void
    {
        $this->guard();
        try {
            $this->csrf();
            $result = $this->php->installLegacyPhp74();
            tms_flash($result['ok'] ? 'success' : 'error', $result['message']);
        } catch (Throwable $e) { tms_flash('error', $e->getMessage()); }
        tms_redirect('/php');
    }

    public function removeLegacy(): void
    {
        $this->guard();
        try {
            $this->csrf();
            $result = $this->php->removeLegacy((string)($_POST['id'] ?? ''));
            tms_flash($result['ok'] ? 'success' : 'error', $result['message']);
        } catch (Throwable $e) { tms_flash('error', $e->getMessage()); }
        tms_redirect('/php');
    }

    public function autoUpdate(): void
    {
        $this->guard();
        try {
            $this->csrf();
            $result = $this->php->setAutoUpdate(($_POST['enabled'] ?? '') === '1');
            tms_flash('success', $result['message']);
        } catch (Throwable $e) { tms_flash('error', $e->getMessage()); }
        tms_redirect('/php');
    }
}
