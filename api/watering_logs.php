<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

requireMethod('POST');
$device = authenticateDevice();
$data = readJsonBody();

if (!isset($data['moisture_before']) || !is_numeric($data['moisture_before'])) {
    jsonResponse(['message' => 'moisture_before wajib berupa angka (0-100).'], 422);
}
$beforeFloat = (float) $data['moisture_before'];
if ($beforeFloat < 0 || $beforeFloat > 100) {
    jsonResponse(['message' => 'moisture_before harus di antara 0 sampai 100.'], 422);
}
$moistureBefore = (int) round($beforeFloat);

$moistureAfter = null;
if (isset($data['moisture_after']) && $data['moisture_after'] !== '') {
    if (!is_numeric($data['moisture_after']) || (float) $data['moisture_after'] < 0 || (float) $data['moisture_after'] > 100) {
        jsonResponse(['message' => 'moisture_after harus di antara 0 sampai 100.'], 422);
    }
    $moistureAfter = (int) round((float) $data['moisture_after']);
}

$durationSec = null;
if (isset($data['duration_sec']) && $data['duration_sec'] !== '') {
    if (!is_numeric($data['duration_sec']) || (float) $data['duration_sec'] < 0 || (float) $data['duration_sec'] > 3600) {
        jsonResponse(['message' => 'duration_sec harus di antara 0 sampai 3600.'], 422);
    }
    $durationSec = (int) round((float) $data['duration_sec']);
}

$allowedReasons = ['threshold_reached', 'safety_timeout'];
$stopReason = null;
if (isset($data['stop_reason']) && $data['stop_reason'] !== '') {
    if (!is_string($data['stop_reason']) || !in_array($data['stop_reason'], $allowedReasons, true)) {
        jsonResponse(['message' => 'stop_reason harus threshold_reached atau safety_timeout.'], 422);
    }
    $stopReason = $data['stop_reason'];
}

$now = date('Y-m-d H:i:s');
$endedAt = parseOptionalDatetime(is_string($data['ended_at'] ?? null) ? $data['ended_at'] : null) ?? $now;
$startedAt = parseOptionalDatetime(is_string($data['started_at'] ?? null) ? $data['started_at'] : null);
if ($startedAt === null) {
    $startedAt = $durationSec !== null
        ? (new DateTimeImmutable($endedAt))->modify("-{$durationSec} seconds")->format('Y-m-d H:i:s')
        : $endedAt;
}

$pdo = db();
$insert = $pdo->prepare(
    'INSERT INTO watering_logs (device_id, started_at, ended_at, duration_sec, moisture_before, moisture_after, stop_reason, created_at)
     VALUES (:device_id, :started_at, :ended_at, :duration_sec, :moisture_before, :moisture_after, :stop_reason, :created_at)'
);
$insert->execute([
    'device_id' => $device['id'],
    'started_at' => $startedAt,
    'ended_at' => $endedAt,
    'duration_sec' => $durationSec,
    'moisture_before' => $moistureBefore,
    'moisture_after' => $moistureAfter,
    'stop_reason' => $stopReason,
    'created_at' => $now,
]);
$logId = (int) $pdo->lastInsertId();

$pdo->prepare('UPDATE devices SET last_seen_at = :now, updated_at = :updated_at WHERE id = :id')
    ->execute(['now' => $now, 'updated_at' => $now, 'id' => $device['id']]);

jsonResponse([
    'status' => 'ok',
    'log_id' => $logId,
], 201);
