#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.21}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.21"; BUILD_DATE="2026-12-27"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.21","build":"20261227-v17.1.21","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.21","version":"$VERSION",
  "notes":"V17.1.21: Giao diện kiểu aaPanel, giữ màu đỏ chuyển sắc đặc trưng của TMS-OS. Menu gộp từ 19 xuống 12 mục tiếng Việt, trang con vào qua tab phụ, mọi đường dẫn cũ giữ nguyên. Sửa trang Guardian báo sai trạng thái: nay đối chiếu thêm nhịp tim daemon, hiện đúng PID và thời điểm kiểm tra, dữ liệu cũ có cảnh báo rõ thay vì báo đã dừng. Nút nguy hiểm tách riêng viền đỏ đậm kèm xác nhận hậu quả, tiêu đề trang thống nhất tiếng Việt, chữ phụ tương phản rõ hơn. Chỉ thay đổi lớp giao diện và cách đọc trạng thái, không đổi cơ chế chạy dịch vụ.",
  "features":["Menu 12 mục kiểu aaPanel, toàn bộ tiếng Việt, tab phụ cho trang con, giữ nguyên mọi route cũ.","Guardian báo đúng trạng thái theo nhịp tim daemon, hiện PID và thời điểm kiểm tra, cảnh báo khi dữ liệu cũ.","Nút nguy hiểm viền đỏ đậm tách khỏi nút chính, xác nhận kèm hậu quả; tiêu đề trang thống nhất, chữ phụ dễ đọc hơn."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.21",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
