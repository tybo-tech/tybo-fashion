<?php
include_once '../../config/Database.php';
include_once '../../models/Orders.php';

$data = json_decode(file_get_contents("php://input"));

$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, isset($_GET['CompanyId']) ? $_GET['CompanyId'] : '', array('Admin', 'Staff'));

$service = new Customer($db);
$result = $service->checkIfCustomerExist($_GET['Email'], $_GET['CompanyId']);
echo json_encode($result);
