<?php
declare(strict_types=1);
final class NetworkController
{
    public function __construct(private AuthService $auth, private NetworkService $network, private WebsiteService $websites, private ?RemoteSshService $remoteSsh = null)
    {
        $this->remoteSsh ??= new RemoteSshService();
    }
    public function index(): void
    {
        $this->guard();
        tms_view('network.index', [
            'network' => $this->network->details($this->websites->all()),
            'remoteSsh' => $this->remoteSsh->status(),
            'flash' => tms_pull_flash(),
            'csrf' => tms_csrf_token(),
        ]);
    }
    public function remoteSshEnable(): void
    {
        $this->guard();
        try {
            $this->csrf();
            $result = $this->remoteSsh->enable(
                (string)($_POST['hostname'] ?? ''),
                ($_POST['access_confirmed'] ?? '') === '1'
            );
            tms_flash($result['ok'] ? 'success' : 'error', $result['message']);
        } catch (Throwable $e) { tms_flash('error', $e->getMessage()); }
        tms_redirect('/network');
    }
    public function remoteSshDisable(): void
    {
        $this->guard();
        try {
            $this->csrf();
            $result = $this->remoteSsh->disable(($_POST['stop_sshd'] ?? '') === '1');
            tms_flash('success', $result['message']);
        } catch (Throwable $e) { tms_flash('error', $e->getMessage()); }
        tms_redirect('/network');
    }
    private function guard(): void { if (!$this->auth->check()) tms_redirect('/login'); }
    private function csrf(): void { if (!tms_verify_csrf($_POST['csrf'] ?? null)) throw new RuntimeException('Phiên không hợp lệ.'); }
}
