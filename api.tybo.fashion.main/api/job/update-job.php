<?php
include_once '../../config/Database.php';
include_once '../../models/Job.php';

$data = json_decode(file_get_contents("php://input"));


$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, isset($data->CompanyId) ? $data->CompanyId : null, array('Admin', 'Staff'));

$job = new Job($db);
$addedJob = $job->Update(
    $data
);

echo json_encode($addedJob);
