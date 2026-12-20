<?php
include_once '../../config/Database.php';
include_once '../../models/Variations.php';

if (!isset($_GET['companyId'])) {
    echo json_encode(['error' => 'companyId is required']);
    exit;
}
$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, $_GET['companyId'], array('Admin'));

$service = new Variations($db);
$result = $service->ListByCompanyId($_GET['companyId']);
echo json_encode($result);
