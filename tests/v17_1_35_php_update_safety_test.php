<?php
declare(strict_types=1);
/**
 * V17.1.35: cập nhật PHP an toàn sau sự cố 01/01/2027 (panel chết hẳn khi
 * bấm Cập nhật PHP 8.5.1 -> 8.5.14-2, Telegram /restart không xử lý được).
 * Worker bash độc lập với kho gói giả lập: thành công, hỏng tự quay lại,
 * nhảy nhánh chờ xác nhận, Guardian hoãn repair khi worker đang chạy và
 * bật lại engine khi tiến trình PHP chết.
 */
$root = dirname(__DIR__);
$fail = static function (string $m): void { fwrite(STDERR, "FAIL: $m\n"); exit(1); };
$check = static function (bool $c, string $m) use ($fail): void { if (!$c) $fail($m); };

$tmp = sys_get_temp_dir() . '/tms-v2135-' . bin2hex(random_bytes(4));
$home = $tmp . '/home'; $bin = $tmp . '/bin'; $fakeRoot = $tmp . '/tms-os';
foreach ([$home . '/.tms-os/config', $home . '/logs/services', $bin, $fakeRoot . '/scripts'] as $d) mkdir($d, 0700, true);
file_put_contents($home . '/.tms-os/config/php-manager.json', '{"auto_update":true}');

// Engine giả: restart ghi dấu, health đọc dấu + cờ khỏe.
file_put_contents($fakeRoot . '/scripts/tms-php-engine.sh', "#!/bin/bash\necho restarted >> \"$home/engine.log\"\n");
file_put_contents($fakeRoot . '/scripts/tms-php-pool.sh', "#!/bin/bash\nexit 0\n");

// Kho gói giả lập qua PATH: trạng thái ở $tmp/pkg-state (installed/candidate/health)
file_put_contents($tmp . '/pkg-state', "installed=8.5.1-1\ncandidate=8.5.14-2\nhealth=ok\n");
$stub = static function (string $name, string $body) use ($bin): void {
    file_put_contents($bin . '/' . $name, "#!/bin/bash\n" . $body);
    chmod($bin . '/' . $name, 0755);
};
$stub('apt-cache', 'state=$(cat "' . $tmp . '/pkg-state"); installed=$(echo "$state"|sed -n s/installed=//p); candidate=$(echo "$state"|sed -n s/candidate=//p); printf "php:\n  Installed: %s\n  Candidate: %s\n" "$installed" "$candidate"');
$stub('apt-get', 'echo "apt-get $*" >> "' . $tmp . '/apt.log"; case "$*" in *--allow-downgrades*) sed -i "s/^installed=.*/installed=8.5.1-1/;s/^health=.*/health=ok/" "' . $tmp . '/pkg-state";; *install*php*) sed -i "s/^installed=.*/installed=8.5.14-2/" "' . $tmp . '/pkg-state";; esac; exit 0');
$stub('dpkg-query', 'printf "php install ok installed\nphp-curl install ok installed\n"');
$stub('dpkg', 'exit 0');
$stub('php', 'grep -q "^health=ok" "' . $tmp . '/pkg-state" && { echo "PHP 8.5.14"; exit 0; }; echo "php: error while loading shared libraries" >&2; exit 127');
$stub('curl', 'grep -q "^health=ok" "' . $tmp . '/pkg-state" && printf 200 || printf 502');

$runWorker = static function (string $args) use ($root, $home, $bin, $fakeRoot, $tmp): array {
    $cmd = 'HOME=' . escapeshellarg($home) . ' PREFIX=' . escapeshellarg($tmp . '/usr')
        . ' TMS_ROOT=' . escapeshellarg($fakeRoot) . ' TMS_PHP_HEALTH_SLEEP=0'
        . ' PATH=' . escapeshellarg($bin) . ':$PATH bash ' . escapeshellarg($root . '/scripts/tms-php-update-worker.sh') . ' ' . $args . ' 2>&1';
    exec($cmd, $out, $code);
    return [implode("\n", $out), $code];
};
$state = static fn(): array => json_decode((string)@file_get_contents($home . '/.tms-os/config/php-update-state.json'), true) ?: [];

// 1. Cập nhật bản vá thành công.
[, $code] = $runWorker('run');
$check($code === 0 && ($state()['status'] ?? '') === 'success', 'Cập nhật bản vá khỏe phải success.');
$check(!str_contains((string)file_get_contents($tmp . '/apt.log'), '--only-upgrade'), 'Worker không được --only-upgrade (V17.1.36 kéo cả phụ thuộc).');
$check(is_file($home . '/engine.log'), 'Worker phải restart engine bằng bash.');
$check(!is_file($home . '/.tms-os/external-update.lock'), 'Xong việc phải gỡ maintenance lock.');

// 2. Bản mới hỏng (health=bad sau upgrade) -> tự quay lại bản cũ.
file_put_contents($tmp . '/pkg-state', "installed=8.5.1-1\ncandidate=8.5.14-2\nhealth=bad\n");
file_put_contents($tmp . '/apt.log', '');
[, $code] = $runWorker('run');
$check($code !== 0 && ($state()['status'] ?? '') === 'rolled_back', 'Bản mới hỏng phải tự quay lại (rolled_back).');
$check(str_contains((string)file_get_contents($tmp . '/apt.log'), '--allow-downgrades'), 'Rollback phải apt --allow-downgrades trong worker bash.');
$check(str_contains((string)file_get_contents($tmp . '/apt.log'), 'php=8.5.1-1'), 'Rollback phải đúng phiên bản gói cũ.');

// 3. Nhảy nhánh không xác nhận -> chờ, không apt cài.
file_put_contents($tmp . '/pkg-state', "installed=8.5.14-2\ncandidate=8.6.0-1\nhealth=ok\n");
file_put_contents($tmp . '/apt.log', '');
$runWorker('auto');
$check(($state()['status'] ?? '') === 'needs_confirmation', 'Tự động gặp nhảy nhánh phải chờ xác nhận.');
$check(!str_contains((string)file_get_contents($tmp . '/apt.log'), 'install -y'), 'Nhảy nhánh chưa xác nhận không được cài.');

// 4. Service chỉ phóng worker tách rời, không apt/restart trong request.
$svc = (string)file_get_contents($root . '/app/Services/PhpManagerService.php');
$check(str_contains($svc, 'tms-php-update-worker.sh') && str_contains($svc, 'nohup'), 'runUpdate phải phóng worker nohup tách rời.');
$check(!str_contains($svc, "'--only-upgrade'") && !str_contains($svc, 'restartPhpEngine'), 'Service không còn apt/restart đồng bộ trong request.');
$check(str_contains($svc, "tms-php-update-worker.sh auto"), 'Cron tự động phải gọi worker bash, không gọi PHP.');

// 5. Guardian: hoãn khi worker chạy + bật lại engine chết.
$guardian = (string)file_get_contents($root . '/scripts/tms-guardian.sh');
$check(str_contains($guardian, 'php_update_active') && str_contains($guardian, 'php-update-state.json'), 'Guardian phải nhận diện worker đang cập nhật.');
$check(str_contains($guardian, 'php_engine_running') && str_contains($guardian, 'Không thấy tiến trình PHP engine'), 'Guardian phải bật lại engine khi tiến trình chết.');

// 6. Hướng dẫn khôi phục thủ công trong trang Quản lý PHP.
$view = (string)file_get_contents($root . '/app/Views/php/index.php');
foreach (['Khôi phục thủ công', 'dpkg --configure -a', 'tms-php-engine.sh restart', '--allow-downgrades'] as $needle) {
    $check(str_contains($view, $needle), "Trang Quản lý PHP thiếu hướng dẫn: $needle");
}

$check(str_contains((string)file_get_contents($root . '/config/app.php'), 'Platform V17.1.39'), 'Chưa bump V17.1.36.');
$check(str_contains((string)file_get_contents($root . '/public/service-worker.js'), 'tms-os-v17.1.39'), 'Service worker chưa bump V17.1.36.');
echo "PASS v17_1_35_php_update_safety_test\n";
