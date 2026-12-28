#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.30}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.30"; BUILD_DATE="2026-12-28"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.30","build":"20261228-v17.1.30","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.30","version":"$VERSION",
  "notes":"V17.1.30: Bo góc favicon và logo TMS OS đồng nhất 22.5%: tạo lại favicon, icon PWA, apple-touch-icon và logo trang chủ/panel/đăng nhập với góc trong suốt thật, icon maskable giữ full-bleed cho hệ điều hành tự cắt, logo tùy chỉnh tải lên cũng được bo góc; đường dẫn icon kèm phiên bản để hết kẹt cache icon vuông cũ. Thêm phê duyệt đăng nhập panel qua Telegram: thiết bị tin cậy đăng nhập bình thường bằng mật khẩu, thiết bị lạ nhập đúng mật khẩu vẫn phải được phê duyệt bằng nút trong Telegram trong 5 phút, từ chối/hết hạn/Telegram lỗi đều chặn; trang Cài đặt bật/tắt và thu hồi thiết bị tin cậy, thiết bị hiện tại được tin cậy ngay khi bật.",
  "features":["Favicon và logo bo góc 22.5% đồng nhất, hết icon vuông góc nhọn.","Phê duyệt đăng nhập thiết bị lạ qua Telegram, thiết bị tin cậy vào thẳng bằng mật khẩu.","Cài đặt: bật/tắt phê duyệt Telegram, danh sách và thu hồi thiết bị tin cậy."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.30",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
