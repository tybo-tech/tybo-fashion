<?php
include_once '../../config/Database.php';
include_once '../../models/Categories.php';

$data = json_decode(file_get_contents("php://input"));

$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, null, array('Admin'));

$service = new Categories($db);
$result = $service->delete($_GET['id']);
echo json_encode($result);
