<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

requireMethod('POST');
$device = authenticateDevice();
$data = readJsonBody();

if (!isset($data['moisture_percent']) || !is_numeric($data['moisture_percent'])) {
    jsonResponse(['message' => 'moisture_percent wajib berupa angka (0-100).'], 422);
}
$moistureFloat = (float) $data['moisture_percent'];
if ($moistureFloat < 0 || $moistureFloat > 100) {
    jsonResponse(['message' => 'moisture_percent harus di antara 0 sampai 100.'], 422);
}
$moisture = (int) round($moistureFloat);

$rawValue = null;
if (isset($data['raw_value']) && $data['raw_value'] !== '') {
    if (!is_numeric($data['raw_value']) || (float) $data['raw_value'] < 0 || (float) $data['raw_value'] > 4095) {
        jsonResponse(['message' => 'raw_value harus di antara 0 sampai 4095.'], 422);
    }
    $rawValue = (int) round((float) $data['raw_value']);
}

$pump = array_key_exists('pump_state', $data) ? parseBoolStrict($data['pump_state']) : null;
$valve = array_key_exists('valve_state', $data) ? parseBoolStrict($data['valve_state']) : null;
if ($pump === null || $valve === null) {
    jsonResponse(['message' => 'pump_state dan valve_state wajib boolean (true/false atau 1/0).'], 422);
}

$now = date('Y-m-d H:i:s');
$pdo = db();

$pdo->beginTransaction();
try {
    $insert = $pdo->prepare(
        'INSERT INTO sensor_readings (device_id, raw_value, moisture_percent, pump_state, valve_state, recorded_at)
         VALUES (:device_id, :raw_value, :moisture_percent, :pump_state, :valve_state, :recorded_at)'
    );
    $insert->execute([
        'device_id' => $device['id'],
        'raw_value' => $rawValue,
        'moisture_percent' => $moisture,
        'pump_state' => $pump ? 1 : 0,
        'valve_state' => $valve ? 1 : 0,
        'recorded_at' => $now,
    ]);
    $readingId = (int) $pdo->lastInsertId();

    $update = $pdo->prepare(
        'UPDATE devices
         SET last_moisture = :moisture, pump_state = :pump, valve_state = :valve, last_seen_at = :now, updated_at = :updated_at
         WHERE id = :id'
    );
    $update->execute([
        'moisture' => $moisture,
        'pump' => $pump ? 1 : 0,
        'valve' => $valve ? 1 : 0,
        'now' => $now,
        'updated_at' => $now,
        'id' => $device['id'],
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

jsonResponse([
    'status' => 'ok',
    'reading_id' => $readingId,
    'config' => formatConfig($device),
], 201);
