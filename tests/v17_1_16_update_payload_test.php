<?php
declare(strict_types=1);

function failP17116(string $message): never { fwrite(STDERR, "FAIL: {$message}\n"); exit(1); }
function okP17116(bool $value, string $message): void { if (!$value) failP17116($message); }
function removeP17116(string $path): void
{
    if (is_dir($path) && !is_link($path)) {
        foreach (scandir($path) ?: [] as $item) if ($item !== '.' && $item !== '..') removeP17116($path . '/' . $item);
        @rmdir($path);
        return;
    }
    @unlink($path);
}

$root = realpath(dirname(__DIR__));
$baseZip = $root . '/.build/v17.1.15/release/TMS_OS_LATEST.zip';
$zipFile = $root . '/.build/v17.1.16/release/TMS_OS_LATEST.zip';
$metaFile = $root . '/.build/v17.1.16/release/RELEASE.json';
if (!is_file($baseZip)) {
    $baseBuild = dirname(dirname($baseZip));
    $basePayload = $baseBuild . '/payload';
    @mkdir($basePayload, 0700, true);
    @mkdir(dirname($baseZip), 0700, true);
    exec('git -C ' . escapeshellarg($root) . ' archive v17.1.15 -- app config public routes scripts | tar -x -C ' . escapeshellarg($basePayload), $output, $code);
    okP17116($code === 0, 'Không dựng được source V17.1.15 từ tag phát hành.');
    @unlink($basePayload . '/scripts/verify-uci-payload.sh');
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/make_payload_zip.php') . ' ' . escapeshellarg($basePayload) . ' ' . escapeshellarg($baseZip), $output, $code);
    okP17116($code === 0 && is_file($baseZip), 'Không dựng được payload V17.1.15 để mô phỏng nâng cấp.');
}
okP17116(is_file($zipFile) && is_file($metaFile), 'Thiếu artifact V17.1.16.');
$meta = json_decode((string)file_get_contents($metaFile), true);
okP17116(($meta['version'] ?? '') === '17.1.16', 'Sai version metadata.');
okP17116(($meta['channel'] ?? '') === 'stable', 'V17.1.16 phải thuộc kênh stable.');
okP17116(hash_file('sha256', $zipFile) === ($meta['checksum_sha256'] ?? ''), 'Sai checksum.');

$zip = new ZipArchive();
okP17116($zip->open($zipFile) === true, 'Không mở ZIP.');
foreach (['config/app.php', 'public/index.php', 'public/service-worker.js', 'scripts/tms-guardian.sh', 'scripts/install.sh'] as $name) {
    okP17116($zip->locateName($name) !== false, 'Thiếu ' . $name);
}

$guardian = (string)$zip->getFromName('scripts/tms-guardian.sh');
okP17116(str_contains($guardian, 'nohup bash "$0" daemon'), 'Payload: Guardian chưa tự khởi động daemon qua bash.');
okP17116(str_contains($guardian, 'bash "$0" stop') && str_contains($guardian, 'bash "$0" start'), 'Payload: Guardian restart chưa tự gọi qua bash.');
okP17116(!str_contains($guardian, 'nohup "$0"'), 'Payload: Guardian vẫn thực thi trực tiếp "$0" khi start.');
okP17116(!str_contains($guardian, 'restart) "$0"'), 'Payload: Guardian vẫn thực thi trực tiếp "$0" khi restart.');
okP17116(!str_contains($guardian, "\r\n"), 'Payload: tms-guardian.sh chứa CRLF, bash trên Termux sẽ vỡ.');

$app = (string)$zip->getFromName('config/app.php');
okP17116(str_contains($app, 'Platform V17.1.16'), 'Payload chưa bump V17.1.16.');
okP17116(str_contains($app, "'channel' => 'stable'"), 'Payload V17.1.16 phải thuộc kênh stable.');
$sw = (string)$zip->getFromName('public/service-worker.js');
okP17116(str_contains($sw, 'tms-os-v17.1.16'), 'Service worker chưa bump V17.1.16.');
$zip->close();

$temp = sys_get_temp_dir() . '/tms-v17116-payload-' . bin2hex(random_bytes(5));
$home = $temp . '/home';
$target = $home . '/tms-os';
$oldHome = getenv('HOME');
try {
    @mkdir($target, 0700, true);
    $base = new ZipArchive();
    okP17116($base->open($baseZip) === true && $base->extractTo($target), 'Không giải nén được payload V17.1.15.');
    $base->close();
    @mkdir($target . '/storage', 0700, true);
    file_put_contents($target . '/storage/persistent.txt', 'storage-must-survive');
    $cloudflareDir = $home . '/.tms-os/cloudflare-hosting';
    @mkdir($cloudflareDir, 0700, true);
    file_put_contents($cloudflareDir . '/config.json', "{\"tunnel_id\":\"unchanged\"}\n");
    $updates = $home . '/.tms-os/updates';
    @mkdir($updates, 0700, true);
    $staged = $updates . '/tms-update-v17.1.16.zip';
    okP17116(copy($zipFile, $staged), 'Không thể stage ZIP V17.1.16.');
    putenv('HOME=' . $home);
    putenv('TMS_UPDATE_SKIP_RESTART=1');
    require $target . '/app/Services/UpdateService.php';
    $updater = new UpdateService();
    $result = $updater->apply(basename($staged));
    okP17116(!empty($result['ok']) && $updater->currentVersion() === 'V17.1.16', 'UpdateService không áp dụng được V17.1.16.');
    okP17116((string)file_get_contents($target . '/storage/persistent.txt') === 'storage-must-survive', 'Update đã thay đổi storage.');
    okP17116((string)file_get_contents($cloudflareDir . '/config.json') === "{\"tunnel_id\":\"unchanged\"}\n", 'Update đã thay đổi cấu hình Cloudflare.');
    $guardianAfter = (string)file_get_contents($target . '/scripts/tms-guardian.sh');
    okP17116(str_contains($guardianAfter, 'nohup bash "$0" daemon'), 'Source sau nâng cấp: Guardian chưa tự khởi động qua bash.');
    okP17116(!str_contains($guardianAfter, 'nohup "$0"'), 'Source sau nâng cấp: Guardian vẫn thực thi trực tiếp "$0".');
} finally {
    putenv('HOME' . ($oldHome === false ? '' : '=' . $oldHome));
    putenv('TMS_UPDATE_SKIP_RESTART');
    removeP17116($temp);
}

echo "PASS: V17.1.15 → V17.1.16 bảo toàn storage/Cloudflare và Guardian tự khởi động qua bash, không phụ thuộc quyền thực thi.
";
