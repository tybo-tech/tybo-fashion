<?php
include_once '../../config/Database.php';
include_once '../../models/Company.php';
$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, isset($_GET['id']) ? $_GET['id'] : '', array('Admin', 'Staff'));

$service = new Company($db);
$result = $service->getCounts($_GET['id']);
echo json_encode($result);
