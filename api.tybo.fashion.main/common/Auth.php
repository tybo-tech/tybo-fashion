<?php
/**
 * Credential, session and password-reset primitives.
 *
 * Passwords are stored with password_hash(). Legacy plaintext rows are
 * upgraded transparently on the next successful login. Session and reset
 * tokens are random 256-bit values; only their SHA-256 hashes are stored.
 */
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/Http.php';

class Auth
{
    const COOKIE_NAME = 'tybo_session';
    const DEFAULT_TTL = 2592000; // 30 days
    const RESET_TTL = 3600;      // 1 hour

    // ── Passwords ────────────────────────────────────────────────────────

    public static function isHash($value)
    {
        return is_string($value) && preg_match('/^\$(2[aby]|argon2i|argon2id)\$/', $value) === 1;
    }

    public static function hashPassword($password)
    {
        return password_hash((string) $password, PASSWORD_DEFAULT);
    }

    /** Verifies a hash, or a legacy plaintext value during migration. */
    public static function verifyPassword($password, $stored)
    {
        if (!is_string($stored) || $stored === '' || (string) $password === '') {
            return false;
        }
        if (self::isHash($stored)) {
            return password_verify((string) $password, $stored);
        }
        return hash_equals($stored, (string) $password);
    }

    public static function needsRehash($stored)
    {
        if (!self::isHash($stored)) {
            return true; // legacy plaintext
        }
        return password_needs_rehash($stored, PASSWORD_DEFAULT);
    }

    /** Returns an array of human-readable policy violations (empty = valid). */
    public static function passwordErrors($password)
    {
        $errors = array();
        $password = (string) $password;
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain an uppercase letter.';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain a lowercase letter.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain a number.';
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Password must contain a special character.';
        }
        return $errors;
    }

    /** Removes credential columns before a user row leaves the server. */
    public static function sanitizeUser($user)
    {
        if (!is_array($user)) {
            return $user;
        }
        unset($user['Password'], $user['UserToken']);
        return $user;
    }

    // ── Sessions ────────────────────────────────────────────────────────

    public static function tokenFromRequest()
    {
        $header = '';
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            foreach ($headers as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    $header = $value;
                    break;
                }
            }
        }
        if ($header !== '' && preg_match('/^Bearer\s+(.+)$/i', trim($header), $m)) {
            return trim($m[1]);
        }
        if (!empty($_SERVER['HTTP_X_AUTH_TOKEN'])) {
            return trim($_SERVER['HTTP_X_AUTH_TOKEN']);
        }
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            return trim($_COOKIE[self::COOKIE_NAME]);
        }
        return null;
    }

    public static function createSession(PDO $db, $userId)
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $sessionId = bin2hex(random_bytes(16));
        $ttl = Env::int('SESSION_TTL', self::DEFAULT_TTL);
        $expires = date('Y-m-d H:i:s', time() + $ttl);
        $agent = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 500) : null;

        $stmt = $db->prepare(
            'INSERT INTO user_session (SessionId, UserId, TokenHash, ExpiresAt, UserAgent, IpAddress)
             VALUES (?,?,?,?,?,?)'
        );
        $stmt->execute(array($sessionId, $userId, $hash, $expires, $agent, client_ip()));

        return array('token' => $token, 'expiresAt' => $expires, 'ttl' => $ttl);
    }

    public static function currentUser(PDO $db)
    {
        $token = self::tokenFromRequest();
        if (!$token) {
            return null;
        }
        $hash = hash('sha256', $token);
        $stmt = $db->prepare(
            'SELECT u.*, s.SessionId AS __SessionId
             FROM user_session s
             INNER JOIN user u ON u.UserId = s.UserId
             WHERE s.TokenHash = ? AND s.RevokedAt IS NULL AND s.ExpiresAt > NOW()
             LIMIT 1'
        );
        $stmt->execute(array($hash));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $sessionId = $row['__SessionId'];
        unset($row['__SessionId']);

        // Touch at most every 5 minutes to avoid a write per request.
        $touch = $db->prepare(
            'UPDATE user_session SET LastUsedAt = NOW()
             WHERE SessionId = ? AND (LastUsedAt IS NULL OR LastUsedAt < NOW() - INTERVAL 5 MINUTE)'
        );
        $touch->execute(array($sessionId));

        $row['Measurements'] = json_decode(isset($row['Measurements']) ? $row['Measurements'] : '');
        $row['Metadata'] = json_decode(isset($row['Metadata']) ? $row['Metadata'] : '');
        return self::sanitizeUser($row);
    }

    public static function requireUser(PDO $db)
    {
        $user = self::currentUser($db);
        if (!$user) {
            json_error('Unauthorized.', 401);
        }
        return $user;
    }

    public static function requireRole($user, array $roles)
    {
        $type = isset($user['UserType']) ? $user['UserType'] : '';
        if (!in_array($type, $roles, true)) {
            json_error('Forbidden.', 403);
        }
    }

    /** Configured super admins may operate across companies. */
    public static function isPlatformAdmin($user)
    {
        $email = isset($user['Email']) ? strtolower(trim((string) $user['Email'])) : '';
        if ($email === '') {
            return false;
        }
        foreach (Env::list('SUPER_ADMIN_EMAILS', '') as $allowed) {
            if (strtolower($allowed) === $email) {
                return true;
            }
        }
        return false;
    }

    /** Admin/staff endpoints: the company must match the authenticated user's. */
    public static function requireCompany($user, $companyId)
    {
        if (self::isPlatformAdmin($user)) {
            return;
        }
        $companyId = trim((string) $companyId);
        if ($companyId === '') {
            json_error('CompanyId is required.', 400);
        }
        $userCompany = isset($user['CompanyId']) ? trim((string) $user['CompanyId']) : '';
        if ($userCompany === '' || $userCompany !== $companyId) {
            json_error('Forbidden.', 403);
        }
    }

    public static function revokeSession(PDO $db, $token)
    {
        $stmt = $db->prepare('UPDATE user_session SET RevokedAt = NOW() WHERE TokenHash = ? AND RevokedAt IS NULL');
        $stmt->execute(array(hash('sha256', $token)));
    }

    public static function revokeAllSessions(PDO $db, $userId)
    {
        $stmt = $db->prepare('UPDATE user_session SET RevokedAt = NOW() WHERE UserId = ? AND RevokedAt IS NULL');
        $stmt->execute(array($userId));
    }

    public static function setSessionCookie($token, $ttl)
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::COOKIE_NAME, $token, array(
            'expires' => time() + $ttl,
            'path' => '/',
            'secure' => self::isSecureRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ));
    }

    public static function clearSessionCookie()
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::COOKIE_NAME, '', array(
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => self::isSecureRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ));
    }

    private static function isSecureRequest()
    {
        if (Env::bool('SESSION_COOKIE_SECURE', false)) {
            return true;
        }
        if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        return isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443';
    }

    // ── Password reset ──────────────────────────────────────────────────

    /** Creates a single-use reset token and returns the raw value. */
    public static function createPasswordReset(PDO $db, $userId)
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', time() + self::RESET_TTL);

        $db->prepare('UPDATE password_reset SET UsedAt = NOW() WHERE UserId = ? AND UsedAt IS NULL')
           ->execute(array($userId));
        $db->prepare('INSERT INTO password_reset (ResetId, UserId, TokenHash, ExpiresAt) VALUES (?,?,?,?)')
           ->execute(array(self::uuid(), $userId, $hash, $expires));

        return $token;
    }

    public static function consumePasswordReset(PDO $db, $token, $newPassword)
    {
        $errors = self::passwordErrors($newPassword);
        if (!empty($errors)) {
            return array('isSuccess' => false, 'message' => implode(' ', $errors));
        }
        $token = trim((string) $token);
        if ($token === '') {
            return array('isSuccess' => false, 'message' => 'This reset link is invalid or has expired.');
        }

        try {
            $db->beginTransaction();
            $stmt = $db->prepare(
                'SELECT ResetId, UserId FROM password_reset
                 WHERE TokenHash = ? AND UsedAt IS NULL AND ExpiresAt > NOW()
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute(array(hash('sha256', $token)));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $db->rollBack();
                return array('isSuccess' => false, 'message' => 'This reset link is invalid or has expired.');
            }

            $db->prepare('UPDATE user SET Password = ?, UserToken = \'\' WHERE UserId = ?')
               ->execute(array(self::hashPassword($newPassword), $row['UserId']));
            $db->prepare('UPDATE password_reset SET UsedAt = NOW() WHERE ResetId = ?')
               ->execute(array($row['ResetId']));
            self::revokeAllSessions($db, $row['UserId']);

            $db->commit();
            return array('isSuccess' => true, 'message' => 'Password updated successfully.');
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Password reset failed: ' . $e->getMessage());
            return array('isSuccess' => false, 'message' => 'Password could not be updated. Try again.');
        }
    }

    // ── Throttling ─────────────────────────────────────────────────────

    public static function tooManyAttempts(PDO $db, $action, $identifier, $max = 10, $windowSeconds = 900)
    {
        try {
            $windowSeconds = max(1, (int) $windowSeconds); // int-cast: safe to inline
            $stmt = $db->prepare(
                "SELECT COUNT(*) AS n FROM auth_attempt
                 WHERE Action = ? AND Identifier = ? AND CreatedAt > NOW() - INTERVAL {$windowSeconds} SECOND"
            );
            $stmt->execute(array($action, $identifier));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return ((int) $row['n']) >= $max;
        } catch (Exception $e) {
            error_log('Throttle check failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function recordAttempt(PDO $db, $action, $identifier)
    {
        try {
            $db->prepare('INSERT INTO auth_attempt (Action, Identifier, IpAddress) VALUES (?,?,?)')
               ->execute(array($action, $identifier, client_ip()));
        } catch (Exception $e) {
            error_log('Could not record auth attempt: ' . $e->getMessage());
        }
    }

    public static function clearAttempts(PDO $db, $action, $identifier)
    {
        try {
            $db->prepare('DELETE FROM auth_attempt WHERE Action = ? AND Identifier = ?')
               ->execute(array($action, $identifier));
        } catch (Exception $e) {
            error_log('Could not clear auth attempts: ' . $e->getMessage());
        }
    }

    // ── Misc ────────────────────────────────────────────────────────────

    public static function uuid()
    {
        $d = random_bytes(16);
        $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
        $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
    }
}