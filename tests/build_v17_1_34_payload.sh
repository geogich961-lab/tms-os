#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.34}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.34"; BUILD_DATE="2027-01-01"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.34","build":"20270101-v17.1.34","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.34","version":"$VERSION",
  "notes":"V17.1.34: Sửa lỗi các nút chồng đè lên nhau (Cường báo trang Quản lý PHP): bóng keycap Atmosphere tràn xuống dưới mặt nút trong khi cụm nút cũ chỉ cách nhau 7-8px và form hàng dưới không có margin. Toàn panel dùng chung khoảng cách cụm nút dọc 16px/ngang 12px đủ chứa bóng keycap, khối nút xếp chồng cách nhau 16px, hàng danh sách chứa nút chừa đệm dưới; kiểm chứng render desktop và điện thoại không chồng đè, không tràn ngang.",
  "features":["Sửa nút chồng đè toàn panel: khoảng cách cụm nút chứa đủ bóng keycap.","Trang Quản lý PHP và các trang nhiều nút hết chồng hàng."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.34",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
