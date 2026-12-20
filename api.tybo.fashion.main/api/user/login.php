<?php
include_once '../../config/Database.php';
include_once '../../models/User.php';
include_once '../../models/Orders.php';
include_once '../../models/Orderproduct.php';
include_once '../../common/Auth.php';

$data = json_decode(file_get_contents("php://input"));

$database = new Database();
$db = $database->connect();

$service = new User($db);
$result = $service->getUserByEmailandPassword($data->Email ?? '', $data->Password ?? '');

// Legacy contract (User JSON) is preserved, but credentials are never
// returned and a server-side session is started for later API calls.
if (is_array($result) && !empty($result['UserId'])) {
    $session = Auth::createSession($db, $result['UserId']);
    Auth::setSessionCookie($session['token'], $session['ttl']);
    $result['AuthToken'] = $session['token'];
}

echo json_encode($result);
