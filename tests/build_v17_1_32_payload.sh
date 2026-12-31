#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.32}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.32"; BUILD_DATE="2026-12-31"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.32","build":"20261231-v17.1.32","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.32","version":"$VERSION",
  "notes":"V17.1.32: Giao diện Atmosphere toàn panel theo bản xem thử Cường duyệt: vật liệu chalk nhạt không viền, thẻ nổi raised, ô chỉ số và ô nhập khắc lõm well, nút keycap nổi 5px bấm lún thật, sidebar keypad 12 mục, Tổng quan có dial kim quét tải hệ thống cùng thẻ CPU/RAM/Dung lượng/Pin/Tải/Uptime dạng well từ số liệu thật, trang chủ công khai và đăng nhập cùng chất liệu, đỏ chuyển sắc giữ làm nhấn chủ đạo. Sửa lỗi thừa chữ V trước phiên bản trên trang chủ. CSS thuần không thư viện/CDN, điện thoại một cột nút tối thiểu 44px.",
  "features":["Giao diện Atmosphere toàn panel: thẻ nổi, ô khắc lõm, nút keycap bấm lún.","Tổng quan có dial tải hệ thống và thẻ CPU thật.","Trang chủ hết thừa chữ V, cùng chất liệu Atmosphere."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.32",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
