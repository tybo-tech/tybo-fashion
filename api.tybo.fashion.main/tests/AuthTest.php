<?php
/**
 * Auth foundation tests (no framework required).
 *
 * Run from api.tybo.fashion.main:  php tests/AuthTest.php
 * The DB-backed section is skipped gracefully when no database is reachable.
 * Env: JOB_TEST_DB_HOST, JOB_TEST_DB_NAME, JOB_TEST_DB_USER, JOB_TEST_DB_PASS
 */

require_once __DIR__ . '/../common/Auth.php';

$failures = 0;
$checks = 0;

function check($name, $expected, $actual)
{
    global $failures, $checks;
    $checks++;
    if ($expected === $actual) {
        echo "ok    {$name}\n";
    } else {
        $failures++;
        echo "FAIL  {$name}\n";
        echo '      expected: ' . var_export($expected, true) . "\n";
        echo '      actual:   ' . var_export($actual, true) . "\n";
    }
}

// ── Pure credential tests ────────────────────────────────────────────────
$hash = Auth::hashPassword('Secret123!');
check('hash is a hash', true, Auth::isHash($hash));
check('plaintext is not a hash', false, Auth::isHash('Secret123!'));
check('hash verifies', true, Auth::verifyPassword('Secret123!', $hash));
check('wrong password rejected', false, Auth::verifyPassword('wrong', $hash));
check('empty password rejected', false, Auth::verifyPassword('', $hash));
check('legacy plaintext verifies', true, Auth::verifyPassword('oldpass', 'oldpass'));
check('legacy plaintext mismatch', false, Auth::verifyPassword('nope', 'oldpass'));
check('hash needs no rehash', false, Auth::needsRehash($hash));
check('plaintext needs rehash', true, Auth::needsRehash('oldpass'));

$user = array('UserId' => 'u1', 'Email' => 'a@b.c', 'Password' => $hash, 'UserToken' => 'tok');
$clean = Auth::sanitizeUser($user);
check('sanitize removes Password', false, array_key_exists('Password', $clean));
check('sanitize removes UserToken', false, array_key_exists('UserToken', $clean));
check('sanitize keeps UserId', 'u1', $clean['UserId']);

check('weak password rejected', true, count(Auth::passwordErrors('weak')) > 0);
check('short password rejected', true, count(Auth::passwordErrors('Aa1!')) > 0);
check('strong password accepted', array(), Auth::passwordErrors('Secret123!'));

// ── DB-backed tests ─────────────────────────────────────────────────────
$host = getenv('JOB_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('JOB_TEST_DB_NAME') ?: 'tybo_fashion';
$userName = getenv('JOB_TEST_DB_USER') ?: 'docker';
$pass = getenv('JOB_TEST_DB_PASS') ?: 'docker';

try {
    $db = new PDO(
        "mysql:host={$host};dbname={$name}",
        $userName,
        $pass,
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
    );
} catch (PDOException $e) {
    echo "SKIP  database unavailable at {$host}/{$name} - pure tests only\n";
    echo "\n{$checks} checks, {$failures} failures\n";
    exit($failures > 0 ? 1 : 0);
}

$userId = 'test-auth-' . bin2hex(random_bytes(6));
$email = $userId . '@example.test';
$plain = 'LegacyPass1!';

try {
    $db->prepare(
        "INSERT INTO user (UserId, CompanyId, UserType, Name, Surname, Email,
            Password, CreateUserId, ModifyUserId, StatusId, AddressLine2,
            BuildingType, City, CompanyName, PostalCode, Suburb, Metadata)
         VALUES (?, '', 'Customer', 'Auth', 'Test', ?, ?, 'test', 'test', 1,
            '', '', '', '', '', '', '{}')"
    )->execute(array($userId, $email, $plain));

    // Login path upgrades legacy plaintext.
    require_once __DIR__ . '/../models/User.php';
    $model = new User($db);
    $loggedIn = $model->getUserByEmailandPassword($email, $plain);
    check('login with legacy plaintext succeeds', $userId, $loggedIn['UserId'] ?? null);
    check('login never returns Password', false, array_key_exists('Password', $loggedIn));
    check('login never returns UserToken', false, array_key_exists('UserToken', $loggedIn));

    $stmt = $db->prepare('SELECT Password FROM user WHERE UserId = ?');
    $stmt->execute(array($userId));
    $stored = $stmt->fetchColumn();
    check('legacy password upgraded to hash', true, Auth::isHash($stored));
    check('upgraded hash verifies', true, password_verify($plain, $stored));
    check('second login works', $userId, $model->getUserByEmailandPassword($email, $plain)['UserId'] ?? null);
    check('wrong password fails', 'Invalid Request', $model->getUserByEmailandPassword($email, 'nope'));

    // Sessions.
    $session = Auth::createSession($db, $userId);
    $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $session['token'];
    $me = Auth::currentUser($db);
    check('session resolves user', $userId, $me['UserId'] ?? null);
    check('session user has no Password', false, array_key_exists('Password', $me ?? array()));
    Auth::revokeSession($db, $session['token']);
    check('revoked session rejected', null, Auth::currentUser($db));
    unset($_SERVER['HTTP_AUTHORIZATION']);

    // Password reset.
    $resetToken = Auth::createPasswordReset($db, $userId);
    $weak = Auth::consumePasswordReset($db, $resetToken, 'weak');
    check('reset rejects weak password', false, $weak['isSuccess']);
    $reset = Auth::consumePasswordReset($db, $resetToken, 'BrandNew1!');
    check('reset succeeds', true, $reset['isSuccess']);
    $reuse = Auth::consumePasswordReset($db, $resetToken, 'Another1!');
    check('reset token is single-use', false, $reuse['isSuccess']);
    $stmt->execute(array($userId));
    check('new password stored hashed', true, password_verify('BrandNew1!', $stmt->fetchColumn()));

    // Throttling.
    Auth::recordAttempt($db, 'test', 'id-1');
    check('below threshold', false, Auth::tooManyAttempts($db, 'test', 'id-1', 2, 900));
    Auth::recordAttempt($db, 'test', 'id-1');
    check('at threshold', true, Auth::tooManyAttempts($db, 'test', 'id-1', 2, 900));
    Auth::clearAttempts($db, 'test', 'id-1');
    check('cleared', false, Auth::tooManyAttempts($db, 'test', 'id-1', 2, 900));
} finally {
    $db->prepare('DELETE FROM user_session WHERE UserId = ?')->execute(array($userId));
    $db->prepare('DELETE FROM password_reset WHERE UserId = ?')->execute(array($userId));
    $db->prepare("DELETE FROM auth_attempt WHERE Action = 'test'")->execute();
    $db->prepare('DELETE FROM user WHERE UserId = ?')->execute(array($userId));
}

echo "\n{$checks} checks, {$failures} failures\n";
exit($failures > 0 ? 1 : 0);