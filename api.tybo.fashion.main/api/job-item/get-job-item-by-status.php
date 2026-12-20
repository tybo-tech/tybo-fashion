<?php
include_once '../../config/Database.php';
include_once '../../models/JobItem.php';

$data = json_decode(file_get_contents("php://input"));
$Id =$_GET['Id'];

$database = new Database();
$db = $database->connect();

include_once '../_auth_guard.php';
require_api_user($db, null, array('Admin', 'Staff'));

$JobItem = new JobItem($db);

$result = $JobItem->getByStatus($Id);
  echo json_encode($result);

 
 


