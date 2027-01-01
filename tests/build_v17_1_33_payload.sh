#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.33}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.33"; BUILD_DATE="2027-01-01"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.33","build":"20270101-v17.1.33","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.33","version":"$VERSION",
  "notes":"V17.1.33: Quản lý PHP trong Dịch vụ: phiên bản đang chạy, kiểm tra kho gói, cập nhật bản vá có sao lưu cấu hình và kiểm tra sức khỏe, công tắc tự động cập nhật bản vá 04:15 hằng ngày, nhảy nhánh PHP luôn cần xác nhận tay. PHP cũ cho website legacy: cài PHP 7.4 đặt riêng từ kho cộng đồng TUR bằng trích xuất gói vào thư mục riêng, chọn phiên bản PHP riêng cho từng website qua cổng FastCGI riêng; PHP 8.0-8.4 không có gói cài song song trên Termux/TUR nên ghi rõ chưa có nguồn. Panel luôn chạy PHP hệ thống.",
  "features":["Quản lý PHP: kiểm tra và cập nhật bản vá an toàn, tự động cập nhật tùy chọn.","Cài PHP 7.4 đặt riêng cho website cũ, chọn PHP riêng từng website.","Nhảy nhánh PHP cần xác nhận tay, không tự động."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.33",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
