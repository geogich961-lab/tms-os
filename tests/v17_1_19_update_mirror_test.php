<?php
declare(strict_types=1);
// V17.1.19: không giết mù theo pidfile + kênh cập nhật dự phòng CDN.
$root = dirname(__DIR__);
function ok19(bool $v, string $m): void { if (!$v) { fwrite(STDERR, "FAIL: $m\n"); exit(1); } }
$engine = (string)file_get_contents($root . '/scripts/tms-php-engine.sh');
ok19(str_contains($engine, 'pidfile_engine_pid'), 'PHP engine thiếu xác minh cmdline trước khi tắt theo pidfile.');
ok19(!str_contains($engine, 'kill -TERM "$(cat "$PID"'), 'PHP engine còn giết mù theo pidfile (TERM).');
ok19(!str_contains($engine, 'kill -9 "$(cat "$PID"'), 'PHP engine còn giết mù theo pidfile (KILL).');
ok19(str_contains($engine, '/proc/$p/cmdline'), 'Xác minh pidfile chưa đọc cmdline thật.');
$update = (string)file_get_contents($root . '/app/Services/UpdateService.php');
foreach (['latestReleaseFromCdnMirror', 'cdnMirrorUrls', 'update-mirror', 'data.jsdelivr.com', 'fastly.jsdelivr.net', 'cdn.statically.io'] as $needle) {
    ok19(str_contains($update, $needle), "UpdateService thiếu kênh gương CDN: $needle");
}
$workflow = (string)file_get_contents($root . '/.github/workflows/release-auto.yml');
ok19(str_contains($workflow, 'update-mirror'), 'Workflow phát hành chưa đẩy gói lên nhánh gương update-mirror.');
ok19(str_contains($workflow, 'Publish CDN update mirror'), 'Workflow thiếu bước Publish CDN update mirror.');
echo "PASS: V17.1.19 không giết mù theo pidfile, kênh cập nhật dự phòng CDN có trong UpdateService và workflow phát hành.\n";
