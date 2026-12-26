<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

requireMethod('POST');
$data = readJsonBody();

$deviceCode = is_string($data['device_code'] ?? null) ? $data['device_code'] : null;
$device = findDeviceForDashboard($deviceCode);

$thresholdMin = array_key_exists('threshold_min', $data) ? parseIntStrict($data['threshold_min']) : null;
$thresholdMax = array_key_exists('threshold_max', $data) ? parseIntStrict($data['threshold_max']) : null;
$maxWateringSec = array_key_exists('max_watering_sec', $data) ? parseIntStrict($data['max_watering_sec']) : null;

if ($thresholdMin === null || $thresholdMin < 1 || $thresholdMin > 98) {
    jsonResponse(['message' => 'Batas nyala (min) harus bilangan bulat 1–98%.'], 422);
}
if ($thresholdMax === null || $thresholdMax < 2 || $thresholdMax > 99) {
    jsonResponse(['message' => 'Batas mati (max) harus bilangan bulat 2–99%.'], 422);
}
if ($thresholdMin >= $thresholdMax) {
    jsonResponse(['message' => 'Batas nyala (min) harus lebih kecil dari batas mati (max).'], 422);
}
if ($maxWateringSec === null || $maxWateringSec < 5 || $maxWateringSec > 300) {
    jsonResponse(['message' => 'Durasi maksimal harus bilangan bulat 5–300 detik.'], 422);
}

$now = date('Y-m-d H:i:s');
$stmt = db()->prepare(
    'UPDATE devices
     SET threshold_min = :min, threshold_max = :max, max_watering_sec = :dur, updated_at = :updated_at
     WHERE id = :id'
);
$stmt->execute([
    'min' => $thresholdMin,
    'max' => $thresholdMax,
    'dur' => $maxWateringSec,
    'updated_at' => $now,
    'id' => $device['id'],
]);

jsonResponse([
    'status' => 'ok',
    'message' => 'Pengaturan disimpan. ESP32 akan memakai nilai baru pada pengiriman berikutnya.',
    'config' => [
        'device_code' => $device['device_code'],
        'threshold_min' => $thresholdMin,
        'threshold_max' => $thresholdMax,
        'max_watering_sec' => $maxWateringSec,
    ],
]);
