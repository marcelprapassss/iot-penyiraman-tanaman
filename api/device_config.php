<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

requireMethod('GET');
$device = authenticateDevice();

$now = date('Y-m-d H:i:s');
db()->prepare('UPDATE devices SET last_seen_at = :now, updated_at = :updated_at WHERE id = :id')
    ->execute(['now' => $now, 'updated_at' => $now, 'id' => $device['id']]);

jsonResponse(formatConfig($device));
