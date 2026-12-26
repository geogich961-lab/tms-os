#!/data/data/com.termux/files/usr/bin/bash
set -u
HOME="${HOME:-/data/data/com.termux/files/home}"
PREFIX="${PREFIX:-/data/data/com.termux/files/usr}"
STATE="$HOME/.tms-os"
LOG="$HOME/logs/services/php-engine.log"
PID="$STATE/php-engine.pid"
LEGACY_PID="$STATE/php-cgi.pid"
POLICY_FILE="$STATE/php-engine-policy"
ENGINE_TMPDIR="${TMPDIR:-$STATE/tmp}"
TERMUX_VAR_TMP="$PREFIX/var/tmp"
WEB_ROOT="${TMS_WEB_ROOT:-$HOME/tms-os/public}"

if ! mkdir -p "$STATE" "$(dirname "$LOG")" "$ENGINE_TMPDIR" "$TERMUX_VAR_TMP" "$PREFIX/var/run"; then
  echo '[ERROR] Không thể tạo thư mục runtime/temp cho PHP.' >&2
  exit 1
fi
chmod 700 "$STATE" "$ENGINE_TMPDIR" "$TERMUX_VAR_TMP" "$PREFIX/var/run" 2>/dev/null || true
if ! test -w "$ENGINE_TMPDIR" || ! test -w "$TERMUX_VAR_TMP"; then
  echo '[ERROR] PHP temp directory không ghi được.' >&2
  exit 1
fi
export TMPDIR="$ENGINE_TMPDIR" TMP="$ENGINE_TMPDIR" TEMP="$ENGINE_TMPDIR"

# V17.1.17: PHP engine trước đây chạy với -n (không php.ini) nên KHÔNG có
# opcache: mỗi request panel phải parse lại ~50 file PHP từ đầu. Nay sinh
# một ini runtime tối thiểu chỉ bật opcache (giữ nguyên tính chất -n: không
# nạp extension nào khác ngoài những gì PHP biên dịch sẵn) và dùng -c trỏ
# vào ini đó cho cả php-fpm/php-cgi/php-http. Không tìm thấy opcache.so thì
# ini vẫn hợp lệ và PHP chạy như cũ, chỉ là không có cache bytecode.
PHP_RUNTIME_INI="$STATE/php-runtime.ini"
write_php_runtime_ini(){
  local opcache_so="" candidate
  for candidate in "$PREFIX"/lib/php/extensions/*/opcache.so; do
    [ -f "$candidate" ] && { opcache_so="$candidate"; break; }
  done
  {
    [ -n "$opcache_so" ] && printf 'zend_extension=%s\n' "$opcache_so"
    printf '%s\n' \
      'opcache.enable=1' \
      'opcache.memory_consumption=64' \
      'opcache.interned_strings_buffer=8' \
      'opcache.max_accelerated_files=4000' \
      'opcache.validate_timestamps=1' \
      'opcache.revalidate_freq=2' \
      'opcache.save_comments=0'
  } > "$PHP_RUNTIME_INI" 2>/dev/null || true
  [ -f "$PHP_RUNTIME_INI" ]
}
php_ini_args(){
  if write_php_runtime_ini; then printf '%s' "-c $PHP_RUNTIME_INI"; else printf '%s' '-n'; fi
}

policy(){
  local value
  value="${TMS_COMPAT_ENGINE:-$(cat "$POLICY_FILE" 2>/dev/null || true)}"
  case "$value" in fastcgi|php-http) printf '%s' "$value" ;; *) printf 'fastcgi' ;; esac
}
mode(){ policy; }
master_pid(){ pgrep -f 'php-fpm: master process' 2>/dev/null | head -n1; }
wait_dead(){
  local pattern="$1" i=0
  while pgrep -f "$pattern" >/dev/null 2>&1 && [ "$i" -lt 25 ]; do sleep 0.2; i=$((i+1)); done
}

write_http_router(){
  # Nginx truyền X-TMS-Root khác nhau cho panel và từng website; chỉ nhận
  # giá trị từ Nginx local, sau đó canonicalize để chặn ../ path traversal.
  cat > "$STATE/php-http-router.php" <<'PHP_ROUTER'
<?php
$root = realpath($_SERVER['HTTP_X_TMS_ROOT'] ?? '');
$home = realpath(getenv('HOME') ?: '');
$allowed = array_filter([
    $home !== false ? realpath($home . '/tms-os/public') : false,
    $home !== false ? realpath($home . '/websites') : false,
]);
$rootAllowed = $root !== false && is_dir($root);
foreach ($allowed as $base) {
    if ($root === $base || strncmp($root, $base . DIRECTORY_SEPARATOR, strlen($base) + 1) === 0) { $rootAllowed = true; break; }
}
if (!$rootAllowed) { http_response_code(403); echo 'TMS root not allowed'; exit; }
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$relative = ltrim(rawurldecode($uri), '/');
$file = realpath($root . DIRECTORY_SEPARATOR . $relative);
$inside = $file !== false && ($file === $root || strncmp($file, $root . DIRECTORY_SEPARATOR, strlen($root) + 1) === 0);
if ($relative !== '' && $inside && is_file($file)) {
    // PHP built-in server chỉ có một document root (của panel). Vì website
    // TMS truyền root riêng qua header, không thể `return false`: PHP sẽ tìm
    // file trong root panel. Thực thi/đọc chính xác file đã canonicalize.
    if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'php') {
        $_SERVER['DOCUMENT_ROOT'] = $root;
        $_SERVER['SCRIPT_FILENAME'] = $file;
        $_SERVER['SCRIPT_NAME'] = '/' . $relative;
        $_SERVER['PHP_SELF'] = '/' . $relative;
        chdir(dirname($file));
        require $file;
        exit;
    }
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = [
        'html' => 'text/html; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'txt' => 'text/plain; charset=utf-8',
        'xml' => 'application/xml; charset=utf-8',
        'pdf' => 'application/pdf',
    ];
    if (isset($types[$extension])) header('Content-Type: ' . $types[$extension]);
    readfile($file);
    exit;
}
$index = $root . DIRECTORY_SEPARATOR . 'index.php';
if (!is_file($index)) { http_response_code(404); echo 'TMS index unavailable'; exit; }
require $index;
PHP_ROUTER
}

start_cgi(){
  pkill -9 -f 'php-cgi .* -b 127.0.0.1:9000' 2>/dev/null || true
  # V17.1.18: không dùng fuser -k theo cổng — trên Android nó giết cả
  # tiến trình không liên quan; các pkill theo cmdline ở trên đã đủ.
  # V17.1.7 (sự cố 08/11/2026): php-cgi trần có 2 mặc định nguy hiểm trên máy
  # không có php-fpm — ở đó nó là engine DUY NHẤT chứ không phải dự phòng tạm:
  # (1) PHP_FCGI_MAX_REQUESTS mặc định 500: đủ 500 request là php-cgi tự
  # thoát, và bare php-cgi không có tiến trình quản lý nào sinh lại nó ->
  # toàn bộ PHP (panel + mọi website) 502 cho tới lần tự sửa tiếp theo.
  # (2) Không có PHP_FCGI_CHILDREN: chỉ 1 tiến trình xử lý NỐI TIẾP mọi
  # request; một website tự làm mới liên tục (vd trang lô tô) đốt hết ngân
  # sách 500 request trong vài phút và một request chậm chặn tất cả.
  # Vá: pool nhỏ tự quản (manager tự hồi sinh children khi children chết)
  # + tắt hẳn giới hạn tự thoát.
  local cgi_children="${TMS_PHP_CGI_CHILDREN:-4}"
  case "$cgi_children" in ''|*[!0-9]*|0) cgi_children=4 ;; esac
  # Đồng nhất với compatibility probe: một số Android/Termux để LD_PRELOAD
  # trong môi trường phiên shell khiến PHP-CGI thoát ngay dù probe đã đạt.
  # upload/post size phải vượt kích thước TMS_OS_LATEST.zip (mặc định 2M/8M
  # khiến bước "Kiểm tra và lưu" từ chối gói cập nhật chính thức).
  nohup env -u LD_PRELOAD TMPDIR="$ENGINE_TMPDIR" TMP="$ENGINE_TMPDIR" TEMP="$ENGINE_TMPDIR" PHP_INI_SCAN_DIR=/dev/null PHP_FCGI_CHILDREN="$cgi_children" PHP_FCGI_MAX_REQUESTS=0 php-cgi $(php_ini_args) -d "sys_temp_dir=$ENGINE_TMPDIR" -d "upload_max_filesize=100M" -d "post_max_size=110M" -b 127.0.0.1:9000 >>"$LOG" 2>&1 &
  echo $! > "$PID"; cp "$PID" "$LEGACY_PID"; sleep 0.7; kill -0 "$(cat "$PID")" 2>/dev/null
}
start_http(){
  [ -d "$WEB_ROOT" ] || { echo "[ERROR] Web root không tồn tại: $WEB_ROOT" >&2; return 1; }
  write_http_router
  pkill -9 -f 'php .* -S 127.0.0.1:9000' 2>/dev/null || true
  # V17.1.18: không dùng fuser -k theo cổng — trên Android nó giết cả
  # tiến trình không liên quan; các pkill theo cmdline ở trên đã đủ.
  nohup env -u LD_PRELOAD TMPDIR="$ENGINE_TMPDIR" TMP="$ENGINE_TMPDIR" TEMP="$ENGINE_TMPDIR" PHP_INI_SCAN_DIR=/dev/null php $(php_ini_args) -d "sys_temp_dir=$ENGINE_TMPDIR" -d "upload_max_filesize=100M" -d "post_max_size=110M" -S 127.0.0.1:9000 -t "$WEB_ROOT" "$STATE/php-http-router.php" >>"$LOG" 2>&1 &
  echo $! > "$PID"; sleep 0.8; kill -0 "$(cat "$PID")" 2>/dev/null
}
start_fpm(){
  local cfg="$STATE/php-fpm-runtime.conf"
  cat > "$cfg" <<CFG
[global]
daemonize = no
error_log = $LOG
[www]
listen = 127.0.0.1:9000
pm = static
; V17.1.17: 2 worker khiến bấm chuyển trang lúc trang cũ còn tải ngầm là
; phải xếp hàng chờ (đo thực tế 3-4 giây). 4 worker khớp php-cgi dự phòng;
; worker nhàn rỗi dùng chung trang nhớ qua fork nên tốn RAM không đáng kể.
pm.max_children = 4
; V17.1.0-beta.5: worker chạy quá 300 request thì tái chế, request treo quá
; 120 giây thì bị cắt — tránh ca mọi worker kẹt vĩnh viễn làm panel 502/504
; dù tiến trình PHP vẫn "còn sống" (sự cố 07/11/2026).
pm.max_requests = 300
request_terminate_timeout = 120s
clear_env = no
php_admin_value[upload_max_filesize] = 100M
php_admin_value[post_max_size] = 110M
CFG
  rm -f "$PREFIX/var/run/php-fpm.pid" "$PREFIX/var/run/php-fpm.sock"
  env -u LD_PRELOAD TMPDIR="$ENGINE_TMPDIR" TMP="$ENGINE_TMPDIR" TEMP="$ENGINE_TMPDIR" PHP_INI_SCAN_DIR=/dev/null \
    php-fpm $(php_ini_args) -F -y "$cfg" >>"$LOG" 2>&1 &
  echo $! > "$PID"
  sleep 0.8
  kill -0 "$(cat "$PID")" 2>/dev/null
}
start_inner(){
  if [ "$(policy)" = 'php-http' ]; then start_http; return; fi
  # V17.1.7: máy không có binary php-fpm thì đi thẳng PHP-CGI — trước đây
  # MỌI lần start/restart đều cố spawn một binary không tồn tại rồi mới
  # chịu rơi về CGI, tốn một vòng thử vô ích và rải WARN khắp log.
  if command -v php-fpm >/dev/null 2>&1; then
    if start_fpm; then return 0; fi
    printf '%s\n' '[WARN] PHP-FPM không khởi động được; thử PHP-CGI.' >>"$LOG"
  fi
  start_cgi
}
# V17.1.19 (sự cố 26/12/2026): PID trong pidfile có thể đã cũ và bị hệ
# thống cấp lại cho tiến trình khác (server game) — chỉ giết khi cmdline
# xác minh đúng PHP Engine của TMS-OS, tuyệt đối không giết mù theo pidfile.
pidfile_engine_pid(){
  local p cmd
  p="$(cat "$PID" 2>/dev/null || true)"
  case "$p" in ''|*[!0-9]*) return 0 ;; esac
  [ -r "/proc/$p/cmdline" ] || return 0
  cmd="$(tr '\0' ' ' < "/proc/$p/cmdline" 2>/dev/null || true)"
  case "$cmd" in
    *'php-fpm: master process'*|*'php-cgi'*'-b 127.0.0.1:9000'*|*'php'*'-S 127.0.0.1:9000'*) printf '%s' "$p" ;;
  esac
}
stop_inner(){
  local p
  p="$(master_pid)"; [ -n "$p" ] && kill -TERM "$p" 2>/dev/null || true
  p="$(pidfile_engine_pid)"; [ -n "$p" ] && kill -TERM "$p" 2>/dev/null || true
  wait_dead 'php-fpm: master process'
  pgrep -f 'php-fpm: master process' >/dev/null 2>&1 && pkill -KILL -f 'php-fpm: master process' 2>/dev/null || true
  p="$(pidfile_engine_pid)"; [ -n "$p" ] && kill -9 "$p" 2>/dev/null || true
  pkill -9 -f 'php-cgi .* -b 127.0.0.1:9000' 2>/dev/null || true
  pkill -9 -f 'php .* -S 127.0.0.1:9000' 2>/dev/null || true
  # V17.1.18: không dùng fuser -k theo cổng — trên Android nó giết cả
  # tiến trình không liên quan; các pkill theo cmdline ở trên đã đủ.
  rm -f "$PID" "$LEGACY_PID" "$PREFIX/var/run/php-fpm.pid" "$PREFIX/var/run/php-fpm.sock"
}
restart_inner(){ stop_inner; sleep 0.5; start_inner; }
case "${1:-status}" in
  start) start_inner ;;
  stop) stop_inner ;;
  restart) restart_inner ;;
  status) mode ;;
  *) echo 'Cách dùng: tms-php-engine.sh {start|stop|restart|status}' >&2; exit 2 ;;
esac
