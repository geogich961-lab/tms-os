#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.18}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.18"; BUILD_DATE="2026-12-26"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.18","build":"20261226-v17.1.18","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.18","version":"$VERSION",
  "notes":"V17.1.18: Sửa nhận diện PID nguy hiểm phát hiện khi nghiệm thu V17.1.17 trên Xperia. Cách tra PID PHP Engine theo cổng bằng fuser trên Android trả về danh sách PID không liên quan, khiến panel báo PID PHP Engine là PID của ứng dụng khác và nút restart/stop không an toàn; nay chỉ nhận diện tiến trình PHP thật qua cmdline và bỏ mọi lệnh tắt tiến trình theo cổng. Guardian tự lành khi file PID bị cũ: hệ thống quét tìm daemon thật và ghi lại đúng PID thay vì báo dừng sai khiến watchdog thử khởi động lại mỗi phút; trang Guardian hiển thị PID cập nhật theo thời gian thực. Sau cập nhật có thể khởi động lại PHP Engine an toàn để kích hoạt opcache của V17.1.17.",
  "features":["Nhận diện PID PHP Engine qua cmdline tiến trình PHP thật, bỏ tra cứu theo cổng bằng fuser vốn chọn nhầm PID ứng dụng khác trên Android.", "Bỏ mọi lệnh tắt tiến trình theo cổng trong script khởi động/khôi phục/PHP engine để không bao giờ tắt nhầm tiến trình lạ.", "Guardian tự lành file PID cũ bằng cách quét daemon thật; watchdog và panel không còn báo dừng sai; PID hiển thị cập nhật theo thời gian thực."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.18",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
