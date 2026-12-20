<?php
include_once '../../config/Database.php';
include_once '../../models/DocumentCounter.php';

$CompanyId = isset($_GET['CompanyId']) ? $_GET['CompanyId'] : '';

$database = new Database();
$db = $database->connect();

// Last issued JOB/INV number. Callers display the next one as value + 1.
$result = DocumentCounter::lastIssued($db, $CompanyId);

echo json_encode($result);
