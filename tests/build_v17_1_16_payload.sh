#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.16}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.16"; BUILD_DATE="2026-12-26"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.16","build":"20261226-v17.1.16","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.16","version":"$VERSION",
  "notes":"V17.1.16: Guardian tự khởi động được kể cả khi mất quyền thực thi. Sự cố 26/12/2026: gói cập nhật giải nén trên thiết bị làm mất quyền thực thi của tms-guardian.sh, Guardian tự gọi trực tiếp chính nó nên chết ngay với Permission denied và watchdog thử khởi động lại mỗi phút đều thất bại, máy mất lớp tự sửa dịch vụ mà không ai hay biết. Nay Guardian tự gọi qua bash ở cả start và restart, không còn phụ thuộc quyền thực thi của file.",
  "features":["Guardian tự khởi động daemon qua bash thay vì thực thi trực tiếp script, hết lỗi Permission denied khi gói cập nhật làm mất quyền thực thi.", "Lệnh restart của Guardian cũng tự gọi qua bash, watchdog khởi động lại Guardian thành công ngay cả khi file script không có quyền thực thi."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.16",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
