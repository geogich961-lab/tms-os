#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.35}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.35"; BUILD_DATE="2027-01-01"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.35","build":"20270101-v17.1.35","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.35","version":"$VERSION",
  "notes":"V17.1.35: Vá an toàn cập nhật PHP sau sự cố 01/01/2027 panel chết hẳn khi cập nhật PHP. Cập nhật chuyển sang worker bash độc lập tách khỏi PHP engine: panel chỉ phóng worker rồi trả lời ngay, worker tự apt, restart engine, kiểm tra php -v và panel bằng bash/curl, bản mới không khỏe tự quay lại phiên bản gói cũ. Guardian hoãn sửa PHP khi worker đang cập nhật và bật lại engine khi tiến trình chết. Trang Quản lý PHP thêm trạng thái vòng cập nhật và hướng dẫn khôi phục thủ công trong Termux.",
  "features":["Cập nhật PHP bằng worker bash độc lập, tự quay lại bản cũ nếu bản mới không khỏe.","Guardian không restart PHP giữa chừng cập nhật, bật lại engine khi chết.","Hướng dẫn khôi phục thủ công khi panel không vào được."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.35",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
