<?php
include_once '../../config/Database.php';
include_once '../../models/Discounts.php';

$data = json_decode(file_get_contents("php://input"));

$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, null, array('Admin'));

$service = new Discounts($db);
$result = $service->getById($_GET['id']);
echo json_encode($result);
