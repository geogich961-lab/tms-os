<?php
declare(strict_types=1);
/**
 * V17.1.36: vá gốc rễ phụ thuộc khi cập nhật PHP (sự cố thật 01/01/2027:
 * chỉ nâng php/php-* --only-upgrade, PHP 8.5.14 thiếu libssl.so.4 rồi
 * libicuio.so.79, panel chết; khôi phục bằng apt-get upgrade 98 gói).
 * Worker phải kéo cả cây phụ thuộc, kiểm tra thiếu thư viện trước khi
 * restart engine, tự bổ sung phụ thuộc, bổ sung vẫn hỏng mới quay lại.
 */
$root = dirname(__DIR__);
$fail = static function (string $m): void { fwrite(STDERR, "FAIL: $m\n"); exit(1); };
$check = static function (bool $c, string $m) use ($fail): void { if (!$c) $fail($m); };

$tmp = sys_get_temp_dir() . '/tms-v2136-' . bin2hex(random_bytes(4));
$home = $tmp . '/home'; $bin = $tmp . '/bin'; $fakeRoot = $tmp . '/tms-os';
foreach ([$home . '/.tms-os/config', $home . '/logs/services', $bin, $fakeRoot . '/scripts'] as $d) mkdir($d, 0700, true);
file_put_contents($home . '/.tms-os/config/php-manager.json', '{"auto_update":true}');
file_put_contents($fakeRoot . '/scripts/tms-php-engine.sh', "#!/bin/bash\necho restarted >> \"$home/engine.log\"\n");
file_put_contents($fakeRoot . '/scripts/tms-php-pool.sh', "#!/bin/bash\nexit 0\n");

// Trạng thái kho giả: installed/candidate/health(ok|missing|bad)/mode(fixable|unfixable)/installs
file_put_contents($tmp . '/pkg-state', "installed=8.5.1-1\ncandidate=8.5.14-2\nhealth=ok\nmode=fixable\ninstalls=0\n");
$stub = static function (string $name, string $body) use ($bin): void {
    file_put_contents($bin . '/' . $name, "#!/bin/bash\n" . $body);
    chmod($bin . '/' . $name, 0755);
};
$stub('apt-cache', 'state=$(cat "' . $tmp . '/pkg-state"); installed=$(echo "$state"|sed -n s/installed=//p); candidate=$(echo "$state"|sed -n s/candidate=//p); printf "php:\n  Installed: %s\n  Candidate: %s\n" "$installed" "$candidate"');
// Lần cài php đầu tiên: lên bản mới nhưng thiếu thư viện (health=missing).
// Lần cài bổ sung phụ thuộc tiếp theo: mode=fixable thì khỏe, unfixable thì vẫn thiếu.
// Rollback --allow-downgrades: về bản cũ khỏe.
$stub('apt-get', '
echo "apt-get $*" >> "' . $tmp . '/apt.log"
S="' . $tmp . '/pkg-state"
case "$*" in
  *--allow-downgrades*) sed -i "s/^installed=.*/installed=8.5.1-1/;s/^health=.*/health=ok/" "$S" ;;
  *"install -f"*) : ;;
  *install*php*)
    n=$(sed -n s/installs=//p "$S"); n=$((n+1)); sed -i "s/^installs=.*/installs=$n/" "$S"
    if [ "$n" -eq 1 ]; then sed -i "s/^installed=.*/installed=8.5.14-2/;s/^health=.*/health=missing/" "$S";
    elif grep -q "^mode=fixable" "$S"; then sed -i "s/^health=.*/health=ok/" "$S"; fi ;;
esac
exit 0');
$stub('dpkg-query', 'printf "php install ok installed\nphp-curl install ok installed\n"');
$stub('dpkg', 'exit 0');
$stub('php', 'if grep -q "^health=ok" "' . $tmp . '/pkg-state"; then echo "PHP 8.5.14"; exit 0; fi; echo "CANNOT LINK EXECUTABLE \\"php\\": library \\"libssl.so.4\\" not found" >&2; exit 127');
$stub('curl', 'grep -q "^health=ok" "' . $tmp . '/pkg-state" && printf 200 || printf 502');

$runWorker = static function (string $args) use ($root, $home, $bin, $fakeRoot, $tmp): array {
    $cmd = 'HOME=' . escapeshellarg($home) . ' PREFIX=' . escapeshellarg($tmp . '/usr')
        . ' TMS_ROOT=' . escapeshellarg($fakeRoot) . ' TMS_PHP_HEALTH_SLEEP=0'
        . ' PATH=' . escapeshellarg($bin) . ':$PATH bash ' . escapeshellarg($root . '/scripts/tms-php-update-worker.sh') . ' ' . $args . ' 2>&1';
    exec($cmd, $out, $code);
    return [implode("\n", $out), $code];
};
$state = static fn(): array => json_decode((string)@file_get_contents($home . '/.tms-os/config/php-update-state.json'), true) ?: [];
$log = static fn(): string => (string)@file_get_contents($home . '/logs/services/php-manager.log');

// 1. PHP mới thiếu libssl.so.4 -> worker tự bổ sung phụ thuộc -> success.
[, $code] = $runWorker('run');
$apt = (string)file_get_contents($tmp . '/apt.log');
$check($code === 0 && ($state()['status'] ?? '') === 'success', 'Thiếu thư viện bổ sung được phải success.');
$check(!str_contains($apt, '--only-upgrade'), 'Worker không được dùng --only-upgrade (gốc rễ sự cố).');
$check(substr_count($apt, 'install -y') >= 2, 'Phải có vòng cài bổ sung phụ thuộc sau lần cài đầu.');
$check(str_contains($apt, 'install -f'), 'Bổ sung phụ thuộc phải kèm apt-get install -f.');
$check(str_contains($log(), 'libssl.so.4'), 'Nhật ký phải ghi rõ thư viện thiếu.');
$check(str_contains($log(), 'Đã bổ sung đủ phụ thuộc'), 'Nhật ký phải ghi bổ sung phụ thuộc thành công.');
$check(is_file($home . '/engine.log'), 'Bổ sung xong mới restart engine.');

// 2. Bổ sung vẫn hỏng -> quay lại bản cũ, không restart engine với PHP hỏng.
file_put_contents($tmp . '/pkg-state', "installed=8.5.1-1\ncandidate=8.5.14-2\nhealth=ok\nmode=unfixable\ninstalls=0\n");
file_put_contents($tmp . '/apt.log', '');
@unlink($home . '/engine.log');
[, $code] = $runWorker('run');
$apt = (string)file_get_contents($tmp . '/apt.log');
$check($code !== 0 && ($state()['status'] ?? '') === 'rolled_back', 'Bổ sung vẫn hỏng phải quay lại bản cũ.');
$check(str_contains($apt, '--allow-downgrades') && str_contains($apt, 'php=8.5.1-1'), 'Rollback phải đúng phiên bản gói cũ.');
$check(str_contains($log(), 'vẫn không chạy được sau 2 vòng bổ sung phụ thuộc'), 'Nhật ký phải ghi rõ bổ sung 2 vòng vẫn hỏng.');

// 3. Mã nguồn worker + hướng dẫn khôi phục.
$worker = (string)file_get_contents($root . '/scripts/tms-php-update-worker.sh');
foreach (['missing_libraries', 'ensure_php_dependencies', 'libssl.so.4', 'libicuio.so.79'] as $needle) {
    $check(str_contains($worker, $needle), "Worker thiếu: $needle");
}
$check(!str_contains($worker, 'apt-get install -y --only-upgrade'), 'Worker còn lệnh --only-upgrade.');
$view = (string)file_get_contents($root . '/app/Views/php/index.php');
$check(str_contains($view, 'apt-get upgrade -y') && str_contains($view, 'libssl.so.4'), 'Hướng dẫn khôi phục thiếu apt-get upgrade khi thiếu thư viện.');

// Version động: config >= V17.1.36 và service-worker khớp config (ghim cứng FAIL oan mỗi lần bump).
preg_match("/'build' => 'Platform V([0-9.]+)'/", (string)file_get_contents($root . '/config/app.php'), $vm);
$check(isset($vm[1]) && version_compare($vm[1], '17.1.36', '>='), 'Version config dưới V17.1.36.');
$check(str_contains((string)file_get_contents($root . '/public/service-worker.js'), 'tms-os-v' . ($vm[1] ?? '')), 'Service worker không khớp version config.');
echo "PASS v17_1_36_php_dependencies_test\n";
