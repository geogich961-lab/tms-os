#!/data/data/com.termux/files/usr/bin/bash
# tms-php-update-worker.sh — cập nhật PHP hệ thống bằng bash độc lập (V17.1.36).
#
# V17.1.36: gốc rễ phụ thuộc của sự cố 01/01/2027 đã rõ — cập nhật chỉ nâng
# php/php-* (--only-upgrade) mà không nâng thư viện phụ thuộc, PHP 8.5.14 mới
# thiếu libssl.so.4 rồi libicuio.so.79 nên không chạy được, panel chết;
# khôi phục bằng apt-get upgrade toàn bộ 98 gói. Worker nay cài php/php-*
# không kèm --only-upgrade để apt kéo cả cây phụ thuộc mới, kiểm tra thiếu
# thư viện (php -v + ldd) trước khi restart engine, thiếu thì tự bổ sung
# phụ thuộc rồi kiểm tra lại, vẫn hỏng mới quay lại bản cũ.
#
# Sự cố 01/01/2027: cập nhật PHP chạy đồng bộ trong request panel, tự restart
# PHP engine đang phục vụ chính request đó; health check + rollback nằm trong
# tiến trình PHP sắp bị giết nên không bao giờ chạy, panel chết hẳn và
# Telegram /restart (vòng quét PHP) cũng chết theo. Worker này tách hẳn khỏi
# PHP engine: panel/cron chỉ phóng worker bằng nohup rồi trả lời ngay; mọi
# bước apt/restart/kiểm tra/quay lại bản cũ đều do bash làm, ghi trạng thái
# ra file để panel và Guardian đọc được kể cả khi PHP đã chết.
#
# Cách dùng:
#   bash tms-php-update-worker.sh run [--allow-branch]   # cập nhật ngay
#   bash tms-php-update-worker.sh auto                   # vòng tự động (chỉ bản vá, tôn trọng công tắc)
#   bash tms-php-update-worker.sh status                 # in trạng thái JSON
set -u
HOME="${HOME:-/data/data/com.termux/files/home}"
PREFIX="${PREFIX:-/data/data/com.termux/files/usr}"
ROOT="${TMS_ROOT:-$HOME/tms-os}"
STATE="$HOME/.tms-os"
CONFIG_DIR="$STATE/config"
STATE_FILE="$CONFIG_DIR/php-update-state.json"
CONFIG_FILE="$CONFIG_DIR/php-manager.json"
LOCK_FILE="$CONFIG_DIR/php-update.lock"
MAINTENANCE_LOCK="$STATE/external-update.lock"
LOG="${TMS_PHP_UPDATE_LOG:-$HOME/logs/services/php-manager.log}"
PANEL_URL="${TMS_PANEL_URL:-http://127.0.0.1:8888/login}"
export DEBIAN_FRONTEND=noninteractive
mkdir -p "$CONFIG_DIR" "$(dirname "$LOG")" "$STATE/backups"

log(){ printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$1" >> "$LOG"; }
json_escape(){ printf '%s' "$1" | sed 's/\\/\\\\/g;s/"/\\"/g'; }
write_state(){ # write_state <status> <message> [from] [to]
  local tmp="$STATE_FILE.tmp.$$"
  printf '{"status":"%s","message":"%s","from_version":"%s","to_version":"%s","updated_at":"%s","pid":%s}\n' \
    "$(json_escape "$1")" "$(json_escape "$2")" "$(json_escape "${3:-}")" "$(json_escape "${4:-}")" \
    "$(date -Iseconds 2>/dev/null || date)" "$$" > "$tmp" && mv "$tmp" "$STATE_FILE"
  # Maintenance lock cho Guardian: còn tươi thì Guardian không restart PHP
  # giữa chừng apt (đó là một đường làm hỏng gói đang cài dở).
  touch "$MAINTENANCE_LOCK" 2>/dev/null || true
}
clear_maintenance(){ rm -f "$MAINTENANCE_LOCK" 2>/dev/null || true; }

policy_field(){ # policy_field <package> <Installed|Candidate>
  apt-cache policy "$1" 2>/dev/null | awk -v k="$2:" '$1==k{print $2; exit}'
}
version_parts(){ printf '%s' "$1" | sed -n 's/^\([0-9]*\)\.\([0-9]*\)\.\([0-9]*\).*/\1 \2 \3/p'; }
classify(){ # classify <current> <candidate> -> none|patch|branch|downgrade|unknown
  local cur cand
  cur="$(version_parts "$1")"; cand="$(version_parts "$2")"
  [ -n "$cur" ] && [ -n "$cand" ] || { printf 'unknown'; return; }
  # shellcheck disable=SC2086
  set -- $cur; local c1=$1 c2=$2 c3=$3
  # shellcheck disable=SC2086
  set -- $cand; local n1=$1 n2=$2 n3=$3
  if [ "$n1" = "$c1" ] && [ "$n2" = "$c2" ] && [ "$n3" = "$c3" ]; then printf 'none'; return; fi
  if [ "$n1" -lt "$c1" ] || { [ "$n1" = "$c1" ] && [ "$n2" -lt "$c2" ]; } || { [ "$n1" = "$c1" ] && [ "$n2" = "$c2" ] && [ "$n3" -lt "$c3" ]; }; then
    printf 'downgrade'; return
  fi
  if [ "$n1" = "$c1" ] && [ "$n2" = "$c2" ]; then printf 'patch'; else printf 'branch'; fi
}
installed_packages(){
  dpkg-query -W -f='${Package} ${Status}\n' php 'php-*' 2>/dev/null \
    | awk '$2=="install" && $3=="ok" && $4=="installed"{print $1}' | sort -u
}
php_binary_ok(){ php -v >/dev/null 2>&1; }
missing_libraries(){ # in danh sách thư viện .so PHP đang thiếu (nếu nhận diện được)
  local out libs='' php_bin
  out="$(php -v 2>&1 || true)"
  libs="$(printf '%s\n' "$out" | grep -oE 'lib[A-Za-z0-9_.+-]+\.so(\.[0-9]+)*' 2>/dev/null | sort -u | tr '\n' ' ')"
  php_bin="$(command -v php 2>/dev/null || true)"
  if [ -n "$php_bin" ] && command -v ldd >/dev/null 2>&1; then
    libs="$libs $(ldd "$php_bin" 2>/dev/null | awk '/not found/{print $1}' | sort -u | tr '\n' ' ')"
  fi
  printf '%s' "$libs" | tr ' ' '\n' | awk 'NF && !seen[$0]++' | tr '\n' ' '
}
ensure_php_dependencies(){ # ensure_php_dependencies <packages> <installed> <candidate>
  # Kiểm tra trước khi restart engine: PHP mới thiếu thư viện phụ thuộc thì
  # tự cài bổ sung cây phụ thuộc (apt kéo theo khi cài php/php-*) rồi kiểm
  # tra lại, tối đa 2 vòng. Trả 0 khi php -v chạy và không thiếu thư viện.
  local packages="$1" installed="$2" candidate="$3" round=0 missing
  while :; do
    missing="$(missing_libraries)"
    if php_binary_ok && [ -z "$(printf '%s' "$missing" | tr -d ' ')" ]; then
      [ "$round" -gt 0 ] && log 'Đã bổ sung đủ phụ thuộc, PHP chạy lại bình thường.'
      return 0
    fi
    round=$((round+1))
    if [ "$round" -gt 2 ]; then
      log "PHP vẫn không chạy được sau $((round-1)) vòng bổ sung phụ thuộc (thiếu:${missing:- không rõ}); sẽ quay lại bản cũ."
      return 1
    fi
    log "PHP mới thiếu thư viện phụ thuộc (${missing:- không rõ tên}); bổ sung cây phụ thuộc vòng $round bằng apt-get install php/php-* + install -f."
    write_state running "PHP mới thiếu thư viện phụ thuộc (${missing:- đang kiểm tra}), đang bổ sung phụ thuộc…" "$installed" "$candidate"
    # Không --only-upgrade: apt phải được nâng cả thư viện phụ thuộc mới.
    # shellcheck disable=SC2086
    apt-get install -y -o Dpkg::Options::=--force-confold $packages >>"$LOG" 2>&1 || true
    apt-get install -f -y >>"$LOG" 2>&1 || true
    touch "$MAINTENANCE_LOCK" 2>/dev/null || true
  done
}
panel_ok(){
  local code
  code="$(curl -sS --max-time 8 -o /dev/null -w '%{http_code}' "$PANEL_URL" 2>/dev/null || printf '000')"
  case "$code" in 200|301|302|303|307|308) return 0 ;; *) return 1 ;; esac
}
health_ok(){ # thử lại vài vòng: engine vừa restart cần thời gian lên
  local i=0
  while [ "$i" -lt 6 ]; do
    php_binary_ok && panel_ok && return 0
    i=$((i+1)); sleep "${TMS_PHP_HEALTH_SLEEP:-3}"
    touch "$MAINTENANCE_LOCK" 2>/dev/null || true
  done
  return 1
}
restart_engine(){
  bash "$ROOT/scripts/tms-php-engine.sh" restart >>"$LOG" 2>&1 || true
  [ -f "$ROOT/scripts/tms-php-pool.sh" ] && bash "$ROOT/scripts/tms-php-pool.sh" restart-all >>"$LOG" 2>&1 || true
}
backup_config(){ # in ra thư mục sao lưu
  local dir="$STATE/backups/php-$(date +%Y%m%d-%H%M%S)" f
  mkdir -p "$dir"
  for f in "$PREFIX/etc/php.ini" "$PREFIX/etc/php-fpm.conf" "$STATE/php-runtime.ini" "$STATE/php-fpm-runtime.conf" "$STATE/php-engine-policy"; do
    [ -f "$f" ] && cp "$f" "$dir/" 2>/dev/null || true
  done
  printf '%s' "$dir"
}
restore_config(){
  local dir="$1" pair name target
  for pair in "php.ini:$PREFIX/etc/php.ini" "php-fpm.conf:$PREFIX/etc/php-fpm.conf" \
              "php-runtime.ini:$STATE/php-runtime.ini" "php-fpm-runtime.conf:$STATE/php-fpm-runtime.conf" \
              "php-engine-policy:$STATE/php-engine-policy"; do
    name="${pair%%:*}"; target="${pair#*:}"
    [ -f "$dir/$name" ] && cp "$dir/$name" "$target" 2>/dev/null || true
  done
}

run_update(){ # run_update <allow_branch 0|1>
  local allow_branch="$1"
  exec 9>"$LOCK_FILE"
  if command -v flock >/dev/null 2>&1 && ! flock -n 9; then
    log 'Bỏ qua: đang có vòng cập nhật PHP khác chạy.'
    printf 'SKIP: đang có vòng cập nhật PHP khác chạy.\n'; return 0
  fi
  write_state running 'Đang kiểm tra kho gói PHP…' '' ''
  apt-get update >>"$LOG" 2>&1 || log 'apt-get update lỗi, vẫn thử đọc kho gói hiện có.'
  local installed candidate kind
  installed="$(policy_field php Installed)"
  candidate="$(policy_field php Candidate)"
  [ "$installed" = '(none)' ] && installed=''
  [ "$candidate" = '(none)' ] && candidate=''
  if [ -z "$candidate" ]; then
    write_state failed 'Không đọc được phiên bản PHP từ kho gói.' "$installed" ''
    clear_maintenance; log 'Không đọc được ứng viên PHP từ kho gói.'; return 1
  fi
  kind="$(classify "${installed:-0.0.0}" "$candidate")"
  case "$kind" in
    none|downgrade)
      write_state idle "PHP $installed đã là bản mới nhất trong kho gói." "$installed" "$candidate"
      clear_maintenance; log "Không cần cập nhật PHP ($installed, kho $candidate, $kind)."; return 0 ;;
    unknown)
      write_state failed 'Không phân loại được bản cập nhật PHP.' "$installed" "$candidate"
      clear_maintenance; return 1 ;;
    branch)
      if [ "$allow_branch" != 1 ]; then
        write_state needs_confirmation "Kho gói đã sang nhánh PHP $candidate, cần xác nhận tay." "$installed" "$candidate"
        clear_maintenance; log "Bỏ qua nhảy nhánh PHP $installed -> $candidate (chưa xác nhận)."; return 0
      fi ;;
  esac

  local packages old_specs='' pkg ver
  packages="$(installed_packages)"
  [ -n "$packages" ] || packages='php'
  for pkg in $packages; do
    ver="$(policy_field "$pkg" Installed)"
    [ -n "$ver" ] && [ "$ver" != '(none)' ] && old_specs="$old_specs $pkg=$ver"
  done
  local backup_dir; backup_dir="$(backup_config)"
  printf '%s\n' "$old_specs" > "$backup_dir/packages.txt"
  log "Bắt đầu cập nhật PHP $installed -> $candidate ($kind) bằng worker bash; gói:$packages; sao lưu $backup_dir"
  write_state running "Đang cập nhật PHP $installed → $candidate…" "$installed" "$candidate"

  # Cài php/php-* KHÔNG kèm --only-upgrade để apt nâng cả cây thư viện phụ
  # thuộc (openssl, libicu…) lên bản PHP mới cần — thiếu bước này là gốc rễ
  # sự cố 01/01/2027 (libssl.so.4/libicuio.so.79 not found, panel chết).
  # shellcheck disable=SC2086
  if ! apt-get install -y -o Dpkg::Options::=--force-confold $packages >>"$LOG" 2>&1; then
    log 'apt cài gói PHP thất bại; thử sửa trạng thái gói dở dang (dpkg --configure -a, apt-get install -f).'
    dpkg --configure -a >>"$LOG" 2>&1 || true
    apt-get install -f -y >>"$LOG" 2>&1 || true
  fi

  # Kiểm tra thiếu thư viện TRƯỚC khi restart engine; thiếu thì tự bổ sung
  # phụ thuộc rồi kiểm tra lại, vẫn hỏng mới rơi xuống nhánh quay lại bản cũ.
  if ensure_php_dependencies "$packages" "$installed" "$candidate"; then
    restart_engine
  else
    log 'Bỏ qua restart engine vì PHP mới vẫn thiếu phụ thuộc; chuyển sang quay lại bản cũ.'
  fi
  if php_binary_ok && health_ok; then
    local now; now="$(policy_field php Installed)"
    write_state success "Đã cập nhật PHP lên ${now:-$candidate}, panel khỏe." "$installed" "${now:-$candidate}"
    clear_maintenance; log "Cập nhật PHP thành công: $installed -> ${now:-$candidate}."
    return 0
  fi

  log 'Sức khỏe sau cập nhật PHP không đạt; quay lại phiên bản gói cũ bằng apt trong worker bash.'
  write_state rolling_back 'Bản PHP mới không khỏe, đang quay lại bản cũ…' "$installed" "$candidate"
  local rollback_ok=0
  if [ -n "$old_specs" ]; then
    # shellcheck disable=SC2086
    if apt-get install -y --allow-downgrades -o Dpkg::Options::=--force-confold $old_specs >>"$LOG" 2>&1; then
      rollback_ok=1
    else
      dpkg --configure -a >>"$LOG" 2>&1 || true
      # shellcheck disable=SC2086
      apt-get install -y --allow-downgrades -o Dpkg::Options::=--force-confold $old_specs >>"$LOG" 2>&1 && rollback_ok=1
    fi
  fi
  restore_config "$backup_dir"
  restart_engine
  if [ "$rollback_ok" = 1 ] && health_ok; then
    write_state rolled_back "Bản PHP mới không khỏe nên đã quay lại $installed, panel ổn định." "$installed" "$candidate"
    clear_maintenance; log "Đã quay lại PHP $installed, panel khỏe."
    return 1
  fi
  write_state failed 'Cập nhật PHP hỏng và quay lại bản cũ chưa thành công. Cần khôi phục thủ công trong Termux (xem hướng dẫn trang Quản lý PHP).' "$installed" "$candidate"
  clear_maintenance
  log 'Cập nhật PHP hỏng, rollback chưa thành công; chờ khôi phục thủ công.'
  return 1
}

case "${1:-status}" in
  run) run_update "$([ "${2:-}" = '--allow-branch' ] && printf 1 || printf 0)" ;;
  auto)
    if grep -Eq '"auto_update"[[:space:]]*:[[:space:]]*true' "$CONFIG_FILE" 2>/dev/null; then
      run_update 0
    else
      printf 'SKIP: tự động cập nhật PHP đang tắt.\n'
    fi ;;
  status) cat "$STATE_FILE" 2>/dev/null || printf '{"status":"idle","message":"Chưa có vòng cập nhật PHP nào."}\n' ;;
  *) echo 'Cách dùng: tms-php-update-worker.sh {run [--allow-branch]|auto|status}' >&2; exit 2 ;;
esac
