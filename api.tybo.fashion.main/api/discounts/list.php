<?php
include_once '../../config/Database.php';
include_once '../../models/Discounts.php';

$data = json_decode(file_get_contents("php://input"));

$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, isset($_GET['parentId']) ? $_GET['parentId'] : null, array('Admin'));

$service = new Discounts($db);
$result = $service->getByParentId($_GET['parentId']);
echo json_encode($result);
