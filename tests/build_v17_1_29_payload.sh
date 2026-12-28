#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.29}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.29"; BUILD_DATE="2026-12-28"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.29","build":"20261228-v17.1.29","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.29","version":"$VERSION",
  "notes":"V17.1.29: Sửa lỗi 502 trang Thùng rác. Gốc lỗi: vòng lặp menu phụ trong header dùng biến items/it ghi đè dữ liệu thùng rác của view, khiến mỗi mục phát PHP Warning Undefined array key, header FastCGI quá lớn và nginx trả 502; nay biến header có tiền tố tms riêng. Đồng thời thùng rác tương thích ngược định dạng cũ trên máy (id 8 hex, dữ liệu tên payload, deleted_at dạng chuỗi, root home): liệt kê, đếm, khôi phục về đúng tên gốc, xóa/dọn cả hai định dạng; meta thiếu khóa được điền mặc định, meta hỏng bỏ qua không phát warning. Trang Sao lưu và Tác vụ định kỳ cũng chuẩn hóa dữ liệu JSON thiếu khóa tương tự.",
  "features":["Sửa 502 trang Thùng rác: header không còn ghi đè dữ liệu view.","Thùng rác đọc được định dạng cũ id 8 hex/payload/deleted_at chuỗi, khôi phục đúng tên gốc.","Meta thiếu khóa điền mặc định, meta hỏng bỏ qua, không PHP Warning hàng loạt."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.29",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
