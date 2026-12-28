#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.27}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.27"; BUILD_DATE="2026-12-28"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.27","build":"20261228-v17.1.27","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.27","version":"$VERSION",
  "notes":"V17.1.27: Tổng quan thêm thẻ Pin chung hàng với RAM/Dung lượng/Tải hệ thống/Uptime (5 thẻ một hàng trên máy tính, điện thoại xếp gọn không tràn): hiện % pin còn lại, thanh mức pin và dòng phụ Đang sạc/Không sạc/Đã đầy kèm nguồn sạc, nhiệt độ nếu máy báo thật, tự làm mới mỗi 30 giây với cache ở máy chủ để không làm chậm panel. Dữ liệu pin đọc qua Termux:API, dự phòng /sys/class/power_supply; không đọc được thì hiện Không xác định, không báo 0% giả. Đồng thời sửa mục Website báo Ngoại tuyến oan với website dạng ứng dụng chạy cổng riêng: thiếu thư mục gốc hoặc file tĩnh kiểm tra không đạt sẽ để kiểm tra ứng dụng nền phân xử, chỉ khi cổng thật sự không kết nối được mới báo Ngoại tuyến.",
  "features":["Tổng quan: thẻ Pin % còn lại + Đang sạc/Không sạc/Đã đầy, nguồn sạc và nhiệt độ nếu có, làm mới 30 giây.","Không đọc được pin hiện Không xác định, không bịa 0%; desktop 5 thẻ một hàng, điện thoại gọn không tràn.","Website dạng ứng dụng không còn báo Ngoại tuyến oan khi thiếu thư mục gốc/file tĩnh kiểm tra."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.27",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
