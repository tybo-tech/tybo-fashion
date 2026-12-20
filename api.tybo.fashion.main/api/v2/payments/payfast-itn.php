<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../models/Payfast.php';

$rawBody = file_get_contents('php://input');
$result = Payfast::handle($db, $_POST, $rawBody);

http_response_code($result['status']);
echo $result['message'];
