#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.26}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.26"; BUILD_DATE="2026-12-27"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.26","build":"20261227-v17.1.26","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.26","version":"$VERSION",
  "notes":"V17.1.26: Sửa lỗi xem trước tệp trong Tệp tin. File văn bản/code (js, php, html, css, json, md, txt, log...) xem trước dạng văn bản cuộn trong khung kèm nút Sửa/Tải xuống, không còn bị render như ảnh vỡ. Ảnh, video, âm thanh, PDF xem đúng loại; loại không hỗ trợ hiện thông báo rõ kèm nút Tải xuống. Nội dung văn bản escape chống XSS, giới hạn 256 KB đầu kèm ghi chú cắt ngắn, tương thích điện thoại.",
  "features":["Xem trước văn bản/code dạng cuộn, không còn ảnh vỡ với file js.","Ảnh/video/âm thanh/PDF xem đúng loại, loại lạ có thông báo + Tải xuống.","Escape XSS, cắt ngắn 256 KB kèm ghi chú, hộp thoại vừa điện thoại."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.26",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
