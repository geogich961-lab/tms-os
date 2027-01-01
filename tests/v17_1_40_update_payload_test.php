<?php
declare(strict_types=1);

function failP17134(string $message): never { fwrite(STDERR, "FAIL: {$message}\n"); exit(1); }
function okP17134(bool $value, string $message): void { if (!$value) failP17134($message); }
function removeP17134(string $path): void
{
    if (is_dir($path) && !is_link($path)) {
        foreach (scandir($path) ?: [] as $item) if ($item !== '.' && $item !== '..') removeP17134($path . '/' . $item);
        @rmdir($path);
        return;
    }
    @unlink($path);
}

$root = realpath(dirname(__DIR__));
$baseZip = $root . '/.build/v17.1.39/release/TMS_OS_LATEST.zip';
$zipFile = $root . '/.build/v17.1.40/release/TMS_OS_LATEST.zip';
$metaFile = $root . '/.build/v17.1.40/release/RELEASE.json';
if (!is_file($baseZip)) {
    $baseBuild = dirname(dirname($baseZip));
    $basePayload = $baseBuild . '/payload';
    @mkdir($basePayload, 0700, true);
    @mkdir(dirname($baseZip), 0700, true);
    exec('git -C ' . escapeshellarg($root) . ' archive v17.1.40 -- app config public routes scripts | tar -x -C ' . escapeshellarg($basePayload), $output, $code);
    okP17134($code === 0, 'Không dựng được source V17.1.39 từ tag phát hành.');
    @unlink($basePayload . '/scripts/verify-uci-payload.sh');
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/make_payload_zip.php') . ' ' . escapeshellarg($basePayload) . ' ' . escapeshellarg($baseZip), $output, $code);
    okP17134($code === 0 && is_file($baseZip), 'Không dựng được payload V17.1.39 để mô phỏng nâng cấp.');
}
okP17134(is_file($zipFile) && is_file($metaFile), 'Thiếu artifact V17.1.40.');
$meta = json_decode((string)file_get_contents($metaFile), true);
okP17134(($meta['version'] ?? '') === '17.1.40', 'Sai version metadata.');
okP17134(($meta['channel'] ?? '') === 'stable', 'V17.1.40 phải thuộc kênh stable.');
okP17134(hash_file('sha256', $zipFile) === ($meta['checksum_sha256'] ?? ''), 'Sai checksum.');

$zip = new ZipArchive();
okP17134($zip->open($zipFile) === true, 'Không mở ZIP.');
foreach (['config/app.php', 'public/index.php', 'public/service-worker.js', 'scripts/tms-guardian.sh', 'scripts/install.sh', 'app/Services/MiioClient.php', 'app/Services/SmartChargingService.php', 'scripts/tms-smart-charging.php'] as $name) {
    okP17134($zip->locateName($name) !== false, 'Thiếu ' . $name);
}

$guardian = (string)$zip->getFromName('scripts/tms-guardian.sh');
okP17134(str_contains($guardian, 'nohup bash "$0" daemon'), 'Payload: Guardian chưa tự khởi động daemon qua bash.');
okP17134(str_contains($guardian, 'bash "$0" stop') && str_contains($guardian, 'bash "$0" start'), 'Payload: Guardian restart chưa tự gọi qua bash.');
okP17134(!str_contains($guardian, 'nohup "$0"'), 'Payload: Guardian vẫn thực thi trực tiếp "$0" khi start.');
okP17134(!str_contains($guardian, 'restart) "$0"'), 'Payload: Guardian vẫn thực thi trực tiếp "$0" khi restart.');
okP17134(!str_contains($guardian, "\r\n"), 'Payload: tms-guardian.sh chứa CRLF, bash trên Termux sẽ vỡ.');

$phpManager = (string)$zip->getFromName('app/Services/PhpManagerService.php');
okP17134(str_contains($phpManager, 'classifyUpdate'), 'Payload: thiếu phân loại cập nhật PHP.');
okP17134(str_contains($phpManager, 'installLegacyPhp74'), 'Payload: thiếu cài PHP 7.4 đặt riêng.');
okP17134($zip->locateName('scripts/tms-php-pool.sh') !== false, 'Payload: thiếu script pool PHP riêng.');
okP17134($zip->locateName('scripts/tms-php-auto-update.php') !== false, 'Payload: thiếu worker tự động cập nhật PHP.');
okP17134(!str_contains($phpManager, "\r\n"), 'Payload: PhpManagerService chứa CRLF.');

$core = (string)$zip->getFromName('scripts/tms-service-core.sh');
okP17134(str_contains($core, 'snapshot_all()'), 'Payload: service-core chưa có snapshot gộp một lần gọi.');
okP17134(!preg_match('/^\s*fuser /m', $core), 'Payload: còn tra PID PHP bằng fuser theo cổng (chọn nhầm PID ứng dụng khác).');
okP17134(str_contains($guardian, 'scan_daemon_pid'), 'Payload: Guardian chưa quét daemon thật để tự lành pidfile.');
okP17134(!str_contains($core, "\r\n"), 'Payload: tms-service-core.sh chứa CRLF.');
$engine = (string)$zip->getFromName('scripts/tms-php-engine.sh');
okP17134(str_contains($engine, 'opcache.enable=1'), 'Payload: PHP engine chưa bật opcache.');
okP17134(str_contains($engine, 'pm.max_children = 4'), 'Payload: php-fpm chưa tăng lên 4 worker.');
okP17134(!preg_match('/^\s*fuser -k/m', $engine), 'Payload: PHP engine còn tắt tiến trình theo cổng bằng fuser -k.');
$updateService = (string)$zip->getFromName('app/Services/UpdateService.php');
okP17134(str_contains($engine, 'pidfile_engine_pid'), 'Payload: PHP engine chưa xác minh cmdline trước khi tắt theo pidfile.');
okP17134(!str_contains($engine, 'kill -TERM "$(cat "$PID"'), 'Payload: PHP engine còn giết mù theo pidfile.');
okP17134(str_contains($updateService, 'latestReleaseFromCdnMirror'), 'Payload: UpdateService chưa có kênh cập nhật dự phòng CDN.');
okP17134(str_contains($updateService, 'update-mirror'), 'Payload: UpdateService chưa trỏ nhánh gương update-mirror.');
$unified = (string)$zip->getFromName('app/Services/UnifiedSystemCoreService.php');
okP17134(str_contains($unified, 'service-status-cache.json'), 'Payload: chưa có cache trạng thái dịch vụ.');
okP17134(!str_contains($unified, 'usleep(100000)'), 'Payload: vòng chờ tiến trình vẫn poll 100ms.');

$app = (string)$zip->getFromName('config/app.php');
okP17134(str_contains($app, 'Platform V17.1.40'), 'Payload chưa bump V17.1.40.');
okP17134(str_contains($app, "'channel' => 'stable'"), 'Payload V17.1.40 phải thuộc kênh stable.');
$sw = (string)$zip->getFromName('public/service-worker.js');
okP17134(str_contains($sw, 'tms-os-v17.1.40'), 'Service worker chưa bump V17.1.40.');
$indexPhp = (string)$zip->getFromName('public/index.php');
foreach (['SmartChargingService', 'MiioClient', 'StuckProcessCleaner'] as $cls) {
    okP17134(str_contains($indexPhp, "'" . $cls . "'"), 'Payload: public/index.php thiếu nạp ' . $cls . ' (gốc lỗi 500 V17.1.39).');
}
$webPhp = (string)$zip->getFromName('routes/web.php');
okP17134(str_contains($webPhp, "\$router->public('/login/approval-status');"), 'Payload thiếu public cho approval-status.');
$telegramPhp = (string)$zip->getFromName('app/Services/TelegramCommandService.php');
okP17134(!str_contains($telegramPhp, "'TMS OS · Đăng nhập panel\\n\\n'"), 'Payload còn literal \\n trong tin nhắn Telegram.');

$css = (string)$zip->getFromName('public/assets/app.css');
okP17134(str_contains($css, 'Giao diện Atmosphere'), 'Payload: chưa có lớp giao diện Atmosphere.');
okP17134(str_contains($css, '--chalk-600:#dfe5ec') && str_contains($css, '--well:'), 'Payload: thiếu token chalk/well Atmosphere.');
okP17134(str_contains($css, '--key-depth:5px') && str_contains($css, 'translateY(var(--key-travel))'), 'Payload: nút chưa phải keycap bấm lún.');
okP17134(str_contains($css, 'linear-gradient(45deg,#a70e13,#ed1d24,#a70e13)'), 'Payload: mất đỏ chuyển sắc chủ đạo.');
okP17134(!str_contains($css, 'fonts.googleapis.com'), 'Payload: CSS còn tải font CDN.');
$landing = (string)$zip->getFromName('app/Views/dashboard/landing.php');
okP17134(!str_contains($landing, "V <?=tms_h"), 'Payload: trang chủ còn thừa chữ V trước phiên bản.');
$dashboard = (string)$zip->getFromName('app/Views/dashboard/index.php');
okP17134(str_contains($dashboard, 'dial__needle') && str_contains($dashboard, 'Đồng hồ tải'), 'Payload: Tổng quan chưa có dial tải hệ thống.');
$loginApproval = (string)$zip->getFromName('app/Services/LoginApprovalService.php');
okP17134(str_contains($loginApproval, 'REQUEST_TTL_SECONDS = 300'), 'Payload: chưa có phê duyệt đăng nhập Telegram hết hạn 5 phút.');
okP17134($zip->locateName('public/assets/favicon.png') !== false, 'Payload: thiếu favicon bo góc.');
okP17134($zip->locateName('scripts/generate-rounded-icons.php') !== false, 'Payload: thiếu script sinh icon bo góc.');
// Icon trong ZIP phải bo góc trong suốt thật (sinh lúc đóng gói, repo giữ PNG gốc);
// maskable giữ full-bleed không bo cứng. Kiểm tra trực tiếp bytes trong ZIP.
okP17134(extension_loaded('gd'), 'Payload test cần GD để kiểm tra pixel góc icon trong ZIP.');
$zipPngAlpha = static function (ZipArchive $zip, string $name, int $x, int $y): int {
    $bytes = $zip->getFromName($name);
    okP17134($bytes !== false && $bytes !== '', 'Payload: thiếu ' . $name);
    $image = imagecreatefromstring($bytes);
    okP17134($image !== false, 'Payload: không đọc được PNG ' . $name);
    $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;
    imagedestroy($image);
    return 255 - (int)round($alpha * 255 / 127);
};
foreach ([
    'public/assets/favicon.png' => 64,
    'public/assets/icons/favicon.png' => 32,
    'public/assets/icons/apple-touch-icon.png' => 180,
    'public/assets/icons/icon-192.png' => 192,
    'public/assets/icons/icon-512.png' => 512,
    'public/assets/icons/icon-192-solid.png' => 192,
    'public/assets/icons/icon-512-solid.png' => 512,
    'public/assets/icons/tms-app-icon-192.png' => 192,
    'public/assets/icons/tms-app-icon-512.png' => 512,
    'public/assets/icons/logo-splash.png' => 512,
    'public/assets/logo-splash.png' => 512,
    'public/assets/logo-landing.png' => 512,
    'public/assets/logo-tms-os.png' => 512,
] as $name => $size) {
    foreach ([[0, 0], [$size - 1, 0], [0, $size - 1], [$size - 1, $size - 1]] as [$x, $y]) {
        okP17134($zipPngAlpha($zip, $name, $x, $y) === 0, "Payload: góc {$name} ({$x},{$y}) chưa trong suốt.");
    }
    okP17134($zipPngAlpha($zip, $name, intdiv($size, 2), intdiv($size, 2)) > 0, 'Payload: tâm icon ' . $name . ' bị trong suốt oan.');
}
foreach (['public/assets/icons/icon-maskable-512.png', 'public/assets/icons/icon-maskable-512-solid.png'] as $name) {
    okP17134($zipPngAlpha($zip, $name, 0, 0) > 0, 'Payload: icon maskable ' . $name . ' bị bo góc cứng.');
}
$landing = (string)$zip->getFromName('app/Views/dashboard/landing.php');
okP17134(str_contains($landing, 'border-radius:22.5%'), 'Payload: logo trang chủ chưa bo góc.');

$header = (string)$zip->getFromName('app/Views/layouts/header.php');
okP17134(substr_count($header, 'class="nav-item') === 12, 'Payload: menu chính chưa gộp còn 12 mục.');
okP17134(str_contains($header, 'group-subnav'), 'Payload: chưa có tab phụ cho trang con của nhóm menu.');
$guardianService = (string)$zip->getFromName('app/Services/GuardianService.php');
okP17134(str_contains($guardianService, 'running-unverified') && str_contains($guardianService, 'heartbeat_age'), 'Payload: Guardian chưa đối chiếu nhịp tim daemon.');
$css = (string)$zip->getFromName('public/assets/app.css');
okP17134(str_contains($css, '--btn-gap-row:16px') && str_contains($css, 'gap:var(--btn-gap-row) var(--btn-gap-col)'), 'Payload: cụm nút chưa có khoảng cách chứa bóng keycap.');
okP17134(str_contains($css, '.panel-card>.row-actions+form') && str_contains($css, 'form.check-line{margin-top:var(--btn-gap-row)'), 'Payload: khối nút xếp chồng chưa cách nhau đủ.');
okP17134(str_contains($css, '.btn-danger-outline'), 'Payload: chưa có nút nguy hiểm viền đỏ đậm.');
okP17134(str_contains($css, 'linear-gradient(45deg, #a70e13, #ed1d24, #a70e13)'), 'Payload: mất hiệu ứng đỏ chuyển sắc đặc trưng.');
$websites = (string)$zip->getFromName('app/Views/websites/index.php');
okP17134(str_contains($websites, 'website-row') && str_contains($websites, 'website-details'), 'Payload: trang Website chưa gọn dạng hàng + chi tiết mở rộng.');
okP17134(str_contains($websites, 'data-website-search'), 'Payload: trang Website chưa có tìm kiếm.');
foreach (['/websites/domains','/websites/action','/websites/snapshot','/websites/update','/websites/delete','/websites/create','/websites/clone'] as $action) {
    okP17134(str_contains($websites, 'action="' . $action . '"'), 'Payload: mất form ' . $action);
}
okP17134(str_contains($css, '.website-row') && str_contains($css, '@media (max-width:760px)'), 'Payload: thiếu CSS trang Website gọn/điện thoại.');
$js = (string)$zip->getFromName('public/assets/app.js');
okP17134(str_contains($js, 'data-website-search'), 'Payload: thiếu JS lọc website.');
$databases = (string)$zip->getFromName('app/Views/databases/index.php');
okP17134(str_contains($databases, 'database-row') && str_contains($databases, 'data-database-search'), 'Payload: trang Cơ sở dữ liệu chưa có hàng gọn + tìm kiếm.');
foreach (['/databases/create','/databases/drop','/databases/export','/databases/download','/databases/import'] as $action) {
    okP17134(str_contains($databases, 'action="' . $action . '"'), 'Payload: mất form ' . $action);
}
$dbService = (string)$zip->getFromName('app/Services/DatabaseService.php');
okP17134(str_contains($dbService, 'resolveScannedSqlite') && str_contains($dbService, 'findSqliteFiles($sitesDir'), 'Payload: quét SQLite chưa mở rộng toàn thư mục website.');
okP17134(str_contains($css, '.database-row'), 'Payload: thiếu CSS trang Cơ sở dữ liệu/điện thoại.');
okP17134(str_contains($js, 'data-database-search'), 'Payload: thiếu JS lọc cơ sở dữ liệu.');

$navdbJs = (string)$zip->getFromName('public/assets/navdb.js');
okP17134(str_contains($databases, 'id="database-explorer" hidden'), 'Payload: trình duyệt bảng chưa ẩn mặc định.');
okP17134(str_contains($databases, 'id="navdb-close"') && str_contains($databases, 'id="navdb-table-list"'), 'Payload: trình duyệt thiếu nút Đóng/cột bảng riêng.');
okP17134(str_contains($navdbJs, 'closeBrowser') && !str_contains($navdbJs, 'renderExplorer'), 'Payload: JS trình duyệt chưa sửa mở/đóng theo từng cơ sở dữ liệu.');
$navdbCss = (string)$zip->getFromName('public/assets/navdb.css');
okP17134(str_contains($navdbCss, '.navdb-browser[hidden]') && str_contains($navdbCss, 'min-height: 44px'), 'Payload: thiếu CSS ẩn trình duyệt/nút điện thoại 44px.');

$filesView = (string)$zip->getFromName('app/Views/files/index.php');
okP17134(str_contains($filesView, 'data-explorer-sort') && str_contains($filesView, 'data-sort-col="size"'), 'Payload: Tệp tin chưa có sắp xếp cột.');
okP17134(str_contains($filesView, 'data-explorer-view="grid"') && str_contains($filesView, 'data-select-all'), 'Payload: Tệp tin chưa có xem lưới/chọn tất cả.');
okP17134(str_contains($filesView, 'id="properties-modal"') && str_contains($filesView, 'id="batch-download"'), 'Payload: Tệp tin chưa có Thuộc tính/tải hàng loạt.');
$fmService = (string)$zip->getFromName('app/Services/FileManagerService.php');
okP17134(str_contains($fmService, 'function dirSize') && str_contains($fmService, 'function properties') && str_contains($fmService, 'function downloadBatch'), 'Payload: thiếu backend dung lượng/thuộc tính/tải hàng loạt.');
$routes = (string)$zip->getFromName('routes/web.php');
okP17134(str_contains($routes, '/files/dir-size') && str_contains($routes, '/files/properties') && str_contains($routes, '/files/download-batch'), 'Payload: thiếu route Tệp tin mới.');
okP17134(str_contains($css, '.explorer-grid') && str_contains($css, '.properties-list'), 'Payload: thiếu CSS lưới/thuộc tính Tệp tin.');
okP17134(str_contains($js, 'applySort') && str_contains($js, 'tms_explorer_view'), 'Payload: thiếu JS sắp xếp/chế độ xem Tệp tin.');

$dashboard = (string)$zip->getFromName('app/Views/dashboard/index.php');
okP17134(str_contains($dashboard, 'metric-card-battery') && str_contains($dashboard, 'data-battery-percent'), 'Payload: Tổng quan thiếu thẻ Pin.');
okP17134(substr_count($dashboard, 'class="metric-card') === 6, 'Payload: Tổng quan phải có 6 thẻ well (CPU/RAM/Dung lượng/Pin/Tải/Uptime).');
okP17134(str_contains($css, 'grid-template-columns:repeat(3,minmax(0,1fr))'), 'Payload: desktop chưa xếp thẻ well 3 cột.');
$monitoring = (string)$zip->getFromName('app/Services/MonitoringService.php');
okP17134(str_contains($monitoring, 'function batteryStatus') && str_contains($monitoring, 'termux-battery-status'), 'Payload: thiếu đọc pin Termux:API có cache.');
okP17134(str_contains($monitoring, '/sys/class/power_supply') && str_contains($monitoring, 'Không xác định'), 'Payload: thiếu dự phòng power_supply/không xác định.');
okP17134(str_contains($routes, '/api/dashboard/battery') && str_contains($js, 'setInterval(refreshBattery,30000)'), 'Payload: thiếu làm mới thẻ Pin 30 giây.');
$health = (string)$zip->getFromName('app/Services/WebsiteHealthService.php');
okP17134(str_contains($health, 'app-health') || str_contains($health, 'ứng dụng'), 'Payload: thiếu sửa website health dạng ứng dụng.');

$accessReport = (string)$zip->getFromName('app/Services/AccessReportService.php');
okP17134(str_contains($accessReport, 'Máy chủ:') && str_contains($accessReport, 'RAM:') && str_contains($accessReport, 'Pin:'), 'Payload: báo cáo Telegram thiếu mục Máy chủ.');
okP17134(!str_contains($accessReport, 'IP hoạt động') && !str_contains($accessReport, 'IP duy nhất'), 'Payload: báo cáo Telegram vẫn còn phần IP.');
okP17134(str_contains($routes, 'batteryStatus()') && str_contains($accessReport, 'defaultServerInfo'), 'Payload: báo cáo chưa lấy số liệu máy chủ đúng nguồn panel.');

$trashView = (string)$zip->getFromName('app/Views/files/trash.php');
okP17134(str_contains($fmService, 'function isTrashId') && str_contains($fmService, 'trashItemPath'), 'Payload: thùng rác chưa tương thích định dạng cũ.');
okP17134(str_contains($trashView, "??'Mục đã xóa'"), 'Payload: view thùng rác còn truy cập khóa trực tiếp.');
okP17134(!str_contains($header, 'as $items') && str_contains($header, '$tmsNavItems'), 'Payload: header còn ghi đè $items của view.');
$remoteSsh = (string)$zip->getFromName('app/Services/RemoteSshService.php');
okP17134(str_contains($remoteSsh, 'cloudflared access ssh'), 'Payload: thiếu lệnh SSH qua Cloudflare Access.');
okP17134(str_contains($remoteSsh, 'access_confirmed_at'), 'Payload: thiếu cổng xác nhận Access trước khi bật SSH.');
$networkView = (string)$zip->getFromName('app/Views/network/index.php');
okP17134(str_contains($networkView, 'SSH từ xa qua Cloudflare Tunnel'), 'Payload: trang Mạng thiếu thẻ SSH từ xa.');
okP17134(str_contains($routes, '/network/remote-ssh/enable'), 'Payload: thiếu route bật SSH từ xa.');
$zip->close();

$temp = sys_get_temp_dir() . '/tms-v17134-payload-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
okP17134(str_contains($fmService, "'text' =>") && str_contains($js, "kind==='text'") && str_contains($js, 'pre.textContent=text'), 'Payload: xem trước văn bản chưa đúng loại/escape.');
okP17134(!str_contains($js, "else { el=document.createElement('img')"), 'Payload: JS vẫn chèn img mặc định cho mọi preview.');
okP17134(str_contains($filesView, 'data-preview-kind') && str_contains($filesView, 'id="preview-edit"') && str_contains($filesView, 'id="preview-download"'), 'Payload: hộp thoại xem trước thiếu loại/nút Sửa/Tải xuống.');
okP17134(str_contains($css, '.preview-text') && str_contains($css, '.preview-actions'), 'Payload: thiếu CSS xem trước văn bản/điện thoại.');
$target = $home . '/tms-os';
$oldHome = getenv('HOME');
try {
    @mkdir($target, 0700, true);
    $base = new ZipArchive();
    okP17134($base->open($baseZip) === true && $base->extractTo($target), 'Không giải nén được payload V17.1.39.');
    $base->close();
    @mkdir($target . '/storage', 0700, true);
    file_put_contents($target . '/storage/persistent.txt', 'storage-must-survive');
    $cloudflareDir = $home . '/.tms-os/cloudflare-hosting';
    @mkdir($cloudflareDir, 0700, true);
    file_put_contents($cloudflareDir . '/config.json', "{\"tunnel_id\":\"unchanged\"}\n");
    $updates = $home . '/.tms-os/updates';
    @mkdir($updates, 0700, true);
    $staged = $updates . '/tms-update-v17.1.40.zip';
    okP17134(copy($zipFile, $staged), 'Không thể stage ZIP V17.1.40.');
    putenv('HOME=' . $home);
    putenv('TMS_UPDATE_SKIP_RESTART=1');
    require $target . '/app/Services/UpdateService.php';
    $updater = new UpdateService();
    $result = $updater->apply(basename($staged));
    okP17134(!empty($result['ok']) && $updater->currentVersion() === 'V17.1.40', 'UpdateService không áp dụng được V17.1.40.');
    okP17134((string)file_get_contents($target . '/storage/persistent.txt') === 'storage-must-survive', 'Update đã thay đổi storage.');
    okP17134((string)file_get_contents($cloudflareDir . '/config.json') === "{\"tunnel_id\":\"unchanged\"}\n", 'Update đã thay đổi cấu hình Cloudflare.');
    $guardianAfter = (string)file_get_contents($target . '/scripts/tms-guardian.sh');
    okP17134(str_contains($guardianAfter, 'nohup bash "$0" daemon'), 'Source sau nâng cấp: Guardian chưa tự khởi động qua bash.');
    okP17134(!str_contains($guardianAfter, 'nohup "$0"'), 'Source sau nâng cấp: Guardian vẫn thực thi trực tiếp "$0".');
} finally {
    putenv('HOME' . ($oldHome === false ? '' : '=' . $oldHome));
    putenv('TMS_UPDATE_SKIP_RESTART');
    removeP17134($temp);
}

echo "PASS: mô phỏng V17.1.39 → V17.1.40 bảo toàn storage/Cloudflare, giao diện Atmosphere + dial + hết thừa chữ V trong ZIP.\n";
