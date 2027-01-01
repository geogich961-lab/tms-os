#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.38}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.38"; BUILD_DATE="2027-01-01"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.38","build":"20270101-v17.1.38","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.38","version":"$VERSION",
  "notes":"V17.1.38: Quản lý nguồn điện cho Sony Xperia SO-04J chạy 24/7 qua ổ cắm Xiaomi Mi Smart Plug (Mi Home) bằng giao thức miIO nội bộ UDP 54321, PHP thuần không thư viện ngoài, hỗ trợ cả lệnh set_power và MIoT set_properties. Trang Giám sát thêm thẻ Quản lý nguồn điện: pin hiện tại, trạng thái ổ cắm, ngưỡng bật mặc định 40% / tắt 80% chỉnh được, nút bật/tắt thử, nhật ký lần bật/tắt gần nhất, hướng dẫn lấy IP/token từ Mi Home. Vòng canh cron 5 phút chỉ đổi trạng thái khi cần, sau mỗi lệnh đọc lại trạng thái thật của ổ cắm xác nhận và thử lại tối đa 3 lần (bài học lịch Mi Home không chạy làm sập máy 12/11/2026), báo Telegram khi bật/tắt và khi pin thấp mà không có điện vào (lặp tối đa mỗi 30 phút), lỗi ổ cắm ghi log thử lại vòng sau. Token lưu quyền 600, không hiện lại trong panel, không ghi vào log; mặc định tắt tới khi nhập IP/token và bật.",
  "features":["Tự bật sạc khi pin ≤40%, tắt khi ≥80%, ngưỡng chỉnh được.","Điều khiển Mi Smart Plug qua miIO nội bộ, không qua đám mây.","Kiểm chứng trạng thái thật sau mỗi lệnh; token lưu kín quyền 600, cảnh báo Telegram pin thấp không điện."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.38",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
