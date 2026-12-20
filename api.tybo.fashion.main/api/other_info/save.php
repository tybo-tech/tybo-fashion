<?php
include_once '../../config/Database.php';
include_once '../../models/Other_info.php';

$data = json_decode(file_get_contents("php://input"));

$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, null, array('Admin'));

$service = new Other_info($db);

if($data->Id == 0){
    $result = $service->Add($data);
}else{

    $result = $service->Update($data);
}

echo json_encode($result);
