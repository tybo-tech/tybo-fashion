<?php
require_once __DIR__ . '/../_bootstrap.php';

require_method('POST');
$token = Auth::tokenFromRequest();
if ($token) {
    Auth::revokeSession($db, $token);
}
Auth::clearSessionCookie();

json_response(array('success' => true));