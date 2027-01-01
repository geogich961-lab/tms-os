#!/data/data/com.termux/files/usr/bin/bash
set -u
HOME="${HOME:-/data/data/com.termux/files/home}"; PREFIX="${PREFIX:-/data/data/com.termux/files/usr}"
mkdir -p "$HOME/logs/services"
# Tự động dọn dẹp các tiến trình bị treo hoặc cũ để tránh lỗi "Address already in use" và 504
# Kill PHP-CGI và PHP-FPM cũ
pkill -9 -f 'php-cgi -b 127.0.0.1:9000' 2>/dev/null || true
pkill -9 -f 'php-fpm' 2>/dev/null || true
# Kill Nginx cũ và giải phóng cổng
pkill -9 -x nginx 2>/dev/null || true
# Giải phóng các cổng do Nginx/PHP của TMS OS quản lý nếu vẫn bị kẹt.
# V17.1.18: không dùng fuser -k theo cổng — trên Android/Termux nó
# trả/giết cả tiến trình không liên quan (sự cố 26/12/2026). Chỉ dọn
# tiến trình TMS qua pkill theo cmdline ở trên.

bash "$HOME/tms-os/scripts/tms-php-engine.sh" start
# V17.1.33: pool PHP đặt riêng cho website legacy (nếu có), cổng 9010+.
bash "$HOME/tms-os/scripts/tms-php-pool.sh" start-all >/dev/null 2>&1 || true
# Khởi động Nginx và đảm bảo nó chạy được
if ! nginx 2>/dev/null; then
  pkill -9 -x nginx 2>/dev/null || true
  # V17.1.18: không fuser -k theo cổng (giết nhầm tiến trình lạ trên Android).
  sleep 1
  if ! nginx; then
    echo '[LỖI] Nginx không thể khởi động do cổng vẫn bị chiếm hoặc cấu hình không hợp lệ.' >&2
    exit 1
  fi
fi
DBMODE="$(cat "$HOME/.tms-os/db-mode" 2>/dev/null || echo mariadb)"
if [ "$DBMODE" = "mariadb" ]; then
  pgrep -f mariadbd >/dev/null 2>&1 || mariadbd-safe --datadir="$PREFIX/var/lib/mysql" >"$HOME/logs/services/mariadb.log" 2>&1 &
fi
# V17.1.37: SSH từ xa qua Cloudflare Tunnel — khi Cường đã tắt công tắc
# trong panel (manage_sshd) thì không tự bật sshd nữa; chưa từng chạm
# công tắc thì giữ hành vi cũ (sshd luôn chạy cho mạng nội bộ).
REMOTE_SSH_CFG="$HOME/.tms-os/config/remote-ssh.json"
if [ -f "$REMOTE_SSH_CFG" ] && grep -q '"manage_sshd": true' "$REMOTE_SSH_CFG" && ! grep -q '"enabled": true' "$REMOTE_SSH_CFG"; then
  echo '[INFO] SSH từ xa đang tắt trong panel — không tự bật sshd.' >>"$HOME/logs/services/sshd.log"
else
  pgrep -x sshd >/dev/null 2>&1 || sshd
fi
# Redis là dịch vụ tùy chọn. Chỉ khôi phục sau reboot khi người dùng đã cài
# redis-server; thất bại của Redis không được làm gián đoạn Panel, PHP, Nginx
# hoặc database SQLite/MariaDB.
if command -v redis-server >/dev/null 2>&1; then
  bash "$HOME/tms-os/scripts/tms-service-core.sh" redis start >>"$HOME/logs/services/redis.log" 2>&1 || \
    printf '%s\n' '[WARN] Redis không khởi động được; các dịch vụ TMS OS còn lại vẫn tiếp tục hoạt động.' >>"$HOME/logs/services/redis.log"
fi
[ -f "$HOME/tms-os/scripts/tms-guardian.sh" ] && bash "$HOME/tms-os/scripts/tms-guardian.sh" start || true
# V17.1.0-beta.4: đăng ký watchdog cron (tự phục hồi khi Guardian chết).
# install-cron đảm bảo idempotent; CronJobService::syncCrontab() cũng luôn
# chèn entry này nên người dùng không thể vô tình xóa khỏi panel.
[ -f "$HOME/tms-os/scripts/tms-watchdog.sh" ] && bash "$HOME/tms-os/scripts/tms-watchdog.sh" install-cron >>"$HOME/logs/services/cron.log" 2>&1 || true
# V17.1.0-beta.5: đăng ký cron cho kênh lệnh Telegram polling (nhận /restart
# từ xa kể cả khi panel sập); install-cron idempotent như watchdog.
[ -f "$HOME/tms-os/scripts/tms-telegram-poll.sh" ] && bash "$HOME/tms-os/scripts/tms-telegram-poll.sh" install-cron >>"$HOME/logs/services/cron.log" 2>&1 || true
# Cron Jobs chạy bằng crond trong user-space Termux; thiếu cronie không làm panel dừng.
[ -f "$HOME/tms-os/scripts/tms-cron-engine.sh" ] && bash "$HOME/tms-os/scripts/tms-cron-engine.sh" start >>"$HOME/logs/services/cron.log" 2>&1 || true
# Khôi phục File Browser đã được cài từ các phiên bản cũ; từng script tự tránh khởi động trùng.
for service_script in "$HOME"/.tms-os/scripts/start-filebrowser-*.sh; do
  [ -f "$service_script" ] || continue
  bash "$service_script" >>"$HOME/logs/services/managed-services.log" 2>&1 || true
done
# Khôi phục Cloudflare Tunnel nếu người dùng đã cấu hình; helper không in bí mật.
[ -x "$HOME/tms-os/scripts/tms-cloudflare-tunnel.sh" ] && bash "$HOME/tms-os/scripts/tms-cloudflare-tunnel.sh" start >>"$HOME/logs/services/cloudflare-tunnel.log" 2>&1 || true
command -v termux-wake-lock >/dev/null 2>&1 && termux-wake-lock || true
echo "TMS OS đang chạy: http://127.0.0.1:8888 (database: $DBMODE)"
