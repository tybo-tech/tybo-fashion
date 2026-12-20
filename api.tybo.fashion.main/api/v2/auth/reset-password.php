<?php
require_once __DIR__ . '/../_bootstrap.php';

require_method('POST');
$body = read_json_body();

$token = trim(isset($body->Token) ? (string) $body->Token : '');
$password = isset($body->Password) ? (string) $body->Password : '';

$result = Auth::consumePasswordReset($db, $token, $password);
json_response($result, !empty($result['isSuccess']) ? 200 : 400);