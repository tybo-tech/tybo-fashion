<?php
include_once '../../config/Database.php';
include_once '../../models/Job.php';
include_once '../../common/Auth.php';

$CompanyId = isset($_GET['CompanyId']) ? trim((string) $_GET['CompanyId']) : '';
$CreateUserId = isset($_GET['CreateUserId']) ? trim((string) $_GET['CreateUserId']) : '';

$database = new Database();
$db = $database->connect();

$job = new Job($db);

if ($CreateUserId !== '') {
    // Customer "my orders" - only your own, unless you are a platform admin.
    $authUser = Auth::requireUser($db);
    $isSelf = (isset($authUser['UserId']) ? $authUser['UserId'] : '') === $CreateUserId;
    if (!$isSelf && !Auth::isPlatformAdmin($authUser)) {
        http_response_code(403);
        echo json_encode(array('error' => 'Forbidden.'));
        exit;
    }
    $result = $job->GetJobsByCreateUserId($CreateUserId);
    echo json_encode(cleanUtf8Array($result));
    exit;
}

if ($CompanyId !== '') {
    $authUser = Auth::requireUser($db);
    Auth::requireRole($authUser, array('Admin', 'Staff'));
    Auth::requireCompany($authUser, $CompanyId);
    $result = $job->GetJobsByCompanyId($CompanyId, 1);
    echo json_encode(cleanUtf8Array($result));
    exit;
}

http_response_code(400);
echo json_encode(array('error' => 'CompanyId or CreateUserId is required.'));