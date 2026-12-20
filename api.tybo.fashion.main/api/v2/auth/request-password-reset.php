<?php
require_once __DIR__ . '/../_bootstrap.php';

require_method('POST');
$body = read_json_body();
$email = trim(isset($body->Email) ? (string) $body->Email : '');

// Always the same answer: never reveal whether an account exists.
$generic = array(
    'success' => true,
    'message' => 'If that email is registered, a reset link has been sent.',
);

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response($generic);
}

$identifier = strtolower($email) . '|' . client_ip();
if (Auth::tooManyAttempts($db, 'reset', $identifier, 5, 900)) {
    json_response($generic);
}
Auth::recordAttempt($db, 'reset', $identifier);

$userModel = new User($db);
$user = $userModel->getBasicByEmail($email);

if ($user) {
    $token = Auth::createPasswordReset($db, $user['UserId']);
    $base = rtrim(Env::get('APP_BASE_URL', 'https://tybofashion.co.za'), '/');
    $passUrl = Env::get('PASS_URL', 'new-pass-8379543-in-7382');
    $link = $base . '/home/' . rawurlencode($passUrl) . '/' . rawurlencode($token);
    $name = trim((isset($user['Name']) ? $user['Name'] : '') . ' ' . (isset($user['Surname']) ? $user['Surname'] : ''));

    $html = '<div style="font-family: Arial, sans-serif; color: #333;">'
        . '<h2 style="color:#16181d;">Reset your password</h2>'
        . '<p>Hi ' . htmlspecialchars($name !== '' ? $name : 'there') . ',</p>'
        . '<p>We received a request to reset your Tybo Fashion password. This link expires in 1 hour and can be used once.</p>'
        . '<p><a href="' . htmlspecialchars($link) . '" style="display:inline-block;padding:12px 22px;background:#e6b505;color:#1a1a1a;text-decoration:none;border-radius:8px;font-weight:600;">Reset password</a></p>'
        . '<p>If you did not request this, you can ignore this email - your password will not change.</p>'
        . '<p>Tybo Fashion Team</p>'
        . '</div>';

    Mailer::send($user['Email'], $name, 'Reset your Tybo Fashion password', $html);
}

json_response($generic);