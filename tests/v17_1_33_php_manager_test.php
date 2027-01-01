<?php
declare(strict_types=1);
/**
 * V17.1.33: quản lý PHP — phân loại bản vá/nhảy nhánh, kiểm tra kho gói giả
 * lập, cập nhật bản vá + quay lại khi sức khỏe không đạt, PHP đặt riêng
 * cấp cổng fastcgi riêng và sinh cấu hình nginx đúng cổng, danh mục legacy.
 */
$root = dirname(__DIR__);
$fail = static function (string $m): never { fwrite(STDERR, "FAIL: {$m}\n"); exit(1); };
$check = static function (bool $ok, string $m) use ($fail): void { if (!$ok) $fail($m); };

$home = sys_get_temp_dir() . '/tms-php-manager-' . bin2hex(random_bytes(4));
mkdir($home . '/.tms-os/php-versions/php74/bin', 0700, true);
mkdir($home . '/.tms-os/sites', 0700, true);
mkdir($home . '/websites', 0700, true);
putenv('HOME=' . $home);
putenv('PREFIX=' . $home . '/usr');
mkdir($home . '/usr/etc/nginx/sites-enabled', 0700, true);
// Binary PHP 7.4 giả để kiểm chứng nhận diện + cấp cổng.
file_put_contents($home . '/.tms-os/php-versions/php74/bin/php-fpm', "#!/bin/sh\necho 'PHP 7.4.33 (fpm-fcgi)'\n");
chmod($home . '/.tms-os/php-versions/php74/bin/php-fpm', 0700);

require $root . '/app/Core/helpers.php';
require $root . '/app/Core/CommandRunner.php';
require $root . '/app/Services/CronJobService.php';
require $root . '/app/Services/PhpManagerService.php';
require $root . '/app/Services/WebsiteHealthService.php';
require $root . '/app/Services/WebsiteMetadataService.php';
require $root . '/app/Services/WebsiteService.php';

// Phân loại cập nhật.
$check(PhpManagerService::classifyUpdate('8.5.1', '8.5.14-1') === 'patch', '8.5.1 -> 8.5.14 phải là bản vá.');
$check(PhpManagerService::classifyUpdate('8.5.14', '8.6.0') === 'branch', '8.5 -> 8.6 phải là nhảy nhánh.');
$check(PhpManagerService::classifyUpdate('8.5.14', '9.0.0') === 'branch', '8.5 -> 9.0 phải là nhảy nhánh.');
$check(PhpManagerService::classifyUpdate('8.5.14', '8.5.14') === 'none', 'Cùng phiên bản phải là none.');
$check(PhpManagerService::classifyUpdate('8.5.14', '8.5.1') === 'downgrade', 'Thấp hơn phải là downgrade.');

// Phân tích apt-cache policy.
$parsed = PhpManagerService::parseAptPolicy("php:\n  Installed: 8.5.1-1\n  Candidate: 8.5.14-1\n  Version table:\n *** 8.5.14-1 500\n        500 https://packages.termux.dev stable/main aarch64 Packages\n     8.5.1-1 100\n");
$check($parsed['installed'] === '8.5.1-1' && $parsed['candidate'] === '8.5.14-1', 'Parse apt policy sai.');
$check(in_array('8.5.1-1', $parsed['versions'], true), 'Parse apt policy thiếu danh sách phiên bản cũ.');

// Runner giả lập kho gói: candidate bản vá theo PHP_VERSION hiện tại.
$parts = PhpManagerService::versionParts(PHP_VERSION);
$candidate = $parts[0] . '.' . $parts[1] . '.' . ($parts[2] + 1) . '-1';
$calls = [];
$runner = static function (array $cmd, int $timeout) use (&$calls, $candidate): array {
    $calls[] = implode(' ', $cmd);
    $joined = implode(' ', $cmd);
    if (str_contains($joined, 'apt-cache policy php')) {
        return ['out' => "php:\n  Installed: " . PHP_VERSION . "-1\n  Candidate: {$candidate}\n", 'code' => 0];
    }
    if (str_contains($joined, 'dpkg-query')) {
        return ['out' => "php install ok installed\nphp-gd install ok installed\nphp-zip install ok installed\n", 'code' => 0];
    }
    if (str_contains($joined, 'php-fpm -v') || str_contains($joined, "php-fpm' -v")) {
        return ['out' => "PHP 7.4.33 (fpm-fcgi)\n", 'code' => 0];
    }
    return ['out' => '', 'code' => 0];
};
$healthy = true;
$manager = new PhpManagerService($runner, static function () use (&$healthy): bool { return $healthy; });

$checkResult = $manager->checkForUpdate(false);
$check($checkResult['update_kind'] === 'patch', 'Kiểm tra kho gói giả lập phải thấy bản vá.');
$update = $manager->runUpdate(false);
$check($update['ok'] === true, 'Cập nhật bản vá giả lập phải thành công: ' . $update['message']);
$installCall = implode("\n", $calls);
$check(str_contains($installCall, 'apt-get install -y --only-upgrade php php-gd php-zip'), 'Cập nhật phải nâng cả php + extension cùng ABI.');
$check(glob($home . '/.tms-os/backups/php-*/packages.json') !== [], 'Cập nhật phải sao lưu cấu hình/gói trước.');

// Sức khỏe không đạt -> quay lại bản cũ.
$healthy = false;
$calls = [];
$rollback = $manager->runUpdate(false);
$check($rollback['ok'] === false && !empty($rollback['rolled_back']), 'Sức khỏe không đạt phải quay lại bản cũ.');
$check(str_contains(implode("\n", $calls), '--allow-downgrades'), 'Quay lại phải cài đúng phiên bản gói cũ.');
$healthy = true;

// Nhảy nhánh: vòng tự động không bao giờ tự chạy.
$branchRunner = static function (array $cmd, int $timeout): array {
    $joined = implode(' ', $cmd);
    if (str_contains($joined, 'apt-cache policy php')) {
        return ['out' => "php:\n  Installed: " . PHP_VERSION . "-1\n  Candidate: 99.0.0-1\n", 'code' => 0];
    }
    return ['out' => '', 'code' => 0];
};
$branchManager = new PhpManagerService($branchRunner, static fn(): bool => true);
$branch = $branchManager->runUpdate(false);
$check($branch['ok'] === false && !empty($branch['needs_confirmation']), 'Nhảy nhánh phải chờ xác nhận tay.');

// Đa phiên bản đặt riêng: cổng riêng + nginx đúng cổng.
$versions = $manager->versions();
$check(count($versions) === 2 && $versions[1]['id'] === 'php74' && $versions[1]['port'] === 9010, 'PHP 7.4 đặt riêng phải được cấp cổng 9010.');
$check($versions[1]['version'] === '7.4.33', 'Nhận diện phiên bản PHP đặt riêng sai.');
$check($manager->portForVersion('system') === 9000, 'PHP hệ thống phải ở cổng 9000.');

$sites = new WebsiteService();
$build = new ReflectionMethod($sites, 'buildConfig');
$build->setAccessible(true);
$legacyConfig = $build->invoke($sites, 'oldsite', 8085, $home . '/websites/oldsite/public', 'php74');
$check(str_contains($legacyConfig, 'fastcgi_pass 127.0.0.1:9010;'), 'Website legacy phải trỏ fastcgi cổng PHP riêng 9010.');
$systemConfig = $build->invoke($sites, 'newsite', 8086, $home . '/websites/newsite/public', 'system');
$check(str_contains($systemConfig, 'fastcgi_pass 127.0.0.1:9000;'), 'Website mặc định phải trỏ PHP hệ thống 9000.');

// Danh mục legacy: 7.4 có nguồn, 8.0-8.4 ghi rõ chưa có nguồn.
$catalog = $manager->legacyCatalog();
$byId = [];
foreach ($catalog as $item) $byId[$item['id']] = $item;
$check($byId['php74']['available'] === true && $byId['php74']['installed'] === true, 'Danh mục legacy: 7.4 phải khả dụng.');
foreach (['php80', 'php81', 'php82', 'php83', 'php84'] as $id) {
    $check($byId[$id]['available'] === false, 'Danh mục legacy: ' . $id . ' phải ghi chưa có nguồn cài song song.');
}

// Gỡ bản riêng bị chặn khi website còn dùng.
file_put_contents($home . '/.tms-os/sites/oldsite.json', json_encode(['name' => 'oldsite', 'php_version' => 'php74']));
$remove = $manager->removeLegacy('php74');
$check($remove['ok'] === false && str_contains($remove['message'], 'oldsite'), 'Gỡ PHP riêng phải bị chặn khi website còn dùng.');
$check($manager->removeLegacy('system')['ok'] === false, 'Không được gỡ PHP hệ thống.');

// Route + trang + bump version.
$routes = (string)file_get_contents($root . '/routes/web.php');
foreach (['/php', '/php/check', '/php/update', '/php/auto-update', '/php/install-legacy', '/php/remove-legacy', '/websites/php-version'] as $route) {
    $check(str_contains($routes, "'" . $route . "'"), 'Thiếu route ' . $route);
}
$check(str_contains((string)file_get_contents($root . '/config/app.php'), 'Platform V17.1.33'), 'Chưa bump V17.1.33.');
$check(str_contains((string)file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.33'), 'Service worker chưa bump V17.1.33.');
$view = (string)file_get_contents($root . '/app/Views/php/index.php');
$check(str_contains($view, 'Quản lý PHP') && str_contains($view, 'website legacy'), 'Trang Quản lý PHP thiếu nội dung chính.');

echo "PASS: V17.1.33 quản lý PHP (bản vá/nhảy nhánh, cập nhật + quay lại giả lập, PHP 7.4 đặt riêng cổng 9010, nginx đúng cổng, danh mục legacy).\n";
