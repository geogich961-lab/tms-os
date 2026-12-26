#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.17}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.17"; BUILD_DATE="2026-12-26"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.17","build":"20261226-v17.1.17","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.17","version":"$VERSION",
  "notes":"V17.1.17: Panel chuyển trang nhanh hơn rõ rệt. Đo thực tế trên Xperia XZ Premium: riêng việc lấy trạng thái dịch vụ cho Dashboard tốn 2,48 giây vì panel gọi script kiểm tra tuần tự 12-15 lần mỗi trang, vòng chờ tiến trình poll mỗi 100ms, PHP chạy không opcache nên parse lại khoảng 50 file mỗi request và chỉ có 2 worker PHP. Nay trạng thái dịch vụ lấy trong một lần gọi kèm cache 5 giây, vòng chờ rút xuống 10ms, PHP engine bật opcache, tăng lên 4 worker, API tải ngầm nhả khóa phiên sớm. Kèm theo: cập nhật xong tự khởi động lại Guardian ngay để chạy bản mới, panel hiển thị PID Guardian thật. Lưu ý: opcache và số worker áp dụng từ lần khởi động lại PHP Engine kế tiếp.",
  "features":["Trạng thái dịch vụ lấy trong một lần gọi snapshot kèm cache 5 giây thay vì 12-15 lần gọi script tuần tự mỗi trang.", "Vòng chờ tiến trình rút từ 100ms xuống 10ms; PHP engine bật opcache và tăng php-fpm từ 2 lên 4 worker; API tải ngầm nhả khóa phiên sớm để không chặn thao tác chuyển trang.", "Cập nhật xong tự khởi động lại Guardian ngay để chạy bản mới; panel xác minh và hiển thị đúng PID daemon Guardian."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.17",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
