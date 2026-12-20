<?php
include_once '../../config/Database.php';
include_once '../../models/Variations.php';

$data = json_decode(file_get_contents("php://input"));
if ($data == null) {
    echo json_encode(array("ERROR" => "No data provided"));
    exit;
}
$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, isset($data->CompanyId) ? $data->CompanyId : null, array('Admin'));

$service = new Variations($db);
if (!empty($data->Createdate))
    $result = $service->UpdateOption($data);
else
    $result = $service->AddOption($data);

echo json_encode($result);
