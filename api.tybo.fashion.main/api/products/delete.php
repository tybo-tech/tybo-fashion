<?php
include_once '../../config/Database.php';
include_once '../../models/ProductMutation.php';

$ProductId =  $_GET['ProductId'];
$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, null, array('Admin'));

$service = new ProductMutation($db);

$result = $service->delete($ProductId);

echo json_encode($result);
