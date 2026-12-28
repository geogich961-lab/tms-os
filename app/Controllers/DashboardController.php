<?php
declare(strict_types=1);

final class DashboardController
{
    public function __construct(
        private AuthService $auth,
        private SystemService $system,
        private WebsiteService $websites,
        private NetworkService $network,
        private ?MonitoringService $monitoring = null
    ) {
    }

    public function landing(): void
    {
        tms_view('dashboard.landing', [
            'build' => tms_config('build', 'V16.0.6'),
        ]);
    }

    public function index(): void
    {
        $this->guard();
        $sites = $this->websites->all();
        tms_view('dashboard.index', [
            'services' => $this->system->serviceStatus(),
            'metrics' => $this->system->metrics(),
            'battery' => $this->monitoring?->batteryStatus() ?? MonitoringService::unknownBattery(),
            'sites' => $sites,
            'network' => $this->network->details($sites),
            'flash' => tms_pull_flash(),
            'csrf' => tms_csrf_token(),
            'pwaStatus' => 'new',
        ]);
    }

    /** JSON nhẹ cho thẻ Pin ở Tổng quan tự làm mới mỗi 30 giây (đã cache ở service). */
    public function battery(): void
    {
        $this->guard();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            $this->monitoring?->batteryStatus() ?? MonitoringService::unknownBattery(),
            JSON_UNESCAPED_UNICODE
        );
    }

    public function action(): void
    {
        $this->guard();
        if (!tms_verify_csrf($_POST['csrf'] ?? null)) {
            tms_flash('error', 'Phiên làm việc không hợp lệ.');
            tms_redirect('/dashboard');
        }
        $result = $this->system->action((string)($_POST['action'] ?? ''));
        tms_flash($result['ok'] ? 'success' : 'error', $result['message']);
        tms_redirect('/dashboard');
    }

    private function guard(): void
    {
        if (!$this->auth->check()) {
            tms_redirect('/login');
        }
    }
}
