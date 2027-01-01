#!/data/data/com.termux/files/usr/bin/bash
set -u
HOME="${HOME:-/data/data/com.termux/files/home}"
PREFIX="${PREFIX:-/data/data/com.termux/files/usr}"
ROOT="$HOME/tms-os"
STATE="$HOME/.tms-os"
LOGDIR="$HOME/logs/guardian"
PIDFILE="$STATE/guardian.pid"
LOCKFILE="$STATE/guardian.lock"
CFG="$STATE/guardian.conf"
EVENTS="$LOGDIR/events.jsonl"
EXTERNAL_UPDATE_LOCK="$STATE/external-update.lock"
PHP_UPDATE_STATE="$STATE/config/php-update-state.json"
mkdir -p "$STATE" "$LOGDIR"
[ -f "$CFG" ] || cat > "$CFG" <<CFG
ENABLED=1
INTERVAL=30
AUTO_REPAIR=1
CHECK_PANEL=1
CHECK_WEBSITE=1
CHECK_DATABASE=1
CHECK_TUNNEL=1
CHECK_CRON=1
MAX_REPAIRS_PER_HOUR=6
CFG
# shellcheck disable=SC1090
. "$CFG" 2>/dev/null || true
INTERVAL="${INTERVAL:-30}"; AUTO_REPAIR="${AUTO_REPAIR:-1}"; MAX_REPAIRS_PER_HOUR="${MAX_REPAIRS_PER_HOUR:-6}"
json_escape(){ printf '%s' "$1" | sed 's/\\/\\\\/g;s/"/\\"/g;s/\t/\\t/g'; }
event(){
  local level="$1" service="$2" action="$3" message="$4" ok="${5:-1}"
  printf '{"time":"%s","level":"%s","service":"%s","action":"%s","ok":%s,"message":"%s"}\n' "$(date -Iseconds)" "$level" "$service" "$action" "$ok" "$(json_escape "$message")" >> "$EVENTS"
  tail -n 1000 "$EVENTS" > "$EVENTS.tmp" 2>/dev/null && mv "$EVENTS.tmp" "$EVENTS" || true
}
http_code(){ curl -sS -L --max-time 8 -o /dev/null -w '%{http_code}' "$1" 2>/dev/null || printf '000'; }
maintenance_active(){
  [ -f "$EXTERNAL_UPDATE_LOCK" ] || return 1
  local now mtime age
  now="$(date +%s)"
  mtime="$(stat -c %Y "$EXTERNAL_UPDATE_LOCK" 2>/dev/null || stat -f %m "$EXTERNAL_UPDATE_LOCK" 2>/dev/null || echo 0)"
  case "$mtime" in ''|*[!0-9]*) mtime=0 ;; esac
  age=$((now-mtime))
  if [ "$age" -ge 0 ] && [ "$age" -le 300 ]; then return 0; fi
  rm -f "$EXTERNAL_UPDATE_LOCK" 2>/dev/null || true
  return 1
}
repair_allowed(){ # repair_allowed <service>
  # V17.1.7: đếm theo TỪNG dịch vụ. Bản cũ đếm MỌI event repair trong giờ
  # (kể cả event của watchdog ghi chung file events) nên một dịch vụ lỗi
  # lặp nuốt hết hạn mức của các dịch vụ còn lại (sự cố 08/11/2026).
  local service="${1:-global}" count prefix
  prefix="$(date +%Y-%m-%dT%H):"
  count=$(grep -F '"action":"repair"' "$EVENTS" 2>/dev/null | grep -F '"service":"'"$service"'"' | grep -F '"time":"'"$prefix" 2>/dev/null | wc -l | tr -d ' ')
  [ "${count:-0}" -lt "$MAX_REPAIRS_PER_HOUR" ]
}

# V17.1.35 (sự cố cập nhật PHP 01/01/2027): worker bash cập nhật PHP ghi
# trạng thái ra file; còn running/rolling_back và file còn tươi (<30 phút)
# thì Guardian tuyệt đối không restart PHP giữa chừng apt.
php_update_active(){
  [ -f "$PHP_UPDATE_STATE" ] || return 1
  grep -Eq '"status":"(running|rolling_back)"' "$PHP_UPDATE_STATE" 2>/dev/null || return 1
  local now mtime age
  now="$(date +%s)"
  mtime="$(stat -c %Y "$PHP_UPDATE_STATE" 2>/dev/null || stat -f %m "$PHP_UPDATE_STATE" 2>/dev/null || echo 0)"
  case "$mtime" in ''|*[!0-9]*) mtime=0 ;; esac
  age=$((now-mtime))
  [ "$age" -ge 0 ] && [ "$age" -le 1800 ]
}
# Nhận diện PHP engine còn tiến trình thật qua cmdline (không tin pidfile).
php_engine_running(){
  local d cmdline
  for d in /proc/[0-9]*; do
    cmdline="$(tr '\0' ' ' < "$d/cmdline" 2>/dev/null || true)"
    case "$cmdline" in
      *'php-fpm: master process'*|*'php-cgi'*'-b 127.0.0.1:9000'*|*'php'*'-S 127.0.0.1:9000'*) return 0 ;;
    esac
  done
  return 1
}
repair_php(){
  repair_allowed php || { event warn php repair 'Đã đạt giới hạn tự sửa trong một giờ.' 0; return 1; }
  maintenance_active && { event info php defer 'Đang có ứng dụng thực hiện hot update; Guardian không restart PHP dùng chung.' 1; return 0; }
  php_update_active && { event info php defer 'Worker đang cập nhật PHP; Guardian không restart PHP giữa chừng.' 1; return 0; }
  event warn php repair 'PHP upstream không phản hồi sau hai lần kiểm tra, bắt đầu phục hồi riêng PHP.' 1
  bash "$ROOT/scripts/tms-php-engine.sh" restart >>"$LOGDIR/guardian.log" 2>&1 9>&- || true
  sleep 1
  local p w
  p=$(http_code 'http://127.0.0.1:8888/')
  w=$(http_code 'http://127.0.0.1:8080/')
  if [ "$p" != 000 ] && [ "$p" != 502 ] && [ "$p" != 504 ] && [ "$w" != 502 ] && [ "$w" != 504 ]; then
    event info php recovered "Đã phục hồi PHP; panel=$p website=$w. Nginx/Tunnel không bị restart." 1; return 0
  fi
  event error php repair "Phục hồi PHP chưa thành công; panel=$p website=$w." 0
  # V17.1.0-beta.5: leo thang — PHP restart không đủ thì restart thêm Nginx
  # rồi kiểm tra lại (ca treo Nginx khiến panel 502 dù PHP khỏe; trước đây
  # Guardian chỉ lặp lại restart PHP cho tới khi cạn giới hạn tự sửa).
  event warn nginx repair 'PHP restart chưa khắc phục được; Guardian leo thang restart Nginx.' 1
  bash "$ROOT/scripts/tms-service-core.sh" nginx restart >>"$LOGDIR/guardian.log" 2>&1 9>&- || true
  sleep 1
  p=$(http_code 'http://127.0.0.1:8888/')
  w=$(http_code 'http://127.0.0.1:8080/')
  if [ "$p" != 000 ] && [ "$p" != 502 ] && [ "$p" != 504 ] && [ "$w" != 502 ] && [ "$w" != 504 ]; then
    event info nginx recovered "Đã phục hồi sau khi restart Nginx; panel=$p website=$w." 1; return 0
  fi
  event error nginx repair "Vẫn chưa phục hồi sau restart Nginx; panel=$p website=$w." 0; return 1
}
# pgrep không chắc có trên Termux: dò trực tiếp /proc cho cloudflared.
cloudflared_running(){
  local pid cmdline
  pid="$(cat "$STATE/cloudflare-hosting/tunnel.pid" 2>/dev/null || true)"
  if [ -n "$pid" ] && [ -d "/proc/$pid" ]; then
    cmdline="$(tr '\0' ' ' < "/proc/$pid/cmdline" 2>/dev/null || true)"
    case "$cmdline" in *cloudflared*) return 0 ;; esac
  fi
  for d in /proc/[0-9]*; do
    cmdline="$(tr '\0' ' ' < "$d/cmdline" 2>/dev/null || true)"
    case "$cmdline" in *cloudflared*connector*|*cloudflared*tunnel*) return 0 ;; esac
  done
  return 1
}
repair_tunnel(){
  repair_allowed tunnel || { event warn tunnel repair 'Đã đạt giới hạn tự sửa trong một giờ.' 0; return 1; }
  event warn tunnel repair 'Cloudflare Tunnel đã cấu hình nhưng cloudflared không chạy, tự khởi động lại.' 1
  bash "$ROOT/scripts/tms-cloudflare-tunnel.sh" start >>"$LOGDIR/guardian.log" 2>&1 9>&- || true
  sleep 2
  if cloudflared_running; then event info tunnel recovered 'Cloudflare Tunnel đã chạy lại.' 1; return 0; fi
  event error tunnel repair 'Khởi động lại Tunnel chưa thành công (có thể do mạng/DNS).' 0; return 1
}
repair_crond(){
  repair_allowed cron || return 1
  event warn cron repair 'crond không chạy dù có cron job bật, tự khởi động lại.' 1
  bash "$ROOT/scripts/tms-cron-engine.sh" start >>"$LOGDIR/guardian.log" 2>&1 9>&- || true
  return 0
}
upstream_bad(){
  local panel="$1" website="$2"
  [ "$panel" = 502 ] || [ "$panel" = 504 ] || [ "$panel" = 000 ] || [ "$website" = 502 ] || [ "$website" = 504 ]
}
confirm_upstream_failure(){
  local first_panel="$1" first_website="$2" panel2="$1" website2="$2"
  sleep 2
  [ "${CHECK_PANEL:-1}" = 1 ] && panel2=$(http_code 'http://127.0.0.1:8888/')
  [ "${CHECK_WEBSITE:-1}" = 1 ] && website2=$(http_code 'http://127.0.0.1:8080/')
  if upstream_bad "$panel2" "$website2"; then
    event error php unhealthy "Upstream lỗi liên tiếp; lần1 panel=$first_panel website=$first_website; lần2 panel=$panel2 website=$website2." 0
    return 0
  fi
  event info php recovered "Lỗi upstream chỉ thoáng qua; lần2 panel=$panel2 website=$website2. Không restart dịch vụ." 1
  return 1
}
check_once(){
  local panel website
  if ! bash "$ROOT/scripts/tms-service-core.sh" nginx status >/dev/null 2>&1; then
    event error nginx down 'Không tìm thấy tiến trình Nginx.' 0
    if [ "$AUTO_REPAIR" = 1 ] && nginx -t >/dev/null 2>&1; then nginx >>"$LOGDIR/guardian.log" 2>&1 9>&- && event info nginx recovered 'Đã khởi động lại Nginx.' 1; fi
  fi
  if [ "$AUTO_REPAIR" = 1 ] && ! php_update_active && ! maintenance_active && ! php_engine_running; then
    event warn php repair 'Không thấy tiến trình PHP engine, Guardian bật lại.' 1
    bash "$ROOT/scripts/tms-php-engine.sh" start >>"$LOGDIR/guardian.log" 2>&1 9>&- || true
  fi
  panel=skip; website=skip
  [ "${CHECK_PANEL:-1}" = 1 ] && panel=$(http_code 'http://127.0.0.1:8888/')
  [ "${CHECK_WEBSITE:-1}" = 1 ] && website=$(http_code 'http://127.0.0.1:8080/')
  if upstream_bad "$panel" "$website"; then
    if maintenance_active || php_update_active; then
      event info php defer "Phát hiện upstream tạm lỗi trong maintenance window; panel=$panel website=$website. Bỏ qua auto-repair vòng này." 1
    elif confirm_upstream_failure "$panel" "$website"; then
      [ "$AUTO_REPAIR" = 1 ] && repair_php || true
    fi
  fi
  DBMODE_G="$(cat "$HOME/.tms-os/db-mode" 2>/dev/null || echo mariadb)"
  if [ "${CHECK_DATABASE:-1}" = 1 ] && [ "$DBMODE_G" = "mariadb" ]; then
    if ! bash "$ROOT/scripts/tms-service-core.sh" mariadb status >/dev/null 2>&1; then
      event warn mariadb unhealthy 'MariaDB không phản hồi mysqladmin ping.' 0
      if [ "$AUTO_REPAIR" = 1 ]; then
        bash "$ROOT/scripts/tms-service-core.sh" mariadb start >>"$LOGDIR/guardian.log" 2>&1 9>&- || true
        event info mariadb repair 'Đã yêu cầu Unified Core khởi động MariaDB.' 1
      fi
    fi
  fi
  local disk
  disk=$(df -P "$HOME" 2>/dev/null | awk 'NR==2{gsub(/%/,"",$5);print $5}')
  [ -n "$disk" ] && [ "$disk" -ge 90 ] && event warn storage threshold "Dung lượng đã dùng ${disk}%." 0 || true
  # V17.1.0-beta.4: cảnh báo RAM thấp (giới hạn 1 lần/giờ) — nguyên nhân nghi
  # ngờ của các vụ tiến trình bị OOM kill (sự cố 14/10/2026).
  local mem_avail lowmem_last lowmem_now
  mem_avail="$(awk '/MemAvailable/{print $2}' /proc/meminfo 2>/dev/null || echo "")"
  if [ -n "$mem_avail" ] && [ "$mem_avail" -lt 102400 ]; then
    lowmem_now="$(date +%s)"
    lowmem_last="$(cat "$STATE/guardian-lowmem.warn" 2>/dev/null || echo 0)"
    case "$lowmem_last" in ''|*[!0-9]*) lowmem_last=0 ;; esac
    if [ $((lowmem_now - lowmem_last)) -gt 3600 ]; then
      event warn system memory "RAM khả dụng thấp (~$((mem_avail/1024))MB). Nguy cơ tiến trình bị OOM kill." 0
      echo "$lowmem_now" > "$STATE/guardian-lowmem.warn"
    fi
  fi
  if [ "${CHECK_TUNNEL:-1}" = 1 ] && [ -f "$STATE/cloudflare-hosting/config.json" ] && ! cloudflared_running; then
    [ "$AUTO_REPAIR" = 1 ] && repair_tunnel || event warn tunnel down 'Cloudflare Tunnel không chạy (auto repair tắt).' 0
  fi
  if [ "${CHECK_CRON:-1}" = 1 ] && [ -s "$STATE/cron-jobs.json" ] && ! bash "$ROOT/scripts/tms-cron-engine.sh" status >/dev/null 2>&1; then
    [ "$AUTO_REPAIR" = 1 ] && repair_crond || event warn cron down 'crond không chạy (auto repair tắt).' 0
  fi
  printf '{"updated_at":"%s","panel":"%s","website":"%s","nginx":%s,"php":%s,"mariadb":%s}\n' \
    "$(date -Iseconds)" "$panel" "$website" \
    "$(bash "$ROOT/scripts/tms-service-core.sh" nginx status >/dev/null 2>&1 && echo true || echo false)" \
    "$(bash "$ROOT/scripts/tms-service-core.sh" php status >/dev/null 2>&1 && echo true || echo false)" \
    "$(if [ "$DBMODE_G" = "sqlite" ]; then echo true; else bash "$ROOT/scripts/tms-service-core.sh" mariadb status >/dev/null 2>&1 && echo true || echo false; fi)" > "$STATE/guardian-status.json"
}
daemon(){
  # Mọi lệnh repair sinh daemon đều phải đóng fd 9 (9>&-) khi chạy, nếu
  # không daemon con (php-fpm/nginx/cloudflared) kế thừa fd và giữ flock
  # của Guardian vĩnh viễn sau khi Guardian chết -> không thể chạy lại.
  if command -v flock >/dev/null 2>&1; then exec 9>"$LOCKFILE"; flock -n 9 || exit 0; fi
  echo $$ > "$PIDFILE"
  # sleep chạy nền + wait để trap TERM chạy ngay: nếu sleep ở foreground,
  # bash hoãn trap tới khi sleep hết chu kỳ (30s), stop/restart tưởng daemon
  # đã chết trong khi nó vẫn giữ flock, daemon mới sinh ra chết ngay vì
  # không lấy được khóa và pidfile trỏ vào PID đã chết.
  trap 'rm -f "$PIDFILE"; exit 0' INT TERM
  trap 'rm -f "$PIDFILE"' EXIT
  event info guardian start "TMS Guardian bắt đầu, chu kỳ ${INTERVAL}s." 1
  # sleep phải đóng fd 9, nếu không nó kế thừa flock và giữ khóa thêm
  # trọn chu kỳ sau khi daemon đã thoát, daemon mới vẫn không lấy được khóa.
  while :; do check_once; sleep "$INTERVAL" 9>&- & wait $!; done
}
# V17.1.0-beta.4: kiểm tra daemon thật qua /proc/PID/cmdline thay vì chỉ
# kill -0, vì PID có thể đã được tái sử dụng bởi tiến trình khác sau khi
# daemon chết (pidfile stale) — lỗi này từng khiến Guardian không khởi động
# lại được dù không còn daemon nào chạy.
# V17.1.18: quét /proc tìm daemon Guardian thật. Pidfile có thể chứa PID
# cũ đã chết (mỗi lần start thất bại đều ghi đè $! của tiến trình con chết
# ngay vì flock), khi đó panel/watchdog tưởng Guardian đã dừng và thử khởi
# động lại mỗi phút trong khi daemon thật vẫn chạy (sự cố 26/12/2026).
scan_daemon_pid(){
  local d cmdline
  for d in /proc/[0-9]*; do
    [ "$d" = "/proc/$$" ] && continue
    cmdline="$(tr '\0' ' ' < "$d/cmdline" 2>/dev/null || true)"
    case "$cmdline" in *"tms-guardian.sh daemon"*) printf '%s\n' "${d#/proc/}"; return 0 ;; esac
  done
  return 1
}
guardian_daemon_running(){
  local pid cmdline
  pid="$(cat "$PIDFILE" 2>/dev/null || true)"
  if [ -n "$pid" ] && [ -d "/proc/$pid" ]; then
    cmdline="$(tr '\0' ' ' < "/proc/$pid/cmdline" 2>/dev/null || true)"
    case "$cmdline" in *"tms-guardian.sh daemon"*) return 0 ;; esac
  fi
  # Pidfile cũ/hỏng nhưng daemon thật vẫn sống: ghi lại PID đúng (tự lành)
  # thay vì báo dừng sai.
  pid="$(scan_daemon_pid || true)"
  if [ -n "$pid" ]; then printf '%s\n' "$pid" > "$PIDFILE" 2>/dev/null || true; return 0; fi
  return 1
}
case "${1:-status}" in
  daemon) daemon;;
  once) check_once;;
  start)
    [ "${ENABLED:-1}" = 1 ] || exit 0
    if guardian_daemon_running; then exit 0; fi
    rm -f "$PIDFILE"
    # Gọi qua bash thay vì thực thi trực tiếp "$0": gói cập nhật giải nén
    # trên thiết bị có thể làm mất quyền thực thi của script, khi đó nohup
    # "$0" chết ngay với Permission denied và Guardian không bao giờ chạy
    # (sự cố 26/12/2026, watchdog thử khởi động lại mỗi phút đều thất bại).
    nohup bash "$0" daemon >>"$LOGDIR/guardian.log" 2>&1 & echo $! > "$PIDFILE";;
  stop)
    # Chỉ tắt đúng daemon đã xác minh qua cmdline (quét /proc), không tin
    # pidfile mù quáng và không phụ thuộc pkill. Daemon bản cũ có thể hoãn
    # trap TERM hết chu kỳ sleep nên chờ ngắn rồi mới KILL đúng PID đó.
    stop_pid="$(scan_daemon_pid || true)"
    if [ -n "$stop_pid" ]; then
      kill -TERM "$stop_pid" 2>/dev/null || true
      stop_i=0
      while [ "$stop_i" -lt 5 ] && [ -d "/proc/$stop_pid" ]; do sleep 1; stop_i=$((stop_i+1)); done
      [ -d "/proc/$stop_pid" ] && kill -KILL "$stop_pid" 2>/dev/null || true
    fi
    rm -f "$PIDFILE";;
  restart) bash "$0" stop; sleep 0.5; bash "$0" start;;
  status) guardian_daemon_running;;
  *) exit 2;;
esac
