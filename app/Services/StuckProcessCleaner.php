<?php
declare(strict_types=1);

/**
 * StuckProcessCleaner — dọn tiến trình Termux API bị treo (V17.1.15).
 *
 * Mỗi lần đo pin/nhiệt độ, termux-api sinh một tiến trình app_process
 * (TermuxApiReceiver). Bình thường nó tự kết thúc sau vài giây, nhưng thỉnh
 * thoảng bị treo vĩnh viễn: ngày 15/12/2026 điện thoại tích hơn chục tiến
 * trình như vậy từ nhiều ngày trước, mỗi tiến trình giữ ~17 MB RAM, cộng lại
 * hơn 150 MB và đẩy RAM chạm ngưỡng cảnh báo 90%.
 *
 * Bộ dọn quét /proc, chỉ giết tiến trình TermuxApiReceiver đã chạy quá
 * $minAgeSeconds (mặc định 120 giây — lâu hơn hẳn một lần gọi API bình
 * thường, nên không bao giờ đụng lần gọi đang diễn ra). Không dùng shell
 * pattern nên không có nguy cơ tự trúng tiến trình của chính mình; vẫn loại
 * trừ PID của tiến trình hiện tại và tiến trình cha cho chắc chắn.
 */
final class StuckProcessCleaner
{
    /** @var callable(int):bool */
    private $killer;

    /**
     * @param string $procDir Thư mục /proc (test truyền cây giả lập).
     * @param null|callable(int):bool $killer Hàm giết theo PID (test stub).
     */
    public function __construct(
        private string $procDir = '/proc',
        ?callable $killer = null,
        private int $minAgeSeconds = 120,
    ) {
        $this->killer = $killer ?? static function (int $pid): bool {
            if (function_exists('posix_kill')) {
                return @posix_kill($pid, 15); // SIGTERM
            }
            $result = CommandRunner::proc(['kill', '-TERM', (string)$pid], 5);
            return $result['code'] === 0;
        };
    }

    /** RAM khả dụng (MB) đọc từ meminfo; null nếu không đọc được. */
    public function availableRamMb(): ?int
    {
        $meminfo = @file_get_contents($this->procDir . '/meminfo');
        if (is_string($meminfo) && preg_match('/MemAvailable:\s+(\d+) kB/', $meminfo, $m)) {
            return (int)round((int)$m[1] / 1024);
        }
        return null;
    }

    /**
     * Quét và giết tiến trình Termux API treo quá lâu.
     *
     * @return array{killed:int,pids:int[],avail_before_mb:?int,avail_after_mb:?int}
     */
    public function clean(?int $now = null): array
    {
        $now ??= time();
        $before = $this->availableRamMb();
        $bootTime = $this->bootTime();
        $ownPid = function_exists('getmypid') ? (int)getmypid() : 0;
        $parentPid = function_exists('posix_getppid') ? (int)posix_getppid() : 0;

        $killed = [];
        if ($bootTime !== null) {
            foreach ((array)@scandir($this->procDir) as $entry) {
                if (!ctype_digit((string)$entry)) {
                    continue;
                }
                $pid = (int)$entry;
                if ($pid === $ownPid || $pid === $parentPid) {
                    continue;
                }
                $cmdline = @file_get_contents($this->procDir . '/' . $pid . '/cmdline');
                if (!is_string($cmdline) || !str_contains($cmdline, 'TermuxApiReceiver')) {
                    continue;
                }
                $age = $this->processAgeSeconds($pid, $bootTime, $now);
                if ($age === null || $age < $this->minAgeSeconds) {
                    continue;
                }
                if (($this->killer)($pid)) {
                    $killed[] = $pid;
                }
            }
        }

        return [
            'killed' => count($killed),
            'pids' => $killed,
            'avail_before_mb' => $before,
            'avail_after_mb' => $this->availableRamMb(),
        ];
    }

    /** Thời điểm boot (epoch) từ /proc/stat dòng btime. */
    private function bootTime(): ?int
    {
        $stat = @file_get_contents($this->procDir . '/stat');
        if (is_string($stat) && preg_match('/^btime\s+(\d+)$/m', $stat, $m)) {
            return (int)$m[1];
        }
        return null;
    }

    /**
     * Tuổi tiến trình (giây) từ starttime trong /proc/<pid>/stat.
     * starttime tính theo clock tick kể từ lúc boot; CLK_TCK trên
     * Linux/Android là 100. comm trong ngoặc đơn có thể chứa khoảng
     * trắng nên cắt từ dấu ')' cuối cùng: starttime là trường 22,
     * tức phần tử 19 của phần còn lại (bắt đầu từ trường 3 = state).
     */
    private function processAgeSeconds(int $pid, int $bootTime, int $now): ?int
    {
        $stat = @file_get_contents($this->procDir . '/' . $pid . '/stat');
        if (!is_string($stat)) {
            return null;
        }
        $close = strrpos($stat, ')');
        if ($close === false) {
            return null;
        }
        $fields = preg_split('/\s+/', trim(substr($stat, $close + 1)));
        if (!is_array($fields) || !isset($fields[19]) || !ctype_digit((string)$fields[19])) {
            return null;
        }
        $startedAt = $bootTime + (int)round((int)$fields[19] / 100);
        return $now - $startedAt;
    }
}
