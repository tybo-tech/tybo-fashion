<?php
include_once '../../config/Database.php';
include_once '../../models/ImageCleanUp.php';

$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, null, array('Admin'));

$service = new ImageCleanUp($db);

$result = $service->go();

echo json_encode($result);
