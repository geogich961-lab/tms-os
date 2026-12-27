#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.25}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.25"; BUILD_DATE="2026-12-27"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.25","build":"20261227-v17.1.25","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.25","version":"$VERSION",
  "notes":"V17.1.25: Nâng cấp trang Tệp tin kiểu aaPanel. Danh sách dạng bảng cột Tên/Dung lượng/Quyền/Ngày sửa bấm sắp xếp được, chuyển xem Danh sách/Lưới nhớ lựa chọn, dung lượng thư mục tính theo yêu cầu có giới hạn và cache ngắn, panel Thuộc tính kèm sao chép đường dẫn, chọn tất cả kèm tổng dung lượng đã chọn, tải xuống hàng loạt thành ZIP tạm, menu thao tác đủ Mở/Sửa/Xem trước/Tải xuống/Giải nén/Tạo ZIP/Sao chép/Di chuyển/Đổi tên/Phân quyền/Thuộc tính/Xóa theo loại file, tổng số mục và dung lượng thư mục hiện tại. Giữ nguyên phạm vi an toàn Websites/Backups/Logs, chống path traversal, tương thích điện thoại.",
  "features":["Bảng cột sắp xếp được và xem Danh sách/Lưới nhớ lựa chọn.","Dung lượng thư mục theo yêu cầu, panel Thuộc tính, chọn tất cả kèm tổng dung lượng.","Tải xuống hàng loạt ZIP tạm, menu thao tác đủ theo loại file."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.25",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
