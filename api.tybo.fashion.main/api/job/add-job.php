<?php
include_once '../../config/Database.php';
include_once '../../models/Job.php';
include_once '../../models/DocumentCounter.php';

$data = json_decode(file_get_contents("php://input"));
if(!$data) {
    echo json_encode(array('message' => 'No data provided', 'success' => false));
    return;
}
$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, $data->CompanyId, array('Admin', 'Staff'));

$job = new Job($db);
$JobId = $database->getGuid($db);

// Atomic per-company number - never count + 1.
$number = DocumentCounter::issue($db, $data->CompanyId);
$data->JobNo = 'JOB' . $number;
if (!isset($data->Metadata) || !is_object($data->Metadata)) {
    $data->Metadata = new stdClass();
}
$data->Metadata->InvoiceNo = 'INV' . $number;


$addedJob = $job->Create(
    $JobId,
    $data
);

echo json_encode($addedJob);
