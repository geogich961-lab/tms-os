#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.15}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.15"; BUILD_DATE="2026-12-15"; PHP_BIN="${PHP_BIN:-php}"
rm -rf -- "$BUILD_ROOT"; mkdir -p -- "$PAYLOAD" "$OUT"
git -C "$ROOT" archive HEAD -- app config public routes scripts | tar -x -C "$PAYLOAD"
rm -f -- "$PAYLOAD/scripts/verify-uci-payload.sh"
find "$PAYLOAD" -name '.*' -not -name '.' -type f -delete
chmod 700 "$PAYLOAD/scripts/"*.sh 2>/dev/null || true
"$PHP_BIN" "$ROOT/tests/make_payload_zip.php" "$PAYLOAD" "$OUT/TMS_OS_LATEST.zip"
SHA256="$(sha256sum "$OUT/TMS_OS_LATEST.zip" | awk '{print $1}')"
cat > "$OUT/RELEASE.json" <<JSON
{
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.15","build":"20261215-v17.1.15","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.15","version":"$VERSION",
  "notes":"V17.1.15: Cảnh báo vận hành tự quản lý quá tải RAM. Sự cố 15/12/2026: RAM điện thoại chạm 90% và Telegram nhận 3 tin cảnh báo giống hệt nhau cùng phút. Nguyên nhân phụ: hơn chục tiến trình Termux API đo pin bị treo tích tụ từ nhiều ngày, mỗi tiến trình giữ khoảng 17 MB RAM. Nay mỗi vòng kiểm tra 15 phút, TMS OS tự dọn các tiến trình Termux API treo quá 120 giây trước khi đo (có nhật ký số tiến trình và RAM trước/sau, tắt được trong trang Thông báo), giữ khóa chống nhiều lượt kiểm tra chạy chồng gửi trùng tin, và mỗi đợt vượt ngưỡng chỉ báo đúng một lần, hồi phục báo đúng một lần (pin nguy kịch vẫn nhắc lại theo khoảng riêng). Ngưỡng RAM mặc định 85%, chỉnh được trong trang Thông báo.",
  "features":["Tự dọn tiến trình Termux API bị treo quá 120 giây mỗi 15 phút, giải phóng RAM tích tụ; nhật ký tại ~/logs/services/alerts-cleanup.log ghi số tiến trình và RAM khả dụng trước/sau.", "Khóa chống chạy chồng cho vòng kiểm tra cảnh báo: hết cảnh gửi trùng nhiều tin Telegram giống hệt nhau cùng phút.", "Cảnh báo theo cạnh: mỗi đợt vượt ngưỡng (RAM, bộ nhớ, nhiệt độ, Tunnel, pin) chỉ báo một lần, hồi phục báo một lần; pin nguy kịch vẫn nhắc lại theo cooldown khẩn.", "Trang Thông báo thêm công tắc bật/tắt tự dọn tiến trình treo; cron 15 phút vẫn chạy khi chỉ bật tự dọn mà tắt cảnh báo."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.15",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
