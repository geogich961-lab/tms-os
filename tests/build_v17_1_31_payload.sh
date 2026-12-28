#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.31}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.31"; BUILD_DATE="2026-12-28"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.31","build":"20261228-v17.1.31","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.31","version":"$VERSION",
  "notes":"V17.1.31: Sửa phê duyệt đăng nhập qua Telegram không chuyển trạng thái: đường dẫn hỏi kết quả phê duyệt được mở công khai đúng thiết kế (tự xác thực bằng token trình duyệt một lần) thay vì bị hàng rào đăng nhập chuyển hướng, bỏ kiểm tra CSRF/phiên ở bước hỏi kết quả, trang chờ nhận phê duyệt là vào panel ngay, từ chối/hết hạn dừng đếm ngược và báo rõ, lỗi mạng tạm thời tự thử lại. Tin nhắn xác nhận trên Telegram xuống dòng đúng thay vì hiện ký tự \n.",
  "features":["Phê duyệt đăng nhập Telegram chuyển trạng thái đúng: duyệt xong vào panel ngay.","Từ chối/hết hạn báo rõ và dừng đếm ngược, lỗi mạng tự thử lại.","Tin nhắn xác nhận Telegram xuống dòng đúng."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.31",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
