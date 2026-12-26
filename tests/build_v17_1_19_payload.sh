#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.19}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.19"; BUILD_DATE="2026-12-26"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.19","build":"20261226-v17.1.19","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.19","version":"$VERSION",
  "notes":"V17.1.19: Hai sửa quan trọng sau sự cố 26/12/2026. (1) Không bao giờ tắt nhầm tiến trình: khi dừng PHP Engine, hệ thống chỉ tắt tiến trình đã xác minh đúng PHP qua cmdline, không còn giết mù theo PID ghi trong file cũ vốn có thể đã bị cấp lại cho ứng dụng khác. (2) Cập nhật trực tiếp luôn dùng được kể cả khi mạng chặn GitHub: Update Center tự chuyển sang kênh CDN dự phòng (jsDelivr/statically) để kiểm tra và tải gói, vẫn bắt buộc khớp checksum SHA-256 như kênh chính; quy trình phát hành tự đẩy gói lên kênh gương mỗi bản.",
  "features":["Dừng/khởi động lại PHP Engine chỉ tắt tiến trình đã xác minh đúng PHP qua cmdline, không giết mù theo PID cũ trong pidfile.","Kênh cập nhật dự phòng qua CDN jsDelivr/statically khi mạng chặn GitHub: kiểm tra bản mới và tải gói trực tiếp trong panel, checksum SHA-256 vẫn bắt buộc.","Quy trình phát hành tự đẩy gói cập nhật lên nhánh gương update-mirror cho CDN phân phối."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.19",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
