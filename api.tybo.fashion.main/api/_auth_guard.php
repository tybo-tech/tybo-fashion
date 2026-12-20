<?php
/**
 * Auth guard for legacy endpoints.
 *
 * Usage (from api/<domain>/file.php):
 *   include_once '../_auth_guard.php';
 *   require_api_user($db, $CompanyId, array('Admin', 'Staff'));
 *
 * CompanyId may be null when the endpoint has no company scope in the
 * request; role + authentication are still enforced.
 */
require_once __DIR__ . '/../common/Auth.php';

function require_api_user(PDO $db, $companyId = null, array $roles = array())
{
    $user = Auth::requireUser($db);
    if (!empty($roles)) {
        Auth::requireRole($user, $roles);
    }
    if ($companyId !== null) {
        Auth::requireCompany($user, $companyId);
    }
    return $user;
}