<?php
include_once '../../config/Database.php';
include_once '../../models/User.php';

$data = json_decode(file_get_contents("php://input"));

$database = new Database();
$db = $database->connect();

$service = new User($db);
include_once '../_auth_guard.php';

if (!empty($data->CreateDate) || !empty($data->UserId)) {
    // Existing account: check the stored type, never the incoming payload.
    $stmt = $db->prepare('SELECT UserType, CompanyId FROM user WHERE UserId = ? LIMIT 1');
    $stmt->execute(array($data->UserId));
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing && in_array($existing['UserType'], array('Admin', 'Staff'), true)) {
        $authUser = Auth::requireUser($db);
        if ($authUser['UserId'] !== $data->UserId) {
            Auth::requireRole($authUser, array('Admin'));
            Auth::requireCompany($authUser, $existing['CompanyId']);
        }
    } elseif ($existing) {
        // Customer self-service / guest checkout: identity fields are pinned.
        $data->UserType = 'Customer';
    }
    $result = $service->Update($data);
} else {
    if (in_array(isset($data->UserType) ? $data->UserType : '', array('Admin', 'Staff'), true)) {
        $authUser = Auth::requireUser($db);
        Auth::requireCompany($authUser, isset($data->CompanyId) ? $data->CompanyId : '');
    }
    $result = $service->add($data);
}
echo json_encode($result);
