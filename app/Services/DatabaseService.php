<?php
declare(strict_types=1);

final class DatabaseService
{
    private string $home;
    private string $driver;
    private string $clientConfig;
    private string $sqliteDb;

    public function __construct()
    {
        $this->home = getenv('HOME') ?: '/data/data/com.termux/files/home';
        $this->clientConfig = $this->home . '/.tms-os/mariadb-client.cnf';
        $this->sqliteDb = $this->home . '/.tms-os/data/tms.db';

        // V14.0.3: dual-mode database — sqlite (khuyến nghị cho mini VPS) hoặc mariadb.
        $modeFile = $this->home . '/.tms-os/db-mode';
        $mode = is_file($modeFile) ? trim((string)@file_get_contents($modeFile)) : '';
        if ($mode === 'sqlite') {
            $this->driver = 'sqlite';
            return;
        }
        $this->driver = 'mariadb';

        if (!is_file($this->clientConfig)) {
            throw new RuntimeException(
                'Chưa có cấu hình MariaDB. Hãy chạy lại bộ cài hoặc scripts/repair.sh.'
            );
        }
    }

    public function getDriver(): string
    {
        return $this->driver;
    }

    public function all(): array
    {
        if ($this->driver === 'sqlite') {
            return $this->allSqlite();
        }
        $output = $this->queryLines('SHOW DATABASES');
        $skip = ['information_schema', 'performance_schema', 'mysql', 'sys'];

        return array_values(array_filter(
            array_map('trim', $output),
            static fn(string $name): bool => $name !== '' && !in_array($name, $skip, true)
        ));
    }

    /**
     * V17.1.23: quét SQLite quản lý (.tms-os/data/db) + mọi file SQLite thật
     * trong toàn bộ thư mục website (đệ quy tối đa 5 cấp). Trước đây chỉ quét
     * ~/websites/<site>/public sâu 3 cấp nên sót file thật như
     * qlkho/app/data/kho.db, home/data/landing.sqlite (đo trên Xperia 27/12/2026).
     */
    public function allSqlite(): array
    {
        $items = [];
        $dir = $this->home . '/.tms-os/data/db';
        if (is_dir($dir)) {
            foreach (scandir($dir) ?: [] as $f) {
                if ($f === '.' || $f === '..' || !is_file($dir . '/' . $f)) {
                    continue;
                }
                if (!$this->isSqliteFile($dir . '/' . $f)) {
                    continue;
                }
                $items[] = $this->sqliteItem($dir . '/' . $f, 'managed', '');
            }
        }
        $sitesDir = $this->home . '/websites';
        $skipDirs = ['node_modules', 'vendor', '.git', 'cache'];
        if (is_dir($sitesDir)) {
            foreach (scandir($sitesDir) ?: [] as $site) {
                if ($site === '.' || $site === '..' || !is_dir($sitesDir . '/' . $site)) {
                    continue;
                }
                foreach ($this->findSqliteFiles($sitesDir . '/' . $site, 5, $skipDirs) as $f) {
                    $items[] = $this->sqliteItem($f, 'website', $site);
                }
            }
        }
        usort($items, static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
        return $items;
    }

    private function sqliteItem(string $path, string $source, string $site): array
    {
        $name = pathinfo($path, PATHINFO_FILENAME);
        $rel = str_starts_with($path, $this->home . '/') ? '~/' . substr($path, strlen($this->home) + 1) : $path;
        return [
            'name' => $name,
            'source' => $source,
            'path' => $path,
            'rel_path' => $rel,
            'site' => $site,
            'size' => (int)@filesize($path),
            'mtime' => (int)@filemtime($path),
            'tables' => $this->sqliteTableCount($path),
            'db_key' => $source === 'website' ? 'w__' . $site . '__' . md5($path) : 'm__' . $name,
        ];
    }

    /** File SQLite thật: header "SQLite format 3" (file 0 byte là database mới tạo). */
    private function isSqliteFile(string $path): bool
    {
        $ext = strtolower((string)pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, ['sqlite3', 'sqlite', 'db'], true) || !is_file($path)) {
            return false;
        }
        if ((int)@filesize($path) === 0) {
            return true;
        }
        $head = (string)@file_get_contents($path, false, null, 0, 15);
        return str_starts_with($head, 'SQLite format 3');
    }

    /** Đếm bảng bằng sqlite3 CLI ở chế độ chỉ đọc; lỗi thì trả null (hiển thị —). */
    private function sqliteTableCount(string $path): ?int
    {
        if ((int)@filesize($path) === 0) {
            return 0;
        }
        $uri = 'file:' . $path . '?mode=ro';
        $command = 'sqlite3 -readonly ' . escapeshellarg($uri)
            . ' ' . escapeshellarg("SELECT count(*) FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'") . ' 2>/dev/null';
        exec($command, $output, $code);
        if ($code !== 0 || !isset($output[0]) || !is_numeric(trim($output[0]))) {
            return null;
        }
        return (int)trim($output[0]);
    }

    /**
     * Tìm file SQLite trong thư mục, giới hạn độ sâu — tránh thư mục nặng.
     */
    private function findSqliteFiles(string $dir, int $maxDepth, array $skipDirs): array
    {
        $found = [];
        if (!is_dir($dir) || $maxDepth < 0) {
            return $found;
        }
        foreach (scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $p = $dir . '/' . $f;
            if (is_dir($p) && !is_link($p)) {
                if (in_array($f, $skipDirs, true)) {
                    continue;
                }
                foreach ($this->findSqliteFiles($p, $maxDepth - 1, $skipDirs) as $foundFile) {
                    $found[] = $foundFile;
                }
                continue;
            }
            if (is_file($p) && $this->isSqliteFile($p)) {
                $found[] = $p;
            }
        }
        return $found;
    }

    /** Chỉ cho thao tác trên file thuộc danh sách quét/TMS quản lý (chống path traversal). */
    public function resolveScannedSqlite(string $path): string
    {
        $real = realpath($path);
        if ($real === false) {
            throw new RuntimeException('File cơ sở dữ liệu không tồn tại.');
        }
        foreach ($this->allSqlite() as $item) {
            if (realpath($item['path']) === $real) {
                return $real;
            }
        }
        throw new RuntimeException('File không thuộc danh sách cơ sở dữ liệu được quản lý.');
    }

    /** Danh sách website để gắn khi tạo cơ sở dữ liệu mới. */
    public function siteNames(): array
    {
        $sitesDir = $this->home . '/websites';
        $out = [];
        if (is_dir($sitesDir)) {
            foreach (scandir($sitesDir) ?: [] as $site) {
                if ($site !== '.' && $site !== '..' && is_dir($sitesDir . '/' . $site)) {
                    $out[] = $site;
                }
            }
        }
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);
        return $out;
    }

    /** Tạo cơ sở dữ liệu SQLite mới, gắn website (thư mục data của website) hoặc TMS quản lý. */
    public function createForSite(string $name, string $site): string
    {
        if ($this->driver !== 'sqlite') {
            throw new RuntimeException('Chức năng này chỉ dùng trong chế độ SQLite.');
        }
        $name = $this->name($name);
        if ($site === '') {
            $this->create($name);
            return $this->home . '/.tms-os/data/db/' . $name . '.sqlite3';
        }
        if (!in_array($site, $this->siteNames(), true)) {
            throw new RuntimeException('Website không tồn tại.');
        }
        $dir = $this->home . '/websites/' . $site . '/data';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Không thể tạo thư mục dữ liệu của website.');
        }
        $file = $dir . '/' . $name . '.sqlite3';
        if (is_file($file)) {
            throw new RuntimeException('Cơ sở dữ liệu đã tồn tại.');
        }
        $this->sqliteExec($file, 'SELECT 1');
        return $file;
    }

    /** Xóa file SQLite thuộc danh sách quét, sao lưu trước khi xóa. */
    public function dropByPath(string $path): string
    {
        $src = $this->resolveScannedSqlite($path);
        $backup = $this->exportByPath($src);
        if (!@unlink($src)) {
            throw new RuntimeException('Không thể xóa file cơ sở dữ liệu.');
        }
        @unlink($src . '-wal');
        @unlink($src . '-shm');
        return $backup;
    }

    /** Nhập SQL vào file SQLite thuộc danh sách quét, sao lưu trước khi ghi. */
    public function importByPath(string $path, array $file): string
    {
        $dst = $this->resolveScannedSqlite($path);
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Chưa chọn file SQL hoặc quá trình tải lên bị lỗi.');
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new RuntimeException('Không tìm thấy file SQL tạm.');
        }
        $backup = $this->exportByPath($dst);
        $command = 'sqlite3 ' . escapeshellarg($dst) . ' ".read ' . escapeshellarg($tmp) . '" 2>&1';
        exec($command, $output, $code);
        if ($code !== 0) {
            throw new RuntimeException("Nhập cơ sở dữ liệu thất bại (đã sao lưu trước khi nhập):\n" . implode("\n", $output));
        }
        return $backup;
    }

    /**
     * Mang một file SQLite của website về thư mục quản lý của TMS OS.
     */
    public function moveToManaged(string $sourcePath): array
    {
        if ($this->driver !== 'sqlite') {
            throw new RuntimeException('Chức năng này chỉ dùng trong chế độ SQLite.');
        }
        $sourcePath = $this->safePath((string)$sourcePath);
        if (!is_file($sourcePath)) {
            throw new RuntimeException('File database không tồn tại.');
        }
        $dir = $this->home . '/.tms-os/data/db';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Không thể tạo thư mục database.');
        }
        $base = pathinfo($sourcePath, PATHINFO_BASENAME);
        $dst = $dir . '/' . $base;
        if (is_file($dst)) {
            throw new RuntimeException("File '{$base}' đã tồn tại trong thư mục quản lý.");
        }
        if (!@copy($sourcePath, $dst)) {
            throw new RuntimeException('Không thể sao chép file database.');
        }
        @chmod($dst, 0600);
        return ['name' => pathinfo($base, PATHINFO_FILENAME), 'path' => $dst];
    }

    /**
     * Chặn path traversal — file SQLite phải nằm trong HOME của người dùng.
     */
    private function safePath(string $path): string
    {
        $real = realpath($path);
        if ($real === false || !str_starts_with($real, rtrim((string)realpath($this->home), '/') . '/')) {
            throw new RuntimeException('Đường dẫn database không hợp lệ.');
        }
        return $real;
    }

    public function create(string $name): void
    {
        if ($this->driver === 'sqlite') {
            $name = $this->name($name);
            // SQLite mode: mỗi database là một file trong thư mục data/db/.
            $dir = $this->home . '/.tms-os/data/db';
            if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
                throw new RuntimeException('Không thể tạo thư mục database.');
            }
            $file = $dir . '/' . $name . '.sqlite3';
            if (is_file($file)) {
                return; // đã tồn tại
            }
            $this->sqliteExec($file, 'SELECT 1');
            return;
        }
        $name = $this->name($name);
        $this->execute("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    public function drop(string $name): void
    {
        if ($this->driver === 'sqlite') {
            $name = $this->name($name);
            $file = $this->home . '/.tms-os/data/db/' . $name . '.sqlite3';
            if (is_file($file)) {
                @unlink($file);
            }
            return;
        }
        $name = $this->name($name);
        $this->execute("DROP DATABASE IF EXISTS `{$name}`");
    }

    public function createUserForDatabase(string $database, string $user, string $password): void
    {
        if ($this->driver === 'sqlite') {
            // SQLite không có khái niệm user riêng — lưu thông tin đăng nhập
            // vào file cấu hình để ghi nhớ (không bảo mật thực, chỉ để ghi nhận).
            if (strlen($password) < 8) {
                throw new RuntimeException('Mật khẩu database phải có ít nhất 8 ký tự.');
            }
            $creds = $this->home . '/.tms-os/data/sqlite-users.ini';
            $data = is_file($creds) ? (array)@parse_ini_file($creds) : [];
            $data[$this->name($user)] = [
                'database' => $this->name($database),
                'password' => (string)password_hash($password, PASSWORD_DEFAULT),
            ];
            $lines = [];
            foreach ($data as $u => $v) {
                $lines[] = "[{$u}]";
                $lines[] = "database = {$v['database']}";
                $lines[] = "password = {$v['password']}";
            }
            file_put_contents($creds, implode("\n", $lines));
            @chmod($creds, 0600);
            return;
        }
        $database = $this->name($database);
        $user = $this->name($user);

        if (strlen($password) < 8) {
            throw new RuntimeException('Mật khẩu database phải có ít nhất 8 ký tự.');
        }

        $quotedPassword = $this->quote($password);
        $escapedUser = str_replace('`', '``', $user);

        $sql = "CREATE USER IF NOT EXISTS `{$escapedUser}`@'localhost' IDENTIFIED BY {$quotedPassword};"
             . "ALTER USER `{$escapedUser}`@'localhost' IDENTIFIED BY {$quotedPassword};"
             . "GRANT ALL PRIVILEGES ON `{$database}`.* TO `{$escapedUser}`@'localhost';"
             . "FLUSH PRIVILEGES;";

        $this->execute($sql);
    }

    public function dropUser(string $user): void
    {
        $user = $this->name($user);
        $escapedUser = str_replace('`', '``', $user);
        $this->execute("DROP USER IF EXISTS `{$escapedUser}`@'localhost'; FLUSH PRIVILEGES;");
    }

    /**
     * V15.2.1: xuất SQLite theo đường dẫn file bất kỳ (database của website).
     */
    public function exportByPath(string $sourcePath): string
    {
        $src = $this->resolveScannedSqlite((string)$sourcePath);
        $dir = $this->home . '/backups/database';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Không thể tạo thư mục sao lưu database.');
        }
        $base = pathinfo($src, PATHINFO_FILENAME);
        $file = $dir . '/' . $base . '_' . date('Ymd_His') . '.sql';
        $command = 'sqlite3 ' . escapeshellarg($src) . ' ".dump" > ' . escapeshellarg($file) . ' 2>&1';
        exec($command, $output, $code);
        if ($code !== 0) {
            @unlink($file);
            throw new RuntimeException("Xuất database SQLite thất bại:\n" . implode("\n", $output));
        }
        @chmod($file, 0600);
        return $file;
    }

    public function export(string $name): string
    {
        $name = $this->name($name);
        $dir = $this->home . '/backups/database';

        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Không thể tạo thư mục sao lưu database.');
        }

        $file = $dir . '/' . $name . '_' . date('Ymd_His') . '.sql';
        if ($this->driver === 'sqlite') {
            $src = $this->home . '/.tms-os/data/db/' . $name . '.sqlite3';
            if (!is_file($src)) {
                throw new RuntimeException("Database SQLite không tồn tại: {$name}");
            }
            $command = 'sqlite3 ' . escapeshellarg($src) . ' ".dump" > ' . escapeshellarg($file) . ' 2>&1';
            exec($command, $output, $code);
            if ($code !== 0) {
                @unlink($file);
                throw new RuntimeException("Xuất database SQLite thất bại:\n" . implode("\n", $output));
            }
        } else {
            $command = 'mariadb-dump '
                . '--defaults-extra-file=' . escapeshellarg($this->clientConfig) . ' '
                . '--single-transaction --quick --routines --triggers '
                . escapeshellarg($name)
                . ' > ' . escapeshellarg($file) . ' 2>&1';

            exec($command, $output, $code);

            if ($code !== 0) {
                @unlink($file);
                throw new RuntimeException("Xuất database thất bại:\n" . implode("\n", $output));
            }
        }

        @chmod($file, 0600);
        return $file;
    }

    public function import(string $name, array $file): void
    {
        $name = $this->name($name);

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Chưa chọn file SQL hoặc quá trình tải lên bị lỗi.');
        }

        $tmp = (string)($file['tmp_name'] ?? '');

        if ($tmp === '' || !is_file($tmp)) {
            throw new RuntimeException('Không tìm thấy file SQL tạm.');
        }

        if ($this->driver === 'sqlite') {
            $dir = $this->home . '/.tms-os/data/db';
            if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
                throw new RuntimeException('Không thể tạo thư mục database.');
            }
            $dst = $dir . '/' . $name . '.sqlite3';
            if (is_file($dst) && $this->isSqliteFile($dst)) {
                $this->exportByPath($dst);
            }
            $command = 'sqlite3 ' . escapeshellarg($dst) . ' ".read ' . escapeshellarg($tmp) . '" 2>&1';
            exec($command, $output, $code);
            if ($code !== 0) {
                @unlink($dst);
                throw new RuntimeException("Nhập database SQLite thất bại:\n" . implode("\n", $output));
            }
            return;
        }
        $command = 'mariadb '
            . '--defaults-extra-file=' . escapeshellarg($this->clientConfig) . ' '
            . escapeshellarg($name)
            . ' < ' . escapeshellarg($tmp) . ' 2>&1';

        exec($command, $output, $code);

        if ($code !== 0) {
            throw new RuntimeException("Nhập database thất bại:\n" . implode("\n", $output));
        }
    }

    public function testConnection(): bool
    {
        try {
            $this->queryLines('SELECT 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function execute(string $sql): void
    {
        if ($this->driver === 'sqlite') {
            $this->sqliteExec($this->sqliteDb, $sql);
            return;
        }
        $command = 'mariadb '
            . '--defaults-extra-file=' . escapeshellarg($this->clientConfig) . ' '
            . '--batch --skip-column-names '
            . '-e ' . escapeshellarg($sql) . ' 2>&1';

        exec($command, $output, $code);

        if ($code !== 0) {
            throw new RuntimeException(
                trim(implode("\n", $output)) ?: 'MariaDB trả về lỗi không xác định.'
            );
        }
    }

    private function sqliteExec(string $dbFile, string $sql): void
    {
        $dir = dirname($dbFile);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Không thể tạo thư mục chứa database SQLite.');
        }
        if (!is_file($dbFile)) {
            touch($dbFile);
            chmod($dbFile, 0600);
        }
        $command = 'sqlite3 ' . escapeshellarg($dbFile) . ' ' . escapeshellarg($sql) . ' 2>&1';
        exec($command, $output, $code);
        if ($code !== 0) {
            throw new RuntimeException(
                trim(implode("\n", $output)) ?: 'SQLite trả về lỗi không xác định.'
            );
        }
    }

    private function queryLines(string $sql): array
    {
        if ($this->driver === 'sqlite') {
            $dbFile = $this->sqliteDb;
            if (!is_file($dbFile)) {
                if (!touch($dbFile) || !chmod($dbFile, 0600)) {
                    throw new RuntimeException('Không thể tạo file database SQLite.');
                }
            }
            $command = 'sqlite3 ' . escapeshellarg($dbFile) . ' ' . escapeshellarg($sql) . ' 2>&1';
            exec($command, $output, $code);
            if ($code !== 0) {
                throw new RuntimeException(
                    trim(implode("\n", $output)) ?: 'Không truy cập được database SQLite.'
                );
            }
            return $output;
        }
        $command = 'mariadb '
            . '--defaults-extra-file=' . escapeshellarg($this->clientConfig) . ' '
            . '--batch --skip-column-names '
            . '-e ' . escapeshellarg($sql) . ' 2>&1';

        exec($command, $output, $code);

        if ($code !== 0) {
            throw new RuntimeException(
                trim(implode("\n", $output)) ?: 'Không kết nối được MariaDB.'
            );
        }

        return $output;
    }

    private function name(string $name): string
    {
        if (!preg_match('/^[A-Za-z0-9_]{1,48}$/', $name)) {
            throw new RuntimeException('Tên database hoặc tài khoản database không hợp lệ.');
        }

        return $name;
    }

    private function quote(string $value): string
    {
        return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
    }
}
