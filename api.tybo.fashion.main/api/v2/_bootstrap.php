<?php
/**
 * Shared bootstrap for /api/v2 endpoints.
 */
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../common/Http.php';
require_once __DIR__ . '/../../common/Auth.php';
require_once __DIR__ . '/../../common/Mailer.php';
require_once __DIR__ . '/../../models/User.php';

$database = new Database();
$db = $database->connect();
if (!($db instanceof PDO)) {
    json_error('Service temporarily unavailable.', 500);
}