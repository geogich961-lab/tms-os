#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.41}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.41"; BUILD_DATE="2027-01-01"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
# Repo giữ PNG gốc vuông (push snapshot qua GitHub App không nhận nhị phân);
# sinh icon bo góc 22.5% ngay trên cây payload trước khi nén. Thiếu GD thì
# script thoát mã 1 kèm thông báo rõ — set -e dừng đóng gói, không ship icon vuông.
"$PHP_BIN" "$ROOT/scripts/generate-rounded-icons.php" "$PAYLOAD"
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.41","build":"20270101-v17.1.41","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.41","version":"$VERSION",
  "notes":"V17.1.41: phá vòng kẹt phát hành V17.1.39/V17.1.40 — payload test dựng source nền từ tag phát hành của bản ngay trước, bản trước chưa phát hành được thì không có tag, tar lỗi, workflow FAILED; máy local có .build cũ nên PASS giả. Nay helper tests/payload_base.php dự phòng lấy source nền từ commit bump/merge trong lịch sử git hoặc tag gần nhất, vẫn mô phỏng nâng cấp thật bảo toàn storage/Cloudflare. Kèm sửa các test ghim version cũ đang FAIL tại main (V17.1.23/24/32/36) sang kiểm tra động khớp config/service-worker. Gồm toàn bộ V17.1.39 vá lỗi 500 thiếu class và V17.1.40 nút Quản lý nguồn điện đúng giao diện.",
  "features":["Payload test dựng nền dự phòng lịch sử git, hết kẹt phát hành khi bản trước chưa có tag.","Test ghim version kiểm tra động, không FAIL oan mỗi lần bump."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.41",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
