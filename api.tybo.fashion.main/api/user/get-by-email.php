<?php
include_once '../../config/Database.php';
include_once '../../models/User.php';

$database = new Database();
$db = $database->connect();

$service = new User($db);
$result = $service->getByEmail(isset($_GET['Email']) ? $_GET['Email'] : '');

// Minimal existence check for checkout/signup - never the full profile.
if (is_array($result)) {
    $result = array_intersect_key(
        $result,
        array_flip(array('UserId', 'Email', 'Name', 'Surname'))
    );
}

echo json_encode($result);