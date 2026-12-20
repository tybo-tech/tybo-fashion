<?php
require_once __DIR__ . '/../_bootstrap.php';

require_method('GET');
$user = Auth::requireUser($db);

json_response(array('user' => $user));