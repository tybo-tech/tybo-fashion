<?php
include_once '../../config/Database.php';
include_once '../../models/CompanyCategory.php';

if (!isset($_GET['companyId'])) {
    echo json_encode(['error' => 'companyId is required']);
    exit;
}
$parentId = isset($_GET['parentId']) ? $_GET['parentId'] : null;
$isAdmin = isset($_GET['isAdmin']) ? $_GET['isAdmin'] : null;
$companyId = $_GET['companyId'];
$database = new Database();
$db = $database->connect();

if (!empty($isAdmin) && $isAdmin !== 'false' && $isAdmin !== '0') {
    include_once '../_auth_guard.php';
    require_api_user($db, $companyId, array('Admin', 'Staff'));
}

$service = new CompanyCategory($db);
$result = $service->getCategoriesByCompanyAndParent(
    $companyId,
    $isAdmin,
    $parentId
);
 echo json_encode(cleanUtf8Array($result));