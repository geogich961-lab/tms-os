#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.22}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.22"; BUILD_DATE="2026-12-27"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.22","build":"20261227-v17.1.22","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.22","version":"$VERSION",
  "notes":"V17.1.22: Làm lại trang Website gọn kiểu aaPanel. Mỗi website còn một hàng thấp hiện tên, trạng thái, cổng, sức khỏe HTTP và địa chỉ chính; toàn bộ cài đặt (địa chỉ truy cập, thư mục gốc, tên miền, nạp lại/dừng/bật, bản chụp lưu, đổi cổng, xóa) nằm trong mục Chi tiết và cài đặt mở rộng từng website, không mất chức năng nào. Thêm ô tìm kiếm lọc theo tên/cổng, giao diện điện thoại xếp dọc không tràn ngang, nút bấm đủ lớn. Nhãn hiển thị thống nhất tiếng Việt. Chỉ thay đổi lớp giao diện, không đổi cơ chế chạy dịch vụ.",
  "features":["Trang Website dạng hàng gọn kiểu aaPanel, chi tiết và cài đặt mở rộng từng website, giữ nguyên mọi chức năng và form cũ.","Tìm kiếm lọc website theo tên/cổng ngay trên trang.","Tương thích điện thoại: xếp dọc, không tràn ngang, nút bấm tối thiểu 44px."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.22",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
