<?php
include_once '../../config/Database.php';
include_once '../../models/User.php';
include_once '../../common/Auth.php';

$database = new Database();
$db = $database->connect();

$authUser = Auth::requireUser($db);
$targetId = isset($_GET['UserId']) ? trim((string) $_GET['UserId']) : '';
if ($targetId === '') {
    http_response_code(400);
    echo json_encode(array('error' => 'UserId is required.'));
    exit;
}

$service = new User($db);
$result = $service->getUserById($targetId);

$isSelf = (isset($authUser['UserId']) ? $authUser['UserId'] : '') === $targetId;
if ($result && !$isSelf) {
    Auth::requireRole($authUser, array('Admin', 'Staff'));
    Auth::requireCompany($authUser, isset($result['CompanyId']) ? $result['CompanyId'] : '');
}

echo json_encode($result);