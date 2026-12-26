<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'iot_penyiraman');
define('DB_USER', getenv('DB_USER') ?: 'iot_user');
define('DB_PASS', getenv('DB_PASS') ?: 'ganti_dengan_password');

set_exception_handler(static function (Throwable $e): void {
    error_log($e->getMessage());
    jsonResponse(['message' => 'Internal server error.'], 500);
});

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Pastikan sesi MySQL selaras dengan WIB agar tidak selisih 7 jam dengan PHP
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        jsonResponse(['message' => 'Request body kosong.'], 400);
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        jsonResponse(['message' => 'Format JSON tidak valid.'], 400);
    }
    return $data;
}

function requireMethod(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        jsonResponse(['message' => "Method harus {$method}."], 405);
    }
}

function parseBoolStrict(mixed $value): ?bool
{
    if (is_bool($value)) {
        return $value;
    }
    if ($value === 1 || $value === '1') {
        return true;
    }
    if ($value === 0 || $value === '0') {
        return false;
    }
    return null;
}

function parseIntStrict(mixed $value): ?int
{
    if (is_int($value)) {
        return $value;
    }
    if (is_string($value) && preg_match('/^-?\d+$/', trim($value)) === 1) {
        return (int) trim($value);
    }
    return null;
}

function parseOptionalDatetime(?string $value): ?string
{
    if ($value === null || trim($value) === '') {
        return null;
    }
    try {
        $dt = new DateTimeImmutable($value);
        return $dt->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('Y-m-d H:i:s');
    } catch (Throwable) {
        return null;
    }
}

function getRequestHeaderValue(string $name): string
{
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    if (!empty($_SERVER[$serverKey]) && is_string($_SERVER[$serverKey])) {
        return trim($_SERVER[$serverKey]);
    }
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $key => $val) {
            if (strcasecmp((string) $key, $name) === 0 && is_string($val)) {
                return trim($val);
            }
        }
    }
    return '';
}

function authenticateDevice(): array
{
    $token = getRequestHeaderValue('X-Device-Token');
    if ($token === '') {
        jsonResponse(['message' => 'Missing X-Device-Token header.'], 401);
    }

    $stmt = db()->prepare(
        'SELECT id, device_code, api_token, threshold_min, threshold_max, max_watering_sec
         FROM devices
         WHERE api_token = :token
         LIMIT 1'
    );
    $stmt->execute(['token' => $token]);
    $device = $stmt->fetch();

    if (!$device || !hash_equals($device['api_token'], $token)) {
        jsonResponse(['message' => 'Invalid device token.'], 401);
    }

    return $device;
}

function findDeviceForDashboard(?string $deviceCode = null): array
{
    $columns = 'id, name, device_code, threshold_min, threshold_max, max_watering_sec,
                last_moisture, pump_state, valve_state, last_seen_at';

    if ($deviceCode !== null && trim($deviceCode) !== '') {
        $stmt = db()->prepare("SELECT {$columns} FROM devices WHERE device_code = :code LIMIT 1");
        $stmt->execute(['code' => trim($deviceCode)]);
    } else {
        $stmt = db()->query("SELECT {$columns} FROM devices ORDER BY id ASC LIMIT 1");
    }

    $device = $stmt ? $stmt->fetch() : false;
    if (!$device) {
        jsonResponse(['message' => 'Perangkat belum terdaftar.'], 404);
    }

    return $device;
}

function formatConfig(array $device): array
{
    return [
        'device_code' => $device['device_code'],
        'threshold_min' => (int) $device['threshold_min'],
        'threshold_max' => (int) $device['threshold_max'],
        'max_watering_sec' => (int) $device['max_watering_sec'],
    ];
}
