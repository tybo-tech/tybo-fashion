<?php
// Read-only lean jobs list for the admin Jobs screen.
// Additive endpoint: does not modify get-jobs.php or any write contract.
// StatusId = 1 is the active-record condition only; workflow state is read
// from and filtered on job.Status. No order/payment data is fetched.
// Database connection failures are absorbed here (Database.php unmodified)
// and reported as a generic 500.

include_once '../../config/Database.php';
include_once '../../models/Job.php';

function get_admin_jobs_respond($body, $status = 200)
{
  http_response_code($status);
  echo json_encode($body);
  exit;
}

$CompanyId = isset($_GET['CompanyId']) ? trim($_GET['CompanyId']) : '';

if ($CompanyId === '') {
  get_admin_jobs_respond(array('error' => 'CompanyId is required.'), 400);
}

// ── Pagination: integer cast + clamp (invalid values never fail) ──────────
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$pageSize = isset($_GET['pageSize']) ? (int) $_GET['pageSize'] : 20;
if ($page < 1) {
  $page = 1;
}
if ($pageSize < 1) {
  $pageSize = 20;
}
if ($pageSize > 100) {
  $pageSize = 100;
}

// ── Search: trim + 100-char cap ───────────────────────────────────────────
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if (mb_strlen($q) > 100) {
  $q = mb_substr($q, 0, 100);
}

// ── Status: slug → canonical stored value(s); unknown slug → 400 ─────────
// Canonical display set: Not started, In Progress, Completed, Stuck,
// Terminated, Paused. Filter aliases: legacy 'Complete' and 'Done' map to
// Completed; 'Working on it' maps to In Progress. Empty status = all
// statuses. Matching is case-insensitive because DB casing varies
// ('Not started' vs 'Not Started').
$statusSlugToValues = array(
  'not-started' => array('not started'),
  'in-progress' => array('in progress', 'working on it'),
  'completed' => array('completed', 'complete', 'done'),
  'complete' => array('completed', 'complete', 'done'),
  'stuck' => array('stuck'),
  'terminated' => array('terminated'),
  'paused' => array('paused'),
);

$rawStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
if ($rawStatus !== '' && !array_key_exists($rawStatus, $statusSlugToValues)) {
  get_admin_jobs_respond(array('error' => 'Unsupported job status.'), 400);
}
$statusValues = $rawStatus !== '' ? $statusSlugToValues[$rawStatus] : array();

// ── Sort: whitelist; unknown values fall back to the default ─────────────
// 'jobno' orders numerically by the number suffix of JobNo ('JOB' + int) so
// JOB1000 sorts after JOB999 (a raw string sort would not). Default remains
// recency (CreateDate DESC) for callers that don't send sort.
$sort = 'date';
$rawSort = isset($_GET['sort']) ? trim($_GET['sort']) : '';
if ($rawSort === 'jobno') {
  $sort = 'jobno';
}

// ── Connection guard: Database::connect() may echo a driver error and
// return null. Never surface it; validate the handle; fail generically. ───
$database = new Database();
$db = null;
try {
  ob_start();
  $db = $database->connect();
  $connectionOutput = ob_get_clean();
} catch (Throwable $connectionError) {
  ob_end_clean();
  $connectionOutput = null;
  $db = null;
}
if (!($db instanceof PDO)) {
  error_log('get-admin-jobs: database connection unavailable.');
  get_admin_jobs_respond(array('error' => 'Unable to load jobs.'), 500);
}

include_once '../_auth_guard.php';
require_api_user($db, $CompanyId, array('Admin', 'Staff'));

$job = new Job($db);
$result = null;
try {
  $result = $job->GetAdminJobsPage($CompanyId, $statusValues, $q, $pageSize, ($page - 1) * $pageSize, $sort);
} catch (Throwable $queryError) {
  error_log('get-admin-jobs: query failed.');
  get_admin_jobs_respond(array('error' => 'Unable to load jobs.'), 500);
}

if (is_array($result) && isset($result['ERROR'])) {
  get_admin_jobs_respond(array('error' => 'Unable to load jobs.'), 500);
}

$totalItems = (int) $result['total'];
$totalPages = $totalItems > 0 ? (int) ceil($totalItems / $pageSize) : 0;

get_admin_jobs_respond(array(
  'items' => $result['items'],
  'pagination' => array(
    'page' => $page,
    'pageSize' => $pageSize,
    'totalItems' => $totalItems,
    'totalPages' => $totalPages,
    'hasPrevious' => $page > 1 && $totalPages > 0,
    'hasNext' => $page < $totalPages,
  ),
));