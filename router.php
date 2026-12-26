<?php
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($uri, '/') ?: '/';

$routes = [
    '/'                      => __DIR__ . '/index.php',
    '/index.php'             => __DIR__ . '/index.php',
    '/api/v1/device/config'  => __DIR__ . '/api/device_config.php',
    '/api/v1/readings'       => __DIR__ . '/api/readings.php',
    '/api/v1/watering-logs'  => __DIR__ . '/api/watering_logs.php',
    '/api/v1/dashboard'      => __DIR__ . '/api/dashboard_data.php',
    '/api/v1/settings'       => __DIR__ . '/api/update_settings.php',
];

if (isset($routes[$path])) {
    require $routes[$path];
    return true;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['message' => 'Endpoint not found.']);
return true;