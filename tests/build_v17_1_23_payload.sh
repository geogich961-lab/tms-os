#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.23}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.23"; BUILD_DATE="2026-12-27"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.23","build":"20261227-v17.1.23","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.23","version":"$VERSION",
  "notes":"V17.1.23: Làm lại trang Cơ sở dữ liệu kiểu aaPanel. Sửa quét SQLite: tìm mọi file cơ sở dữ liệu thật trong toàn bộ thư mục website (trước đây chỉ quét thư mục public nên trang trống dù máy có dữ liệu), xác minh header SQLite. Danh sách hàng gọn hiện tên, website sở hữu, dung lượng, số bảng, lần sửa gần nhất, kèm tìm kiếm và thao tác Duyệt dữ liệu/Sao lưu/Xuất file/Nhập file/Xóa cho từng mục; xóa và nhập đều sao lưu trước, chỉ thao tác trên file thuộc danh sách quét. Tạo cơ sở dữ liệu mới gắn website chọn sẵn. Khu MariaDB riêng báo rõ trạng thái tắt theo chế độ SQLite. Tương thích điện thoại, nhãn tiếng Việt.",
  "features":["Quét đúng mọi file SQLite thật trong thư mục website, xác minh header, hiện dung lượng/số bảng/lần sửa gần nhất.","Thao tác từng cơ sở dữ liệu: duyệt dữ liệu, sao lưu, xuất file, nhập file, xóa kèm xác nhận; sao lưu trước khi nhập/xóa.","Tạo cơ sở dữ liệu gắn website, khu MariaDB riêng, tìm kiếm lọc, tương thích điện thoại."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.23",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
