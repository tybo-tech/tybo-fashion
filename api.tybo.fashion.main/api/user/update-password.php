<?php
include_once '../../config/Database.php';
include_once '../../models/User.php';

$data = json_decode(file_get_contents("php://input"));

$database = new Database();
$db = $database->connect();

if (empty($data->Email) || empty($data->OldPassword) || empty($data->NewPassword)) {
    echo json_encode(array('isSuccess' => false, 'message' => 'Email, current password and new password are required.'));
    exit;
}

$service = new User($db);
$result = $service->UpdatePasswordWithOld($data->Email, $data->OldPassword, $data->NewPassword);
echo json_encode($result);
