<?php
require_once __DIR__ . '/../_bootstrap.php';

require_method('POST');
$body = read_json_body();

$email = trim(isset($body->Email) ? (string) $body->Email : '');
$password = isset($body->Password) ? (string) $body->Password : '';

if ($email === '' || $password === '') {
    json_error('Email and password are required.', 400);
}

$identifier = strtolower($email) . '|' . client_ip();
if (Auth::tooManyAttempts($db, 'login', $identifier, 10, 900)) {
    json_error('Too many attempts. Please try again later.', 429);
}

$userModel = new User($db);
$user = $userModel->getUserByEmailandPassword($email, $password);

if (!is_array($user) || empty($user['UserId'])) {
    Auth::recordAttempt($db, 'login', $identifier);
    json_error('Invalid email or password.', 401);
}

Auth::clearAttempts($db, 'login', $identifier);
$session = Auth::createSession($db, $user['UserId']);
Auth::setSessionCookie($session['token'], $session['ttl']);

json_response(array(
    'user' => $user,
    'token' => $session['token'],
    'expiresAt' => $session['expiresAt'],
));