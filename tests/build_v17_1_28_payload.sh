#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.28}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.28"; BUILD_DATE="2026-12-28"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.28","build":"20261228-v17.1.28","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.28","version":"$VERSION",
  "notes":"V17.1.28: Điều chỉnh báo cáo Telegram mỗi giờ theo yêu cầu: bỏ hẳn phần IP (không còn danh sách IP hoạt động, số IP duy nhất và số IP theo đích), giữ tổng yêu cầu, phản hồi 4xx/5xx và truy cập theo Panel/website, đồng thời thêm mục Máy chủ gồm RAM % kèm đã dùng/tổng MB, Dung lượng % kèm đã dùng/tổng GB, Tải hệ thống load average 1 phút, Uptime và Pin % kèm Đang sạc/Không sạc/Đã đầy, nguồn sạc, nhiệt độ nếu máy báo thật. Số liệu lấy đúng nguồn hàng thẻ Tổng quan (SystemService metrics + batteryStatus cache 30 giây) để khớp panel; không đọc được pin ghi Không xác định, không bịa 0%. Lịch gửi mỗi giờ và cấu hình bot/chat giữ nguyên.",
  "features":["Telegram mỗi giờ: bỏ hẳn phần IP, giữ tổng yêu cầu/4xx/5xx/theo đích.","Thêm mục Máy chủ: RAM, Dung lượng, Tải hệ thống, Uptime, Pin kèm trạng thái sạc/nhiệt độ.","Số liệu khớp thẻ Tổng quan; pin không đọc được ghi Không xác định."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.28",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
