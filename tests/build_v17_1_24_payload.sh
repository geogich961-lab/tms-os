#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.24}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.24"; BUILD_DATE="2026-12-27"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.24","build":"20261227-v17.1.24","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.24","version":"$VERSION",
  "notes":"V17.1.24: Sửa bố cục trang Cơ sở dữ liệu. Trình duyệt bảng không còn hiện mặc định dưới danh sách (trước đây cột bảng kéo dài xuống còn vùng dữ liệu trống); chỉ khi bấm Duyệt dữ liệu ở một cơ sở dữ liệu mới mở khung duyệt toàn chiều rộng của đúng cơ sở dữ liệu đó, cột trái chỉ liệt kê bảng của nó kèm tìm bảng, vùng dữ liệu bên phải hiện hướng dẫn khi chưa chọn bảng và có nút Đóng quay về danh sách. Giữ nguyên duyệt/sửa dòng, tạo, sao lưu, xuất, nhập, xóa và Trình soạn SQL. Tương thích điện thoại một cột, nút bấm lớn, dữ liệu cuộn ngang trong khung.",
  "features":["Trình duyệt bảng ẩn mặc định, chỉ mở khi bấm Duyệt dữ liệu, có nút Đóng quay về danh sách.","Cột bảng chỉ của cơ sở dữ liệu đang duyệt kèm tìm bảng; vùng dữ liệu cân đối, không còn khoảng trống lớn.","Điện thoại một cột, nút tối thiểu 44px, bảng dữ liệu cuộn ngang trong khung."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.24",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
