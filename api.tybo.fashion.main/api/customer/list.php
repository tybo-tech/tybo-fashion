<?php
include_once '../../config/Database.php';
include_once '../../models/Customer.php';


$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, isset($_GET['CompanyId']) ? $_GET['CompanyId'] : '', array('Admin', 'Staff'));

$service = new Customer($db);
$result = $service->getCustomers($_GET['CompanyId'], $_GET['CustomerType']);
echo json_encode(cleanUtf8Array($result));