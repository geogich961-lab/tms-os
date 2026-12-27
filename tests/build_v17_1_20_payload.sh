#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.20}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.20"; BUILD_DATE="2026-12-26"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.20","build":"20261226-v17.1.20","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.20","version":"$VERSION",
  "notes":"V17.1.20: Hoàn thiện kênh cập nhật dự phòng CDN. Đo thực tế cho thấy dịch vụ phân giải của jsDelivr trả về số phiên bản mới nhất chứ không phải mã commit, nên panel nay đọc thông tin bản phát hành theo thẻ phiên bản và gốc nhánh gương update-mirror, rồi tải gói từ thư mục phiên bản trên gương. Nhờ vậy bấm Kiểm tra cập nhật trong panel vẫn hoạt động kể cả khi mạng chặn toàn bộ GitHub, checksum SHA-256 vẫn bắt buộc khớp.",
  "features":["Kiểm tra và tải cập nhật qua kênh gương CDN hoạt động end-to-end khi mạng chặn GitHub.","Đọc thông tin bản mới theo thẻ phiên bản và nhánh gương update-mirror, gói tải từ thư mục phiên bản trên gương."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.20",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
