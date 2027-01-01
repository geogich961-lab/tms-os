<?php
declare(strict_types=1);

/**
 * MiioClient — điều khiển thiết bị Xiaomi qua giao thức miIO nội bộ (UDP 54321).
 *
 * PHP thuần, không thư viện ngoài: handshake hello lấy device id + timestamp,
 * mã hóa AES-128-CBC bằng khóa suy từ token thiết bị (key = MD5(token),
 * IV = MD5(key + token)), checksum MD5 ở header 32 byte.
 *
 * Ổ cắm Mi Smart Plug có hai họ lệnh tùy model/firmware:
 *  - Họ cũ (chuangmi.plug.v1/v2...): set_power ["on"|"off"], get_prop ["power"].
 *  - Họ MIoT (chuangmi.plug.m1/m3, cuco.plug...): set_properties/get_properties
 *    với siid=2, piid=1 (công tắc chính).
 * Client thử họ cũ trước, lỗi/không hỗ trợ thì tự chuyển MIoT.
 *
 * Token không bao giờ ghi vào log hay thông điệp lỗi.
 */
final class MiioClient
{
    private const PORT = 54321;
    private const MAGIC = 0x2131;

    private int $deviceId = 0;
    private int $stamp = 0;
    private int $requestId = 1;

    /** @var resource|null */
    private $socket = null;

    public function __construct(
        private string $ip,
        private string $tokenHex,
        private int $timeoutSeconds = 3,
    ) {
        $this->tokenHex = strtolower(trim($tokenHex));
        if (!preg_match('/^[0-9a-f]{32}$/', $this->tokenHex)) {
            throw new InvalidArgumentException('Token ổ cắm phải là 32 ký tự hex.');
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw new InvalidArgumentException('Địa chỉ IP ổ cắm không hợp lệ.');
        }
    }

    public static function validToken(string $tokenHex): bool
    {
        return (bool)preg_match('/^[0-9a-fA-F]{32}$/', trim($tokenHex));
    }

    /** Khóa AES + IV suy từ token, tách riêng để test vector. */
    public static function keyAndIv(string $tokenHex): array
    {
        $token = hex2bin(strtolower(trim($tokenHex)));
        $key = md5($token, true);
        $iv = md5($key . $token, true);
        return [$key, $iv];
    }

    public static function encryptPayload(string $plain, string $tokenHex): string
    {
        [$key, $iv] = self::keyAndIv($tokenHex);
        $cipher = openssl_encrypt($plain, 'aes-128-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) throw new RuntimeException('Không mã hóa được gói miIO.');
        return $cipher;
    }

    public static function decryptPayload(string $cipher, string $tokenHex): ?string
    {
        [$key, $iv] = self::keyAndIv($tokenHex);
        $plain = openssl_decrypt($cipher, 'aes-128-cbc', $key, OPENSSL_RAW_DATA, $iv);
        return $plain === false ? null : $plain;
    }

    /** Dựng gói miIO hoàn chỉnh (header 32 byte + payload mã hóa). */
    public static function buildPacket(int $deviceId, int $stamp, string $plain, string $tokenHex): string
    {
        $cipher = self::encryptPayload($plain, $tokenHex);
        $header = pack('nnN', self::MAGIC, 32 + strlen($cipher), 0)
            . pack('N', $deviceId) . pack('N', $stamp);
        $checksum = md5($header . hex2bin(strtolower(trim($tokenHex))) . $cipher, true);
        return $header . $checksum . $cipher;
    }

    /** Bóc gói miIO: kiểm tra magic + checksum, trả payload đã giải mã. */
    public static function parsePacket(string $packet, string $tokenHex): ?string
    {
        if (strlen($packet) < 32) return null;
        $magic = unpack('n', substr($packet, 0, 2))[1];
        if ($magic !== self::MAGIC) return null;
        $length = unpack('n', substr($packet, 2, 2))[1];
        if ($length < 32 || strlen($packet) < $length) return null;
        $cipher = substr($packet, 32, $length - 32);
        $expected = md5(substr($packet, 0, 16) . hex2bin(strtolower(trim($tokenHex))) . $cipher, true);
        if (!hash_equals($expected, substr($packet, 16, 16))) return null;
        if ($cipher === '') return '';
        return self::decryptPayload($cipher, $tokenHex);
    }

    /** Gửi một lệnh JSON, trả mảng kết quả đã giải mã. */
    public function command(string $method, array $params): array
    {
        $this->ensureHandshake();
        $payload = json_encode(
            ['id' => $this->requestId++, 'method' => $method, 'params' => $params],
            JSON_UNESCAPED_UNICODE
        );
        $packet = self::buildPacket($this->deviceId, $this->stamp, (string)$payload, $this->tokenHex);
        $this->send($packet);
        $response = $this->receive();
        if ($response === null) {
            throw new RuntimeException('Ổ cắm không phản hồi (kiểm tra IP, cùng mạng Wi-Fi và token).');
        }
        $plain = self::parsePacket($response, $this->tokenHex);
        if ($plain === null || $plain === '') {
            throw new RuntimeException('Phản hồi ổ cắm không giải mã được (token có thể sai).');
        }
        // Cập nhật timestamp thiết bị cho lệnh sau.
        $this->stamp = unpack('N', substr($response, 12, 4))[1];
        $data = json_decode(rtrim($plain, "\0"), true);
        if (!is_array($data)) throw new RuntimeException('Phản hồi ổ cắm không đọc được.');
        return $data;
    }

    /** Trạng thái bật/tắt hiện tại, null nếu không đọc được. */
    public function powerState(): ?bool
    {
        try {
            $r = $this->command('get_prop', ['power']);
            $v = $r['result'][0] ?? null;
            if ($v === 'on') return true;
            if ($v === 'off') return false;
        } catch (Throwable) {
        }
        try {
            $r = $this->command('get_properties', [['siid' => 2, 'piid' => 1]]);
            $v = $r['result'][0]['value'] ?? null;
            if (is_bool($v)) return $v;
        } catch (Throwable) {
        }
        return null;
    }

    /** Bật/tắt ổ cắm; ném RuntimeException khi cả hai họ lệnh đều thất bại. */
    public function setPower(bool $on): void
    {
        $errors = [];
        try {
            $r = $this->command('set_power', [$on ? 'on' : 'off']);
            if (($r['result'][0] ?? null) === 'ok') return;
            $errors[] = 'set_power: ' . json_encode($r['error'] ?? $r['result'] ?? null);
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
        try {
            $r = $this->command('set_properties', [['siid' => 2, 'piid' => 1, 'value' => $on]]);
            if (($r['result'][0]['code'] ?? null) === 0) return;
            $errors[] = 'set_properties: ' . json_encode($r['error'] ?? $r['result'] ?? null);
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
        throw new RuntimeException('Không điều khiển được ổ cắm. ' . implode(' · ', $errors));
    }

    public function close(): void
    {
        if (is_resource($this->socket)) fclose($this->socket);
        $this->socket = null;
    }

    private function ensureHandshake(): void
    {
        if ($this->deviceId !== 0) return;
        // Gói hello: magic + độ dài 32, phần còn lại 0xff.
        $hello = pack('nn', self::MAGIC, 32) . str_repeat("\xff", 28);
        $this->send($hello);
        $response = $this->receive();
        if ($response === null || strlen($response) < 32) {
            throw new RuntimeException('Không nối được ổ cắm tại ' . $this->ip . ' (kiểm tra IP và cùng mạng Wi-Fi).');
        }
        $this->deviceId = unpack('N', substr($response, 8, 4))[1];
        $this->stamp = unpack('N', substr($response, 12, 4))[1];
        if ($this->deviceId === 0) {
            throw new RuntimeException('Ổ cắm trả lời handshake không hợp lệ.');
        }
    }

    private function socket()
    {
        if (!is_resource($this->socket)) {
            $socket = @stream_socket_client(
                'udp://' . $this->ip . ':' . self::PORT, $errno, $errstr, $this->timeoutSeconds
            );
            if ($socket === false) {
                throw new RuntimeException('Không mở được kết nối UDP tới ổ cắm.');
            }
            stream_set_timeout($socket, $this->timeoutSeconds);
            $this->socket = $socket;
        }
        return $this->socket;
    }

    private function send(string $packet): void
    {
        if (@fwrite($this->socket(), $packet) === false) {
            throw new RuntimeException('Không gửi được lệnh tới ổ cắm.');
        }
    }

    private function receive(): ?string
    {
        $data = @fread($this->socket(), 4096);
        return ($data === false || $data === '') ? null : $data;
    }
}
