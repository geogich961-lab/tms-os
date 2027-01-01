#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.36}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.36"; BUILD_DATE="2027-01-01"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.36","build":"20270101-v17.1.36","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.36","version":"$VERSION",
  "notes":"V17.1.36: Vá gốc rễ phụ thuộc khi cập nhật PHP sau sự cố 01/01/2027: bản trước chỉ nâng php/php-* mà không nâng thư viện phụ thuộc, PHP mới thiếu libssl.so.4/libicuio.so.79 nên panel chết. Worker nay cài php/php-* không kèm --only-upgrade để apt kéo cả cây phụ thuộc, kiểm tra thiếu thư viện bằng php -v và ldd trước khi restart engine, thiếu thì tự bổ sung phụ thuộc rồi kiểm tra lại, vẫn hỏng mới quay lại bản cũ. Hướng dẫn khôi phục thủ công bổ sung apt-get upgrade khi thiếu thư viện.",
  "features":["Cập nhật PHP kéo cả cây thư viện phụ thuộc, không còn thiếu libssl/libicu.","Kiểm tra thiếu thư viện trước khi restart engine, tự bổ sung rồi mới quay lại bản cũ.","Hướng dẫn khôi phục bổ sung apt-get upgrade khi thiếu thư viện."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.36",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
