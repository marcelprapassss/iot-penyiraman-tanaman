<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

requireMethod('GET');

$deviceCode = is_string($_GET['device_code'] ?? null) ? $_GET['device_code'] : null;
$device = findDeviceForDashboard($deviceCode);

$rangeMap = [
    '1h'  => '-1 hour',
    '24h' => '-24 hours',
    '7d'  => '-7 days',
];
$range = is_string($_GET['range'] ?? null) && isset($rangeMap[$_GET['range']])
    ? $_GET['range']
    : '1h';

$nowObj = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$since = $nowObj->modify($rangeMap[$range])->format('Y-m-d H:i:s');

$isOnline = false;
if (!empty($device['last_seen_at'])) {
    $lastSeenObj = new DateTimeImmutable($device['last_seen_at'], new DateTimeZone('Asia/Jakarta'));
    $isOnline = ($nowObj->getTimestamp() - $lastSeenObj->getTimestamp()) <= 60;
}

$pdo = db();

// Ambil nilai ADC terakhir (tetap tampil walau grafik rentang 1 jam kosong)
$latestStmt = $pdo->prepare(
    'SELECT raw_value FROM sensor_readings WHERE device_id = :id ORDER BY recorded_at DESC, id DESC LIMIT 1'
);
$latestStmt->execute(['id' => $device['id']]);
$latestReading = $latestStmt->fetch();
$lastRawValue = $latestReading && $latestReading['raw_value'] !== null
    ? (int) $latestReading['raw_value']
    : null;

// Ambil maks 200 titik terbaru dalam rentang lalu balik agar urut kronologis di grafik
$readingsStmt = $pdo->prepare(
    'SELECT raw_value, moisture_percent, pump_state, valve_state, recorded_at
     FROM sensor_readings
     WHERE device_id = :id AND recorded_at >= :since
     ORDER BY recorded_at DESC, id DESC
     LIMIT 200'
);
$readingsStmt->execute(['id' => $device['id'], 'since' => $since]);
$rawRows = array_reverse($readingsStmt->fetchAll());

$readings = array_map(static function (array $row) use ($range): array {
    $dt = new DateTimeImmutable($row['recorded_at'], new DateTimeZone('Asia/Jakarta'));
    return [
        'label' => $dt->format($range === '7d' ? 'd/m H:i' : 'H:i'),
        'recorded_at' => $row['recorded_at'],
        'moisture_percent' => (int) $row['moisture_percent'],
        'raw_value' => $row['raw_value'] !== null ? (int) $row['raw_value'] : null,
        'pump_state' => (bool) $row['pump_state'],
        'valve_state' => (bool) $row['valve_state'],
    ];
}, $rawRows);

// Ambil 10 riwayat penyiraman terbaru
$logsStmt = $pdo->prepare(
    'SELECT id, started_at, ended_at, duration_sec, moisture_before, moisture_after, stop_reason
     FROM watering_logs
     WHERE device_id = :id
     ORDER BY started_at DESC, id DESC
     LIMIT 10'
);
$logsStmt->execute(['id' => $device['id']]);
$logs = array_map(static function (array $row): array {
    $dt = new DateTimeImmutable($row['started_at'], new DateTimeZone('Asia/Jakarta'));
    return [
        'id' => (int) $row['id'],
        'started_label' => $dt->format('d/m H:i:s'),
        'duration_sec' => $row['duration_sec'] !== null ? (int) $row['duration_sec'] : null,
        'moisture_before' => (int) $row['moisture_before'],
        'moisture_after' => $row['moisture_after'] !== null ? (int) $row['moisture_after'] : null,
        'stop_reason' => $row['stop_reason'],
    ];
}, $logsStmt->fetchAll());

jsonResponse([
    'server_time' => $nowObj->format('H:i:s'),
    'range' => $range,
    'device' => [
        'name' => $device['name'],
        'device_code' => $device['device_code'],
        'threshold_min' => (int) $device['threshold_min'],
        'threshold_max' => (int) $device['threshold_max'],
        'max_watering_sec' => (int) $device['max_watering_sec'],
        'last_moisture' => $device['last_moisture'] !== null ? (int) $device['last_moisture'] : null,
        'last_raw_value' => $lastRawValue,
        'pump_state' => (bool) $device['pump_state'],
        'valve_state' => (bool) $device['valve_state'],
        'last_seen_at' => $device['last_seen_at'],
        'is_online' => $isOnline,
    ],
    'readings' => $readings,
    'watering_logs' => $logs,
]);
