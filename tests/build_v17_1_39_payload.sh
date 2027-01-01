#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.39}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.39"; BUILD_DATE="2027-01-01"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.39","build":"20270101-v17.1.39","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.39","version":"$VERSION",
  "notes":"V17.1.39: vá khẩn sự cố panel lỗi 500 sau cập nhật V17.1.38 — public/index.php nạp service theo danh sách cứng nhưng thiếu SmartChargingService và MiioClient của tính năng Quản lý nguồn điện, khiến mọi trang fatal Class not found. Bổ sung hai class này và StuckProcessCleaner (OperationalAlertsService phía web cũng gọi tới) vào danh sách nạp. Thêm test hồi quy khẳng định mọi file app/Services và app/Controllers đều có trong danh sách nạp và nạp thật không fatal, để lỗi thiếu class không tái diễn.",
  "features":["Vá lỗi 500 mọi trang sau V17.1.38: nạp đủ SmartChargingService, MiioClient, StuckProcessCleaner.","Test hồi quy chống thiếu class trong danh sách nạp public/index.php."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.39",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
