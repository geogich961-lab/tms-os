#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(CDPATH= cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_ROOT="${BUILD_ROOT:-$ROOT/.build/v17.1.37}"
PAYLOAD="$BUILD_ROOT/payload"; OUT="$BUILD_ROOT/release"; VERSION="17.1.37"; BUILD_DATE="2027-01-01"; PHP_BIN="${PHP_BIN:-php}"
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
  "product":"TMS OS","display_name":"TMS OS","internal_version":"17.1.37","build":"20270101-v17.1.37","channel":"stable","version_visible_to_user":true,
  "released_at":"$BUILD_DATE","name":"TMS OS V17.1.37","version":"$VERSION",
  "notes":"V17.1.37: SSH từ xa qua Cloudflare Tunnel cho Xperia Android 7 không cài được Tailscale. Trang Mạng thêm thẻ SSH từ xa: trạng thái sshd cổng 8022/tunnel/tên người dùng Termux, tên miền SSH gợi ý ssh.<domain panel>, hướng dẫn tạo Public Hostname kiểu SSH localhost:8022 và ứng dụng Cloudflare Access chỉ cho email chủ máy; công tắc chỉ bật khi tích xác nhận đã tạo Access. Bật thì sshd tự khởi động cùng TMS-OS, tắt thì gỡ tự khởi động và tùy chọn dừng sshd đã xác minh cmdline. Lệnh SSH sẵn copy cho Windows/macOS/Linux dùng cloudflared access ssh làm ProxyCommand. Không lưu mật khẩu SSH.",
  "features":["SSH từ xa qua Cloudflare Tunnel, điều khiển Termux không cần cắm cáp.","Bắt buộc xác nhận Cloudflare Access trước khi bật, tránh phơi SSH ra Internet.","sshd tự bật cùng TMS-OS, lệnh SSH sẵn copy cho Windows/macOS/Linux."],
  "checksum_sha256":"$SHA256","build_date":"$BUILD_DATE","version_display":"TMS OS V17.1.37",
  "download_url":"https://github.com/geogich961-lab/tms-os/releases/latest/download/TMS_OS_LATEST.zip","release_date":"$BUILD_DATE"
}
JSON
