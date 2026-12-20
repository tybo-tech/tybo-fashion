<?php

require_once __DIR__ . '/env.php';

// Never let PHP notices/warnings corrupt a JSON response body.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// CORS allowlist - never '*'. Origins come from CORS_ALLOWED_ORIGINS.
$allowedOrigins = Env::list('CORS_ALLOWED_ORIGINS', 'http://localhost:4204,http://localhost:4200');
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Origin, Content-Type, Authorization, X-Auth-Token');

// CORS preflight: answer OPTIONS immediately with 200. Without this,
// POST-only endpoints return 405 to the preflight, which the browser
// reports as a CORS failure even though the headers are present.
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json');