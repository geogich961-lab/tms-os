<?php
declare(strict_types=1);

function failV17025(string $m): never { fwrite(STDERR, "FAIL: {$m}\n"); exit(1); }
function expectV17025(bool $ok, string $m): void { if (!$ok) failV17025($m); }

$root = realpath(dirname(__DIR__));
$guardian = (string)file_get_contents($root . '/scripts/tms-guardian.sh');
$config = require $root . '/config/app.php';
$sw = (string)file_get_contents($root . '/public/service-worker.js');

$build = preg_replace('/^Platform V/', '', (string)($config['build'] ?? ''));
expectV17025($build !== '' && version_compare($build, '17.0.25', '>='), 'Build phải giữ Guardian contract từ V17.0.25 trở lên.');
expectV17025(str_contains($sw, "const VERSION='tms-os-v{$build}';"), 'Service Worker phải khớp build hiện tại.');
expectV17025(str_contains($guardian, 'EXTERNAL_UPDATE_LOCK="$STATE/external-update.lock"'), 'Guardian phải có maintenance lock cho app ngoài.');
expectV17025(str_contains($guardian, 'maintenance_active'), 'Guardian phải kiểm tra maintenance window.');
expectV17025(str_contains($guardian, 'confirm_upstream_failure'), 'Guardian phải xác nhận lỗi upstream lần hai trước khi repair.');
expectV17025(str_contains($guardian, 'sleep 2'), 'Guardian cần debounce lỗi upstream thoáng qua.');
expectV17025(str_contains($guardian, 'tms-php-engine.sh" restart'), 'Guardian vẫn phải tự phục hồi PHP khi lỗi thật kéo dài.');
expectV17025(!str_contains($guardian, 'nginx -s reload'), 'Repair PHP tự động không được reload Nginx.');
expectV17025(str_contains($guardian, 'Nginx/Tunnel không bị restart'), 'Thiếu contract cô lập Nginx/Tunnel.');
// Hồi quy sự cố 26/12/2026: gói cập nhật giải nén làm mất quyền thực thi,
// Guardian tự gọi trực tiếp "$0" nên nohup chết Permission denied, watchdog
// thử khởi động lại mỗi phút đều thất bại. Mọi lần tự gọi phải qua bash.
expectV17025(str_contains($guardian, 'nohup bash "$0" daemon'), 'Guardian phải tự khởi động daemon qua bash, không phụ thuộc quyền thực thi.');
expectV17025(str_contains($guardian, 'bash "$0" stop') && str_contains($guardian, 'bash "$0" start'), 'Guardian restart phải tự gọi qua bash.');
expectV17025(!str_contains($guardian, 'nohup "$0"'), 'Guardian không được thực thi trực tiếp "$0" khi start.');
expectV17025(!str_contains($guardian, 'restart) "$0"'), 'Guardian không được thực thi trực tiếp "$0" khi restart.');
// Kèm theo: daemon phải chết ngay khi nhận TERM lúc đang sleep, nếu không
// restart sinh daemon mới chết vì flock còn bị daemon cũ giữ.
expectV17025(str_contains($guardian, 'sleep "$INTERVAL" 9>&- & wait $!'), 'Guardian daemon phải sleep nền (đóng fd flock) + wait để trap TERM chạy ngay và không giữ khóa sau khi thoát.');

echo "PASS: V17.0.25 Guardian debounce lỗi thoáng qua và không kéo sập dịch vụ dùng chung khi app ngoài update.\n";
