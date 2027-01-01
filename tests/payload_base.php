<?php
declare(strict_types=1);

/**
 * Dựng payload nền (bản ngay trước) cho payload test mô phỏng nâng cấp.
 *
 * Bài học sự cố phát hành kẹt V17.1.39/V17.1.40 (01/01/2027): payload test
 * dựng source nền từ tag phát hành, nhưng tag của bản trước chỉ tồn tại SAU
 * khi bản đó phát hành thành công. Một bản kẹt phát hành là bản sau cũng kẹt
 * theo (tar lỗi vì tag không tồn tại), trong khi máy local có sẵn .build cũ
 * nên test PASS giả. Vì vậy thứ tự dự phòng:
 *   1. Tag phát hành v<bản trước> nếu đã tồn tại.
 *   2. Commit trong lịch sử git mà config/app.php ghi đúng "Platform V<bản
 *      trước>" (commit bump/merge của bản trước trên main) — luôn có kể cả
 *      khi bản trước chưa từng phát hành được.
 *   3. Tag tồn tại gần nhất không vượt quá bản trước.
 * Vẫn mô phỏng nâng cấp thật: giải nén nền, áp ZIP mới bằng UpdateService,
 * bảo toàn storage/Cloudflare như các payload test vẫn làm.
 */
function tms_payload_base_zip(string $root, string $baseVersion, callable $fail): string
{
    $baseZip = $root . '/.build/v' . $baseVersion . '/release/TMS_OS_LATEST.zip';
    if (is_file($baseZip)) {
        return $baseZip;
    }

    $git = static function (string $args) use ($root): array {
        exec('git -C ' . escapeshellarg($root) . ' ' . $args . ' 2>/dev/null', $output, $code);
        return [$code, $output];
    };

    $ref = null;
    [$code] = $git('rev-parse -q --verify ' . escapeshellarg('refs/tags/v' . $baseVersion . '^{commit}'));
    if ($code === 0) {
        $ref = 'v' . $baseVersion;
    }
    if ($ref === null) {
        // Commit gần nhất mà config/app.php ghi đúng bản nền.
        [, $commits] = $git('log --all --format=%H -n 100 -- config/app.php');
        foreach ($commits as $commit) {
            $commit = trim($commit);
            if ($commit === '') continue;
            [, $shown] = $git('show ' . escapeshellarg($commit . ':config/app.php'));
            if (str_contains(implode("\n", $shown), "'build' => 'Platform V" . $baseVersion . "'")) {
                $ref = $commit;
                break;
            }
        }
    }
    if ($ref === null) {
        // Tag tồn tại gần nhất không vượt quá bản nền.
        [, $tags] = $git('tag --list ' . escapeshellarg('v*') . ' --sort=-v:refname');
        foreach ($tags as $tag) {
            $tag = trim($tag);
            if (preg_match('/^v(\d+\.\d+\.\d+)$/', $tag, $m) && version_compare($m[1], $baseVersion, '<=')) {
                $ref = $tag;
                break;
            }
        }
    }
    if ($ref === null) {
        $fail('Không tìm được source nền V' . $baseVersion . ' (tag, lịch sử git và tag gần nhất đều không có).');
    }

    $basePayload = $root . '/.build/v' . $baseVersion . '/payload';
    @mkdir($basePayload, 0700, true);
    @mkdir(dirname($baseZip), 0700, true);
    exec('git -C ' . escapeshellarg($root) . ' archive ' . escapeshellarg($ref)
        . ' -- app config public routes scripts | tar -x -C ' . escapeshellarg($basePayload), $output, $code);
    if ($code !== 0) {
        $fail('Không dựng được source nền V' . $baseVersion . ' từ ' . $ref . '.');
    }
    @unlink($basePayload . '/scripts/verify-uci-payload.sh');
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/make_payload_zip.php')
        . ' ' . escapeshellarg($basePayload) . ' ' . escapeshellarg($baseZip), $output, $code);
    if ($code !== 0 || !is_file($baseZip)) {
        $fail('Không dựng được payload nền V' . $baseVersion . ' để mô phỏng nâng cấp.');
    }
    return $baseZip;
}
