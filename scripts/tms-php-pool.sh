#!/data/data/com.termux/files/usr/bin/bash
# V17.1.33: pool PHP đặt riêng cho từng website.
# Kho chính thức Termux chỉ có một gói php; bản PHP khác (nếu có) phải đặt
# trong ~/.tms-os/php-versions/<id>/{bin,sbin}/php-fpm|php-cgi. Mỗi bản chạy
# một cổng fastcgi riêng từ 9010 theo thứ tự id, khớp PhpManagerService.
# Panel luôn ở PHP hệ thống cổng 9000, script này không đụng cổng đó.
set -u
HOME="${HOME:-/data/data/com.termux/files/home}"
STATE="$HOME/.tms-os"
VERSIONS_DIR="$STATE/php-versions"
LOG_DIR="$HOME/logs/services"
mkdir -p "$STATE" "$LOG_DIR" "$STATE/tmp"
export TMPDIR="${TMPDIR:-$STATE/tmp}" TMP="${TMP:-$STATE/tmp}" TEMP="${TEMP:-$STATE/tmp}"

list_ids(){
  [ -d "$VERSIONS_DIR" ] || return 0
  for d in "$VERSIONS_DIR"/*/; do
    [ -d "$d" ] || continue
    id="$(basename "$d")"
    case "$id" in ''|system|*[!a-zA-Z0-9._-]*) continue ;; esac
    if [ -x "$d/bin/php-fpm" ] || [ -x "$d/sbin/php-fpm" ] || [ -x "$d/bin/php-cgi" ]; then
      printf '%s\n' "$id"
    fi
  done | sort
}

binary_for(){
  local dir="$VERSIONS_DIR/$1"
  for rel in bin/php-fpm sbin/php-fpm bin/php-cgi; do
    if [ -x "$dir/$rel" ]; then printf '%s' "$dir/$rel"; return 0; fi
  done
  return 1
}

port_for(){
  local target="$1" index=0 id
  while IFS= read -r id; do
    if [ "$id" = "$target" ]; then printf '%s' $((9010 + index)); return 0; fi
    index=$((index + 1))
  done <<EOF
$(list_ids)
EOF
  return 1
}

# Chỉ nhận PID khi cmdline xác minh đúng binary + cổng của pool này.
# Tuyệt đối không giết mù theo pidfile (luật V17.1.19).
verified_pid(){
  local id="$1" port="$2" binary="$3" pid cmd
  pid="$(cat "$STATE/php-pool-$id.pid" 2>/dev/null || true)"
  case "$pid" in ''|*[!0-9]*) return 0 ;; esac
  [ -r "/proc/$pid/cmdline" ] || return 0
  cmd="$(tr '\0' ' ' < "/proc/$pid/cmdline" 2>/dev/null || true)"
  case "$cmd" in
    *"$binary"*|*"php-fpm: master process"*"php-pool-$id"*|*"php-cgi"*"-b 127.0.0.1:$port"*) printf '%s' "$pid" ;;
  esac
}

start_one(){
  local id="$1" binary port pid cfg
  binary="$(binary_for "$id")" || { echo "[ERROR] Không tìm thấy php-fpm/php-cgi cho PHP đặt riêng: $id" >&2; return 1; }
  port="$(port_for "$id")" || return 1
  pid="$(verified_pid "$id" "$port" "$binary")"
  if [ -n "$pid" ]; then echo "PHP pool $id đã chạy (PID $pid, cổng $port)."; return 0; fi
  # Bản trích xuất .deb (PHP 7.4 TUR) mang thư viện riêng trong usr/lib;
  # extension_dir phải trỏ vào bản riêng, không dùng extension của PHP hệ thống.
  local libpath="$VERSIONS_DIR/$id/usr/lib:$VERSIONS_DIR/$id/usr/lib/openssl-1.1:$HOME/../usr/lib"
  local extdir="$VERSIONS_DIR/$id/usr/lib/php"
  case "$binary" in
    *php-fpm)
      cfg="$STATE/php-pool-$id.conf"
      cat > "$cfg" <<CFG
[global]
daemonize = no
error_log = $LOG_DIR/php-pool-$id.log
pid = $STATE/php-pool-$id.fpm.pid
[www]
listen = 127.0.0.1:$port
pm = static
pm.max_children = 2
pm.max_requests = 300
request_terminate_timeout = 120s
clear_env = no
php_admin_value[upload_max_filesize] = 100M
php_admin_value[post_max_size] = 110M
php_admin_value[extension_dir] = $extdir
CFG
      nohup env -u LD_PRELOAD LD_LIBRARY_PATH="$libpath" PHP_INI_SCAN_DIR=/dev/null "$binary" -n -d "extension_dir=$extdir" -F -y "$cfg" >>"$LOG_DIR/php-pool-$id.log" 2>&1 &
      ;;
    *)
      nohup env -u LD_PRELOAD LD_LIBRARY_PATH="$libpath" PHP_INI_SCAN_DIR=/dev/null PHP_FCGI_CHILDREN=2 PHP_FCGI_MAX_REQUESTS=0 \
        "$binary" -n -d "extension_dir=$extdir" -d upload_max_filesize=100M -d post_max_size=110M -b "127.0.0.1:$port" >>"$LOG_DIR/php-pool-$id.log" 2>&1 &
      ;;
  esac
  echo $! > "$STATE/php-pool-$id.pid"
  sleep 0.8
  if kill -0 "$(cat "$STATE/php-pool-$id.pid")" 2>/dev/null; then
    echo "Đã bật PHP pool $id cổng $port."
    return 0
  fi
  echo "[ERROR] PHP pool $id không khởi động được, xem $LOG_DIR/php-pool-$id.log" >&2
  return 1
}

stop_one(){
  local id="$1" binary port pid i
  binary="$(binary_for "$id" || true)"
  port="$(port_for "$id" || echo 0)"
  pid="$(verified_pid "$id" "$port" "$binary")"
  if [ -z "$pid" ]; then
    rm -f "$STATE/php-pool-$id.pid"
    echo "PHP pool $id không chạy."
    return 0
  fi
  kill -TERM "$pid" 2>/dev/null || true
  i=0
  while [ "$i" -lt 25 ] && kill -0 "$pid" 2>/dev/null; do sleep 0.2; i=$((i + 1)); done
  if kill -0 "$pid" 2>/dev/null; then
    # Xác minh lại cmdline ngay trước khi KILL, PID có thể đã bị cấp lại.
    if [ "$(verified_pid "$id" "$port" "$binary")" = "$pid" ]; then kill -KILL "$pid" 2>/dev/null || true; fi
  fi
  rm -f "$STATE/php-pool-$id.pid"
  echo "Đã tắt PHP pool $id."
}

case "${1:-}" in
  start) start_one "${2:?Thiếu id phiên bản PHP}" ;;
  stop) stop_one "${2:?Thiếu id phiên bản PHP}" ;;
  restart) stop_one "${2:?Thiếu id phiên bản PHP}"; start_one "$2" ;;
  start-all) rc=0; for id in $(list_ids); do start_one "$id" || rc=1; done; exit $rc ;;
  restart-all) rc=0; for id in $(list_ids); do stop_one "$id"; start_one "$id" || rc=1; done; exit $rc ;;
  list) for id in $(list_ids); do echo "$id $(port_for "$id") $(binary_for "$id")"; done ;;
  *) echo "Cách dùng: $0 start|stop|restart <id> | start-all | restart-all | list" >&2; exit 2 ;;
esac
