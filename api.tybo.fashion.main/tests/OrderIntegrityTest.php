<?php
/**
 * Order integrity tests (require a database).
 *
 * Run from api.tybo.fashion.main:  php tests/OrderIntegrityTest.php
 * Config via environment (defaults match the docker-compose API):
 *   JOB_TEST_DB_HOST, JOB_TEST_DB_NAME, JOB_TEST_DB_USER, JOB_TEST_DB_PASS
 * Skips gracefully when no database is reachable.
 */

require_once __DIR__ . '/../common/common.php'; // getUuid()/slugify(), as the endpoints have
require_once __DIR__ . '/../models/DocumentCounter.php';
require_once __DIR__ . '/../models/OrderPlacement.php';
require_once __DIR__ . '/../models/Payfast.php';

$host = getenv('JOB_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('JOB_TEST_DB_NAME') ?: 'tybo_fashion';
$user = getenv('JOB_TEST_DB_USER') ?: 'docker';
$pass = getenv('JOB_TEST_DB_PASS') ?: 'docker';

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

function check_num($name, $expected, $actual)
{
    global $failures, $checks;
    $checks++;
    if (is_numeric($actual) && abs((float) $actual - (float) $expected) <= 0.001) {
        echo "ok    {$name}\n";
    } else {
        $failures++;
        echo "FAIL  {$name}\n";
        echo '      expected: ' . var_export($expected, true) . "\n";
        echo '      actual:   ' . var_export($actual, true) . "\n";
    }
}

try {
    $db = new PDO(
        "mysql:host={$host};dbname={$name}",
        $user,
        $pass,
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
    );
} catch (PDOException $e) {
    echo "SKIP  database unavailable at {$host}/{$name}\n";
    exit(0);
}

$companyId = 'test-order-company-' . bin2hex(random_bytes(4));
$userId = 'test-order-user-' . bin2hex(random_bytes(4));
$draftId = 'order-test-' . bin2hex(random_bytes(8));
$draftId2 = 'order-test-' . bin2hex(random_bytes(8));
$jobIds = array();

try {
    // ── Counter is sequential and transactional ─────────────────────────
    check('counter first issue', 1, DocumentCounter::issue($db, $companyId));
    check('counter second issue', 2, DocumentCounter::issue($db, $companyId));
    check('counter last issued', 2, DocumentCounter::lastIssued($db, $companyId));
    $db->beginTransaction();
    check('counter issue in tx', 3, DocumentCounter::issue($db, $companyId));
    $db->rollBack();
    check('counter rollback reuses number', 2, DocumentCounter::lastIssued($db, $companyId));
    $db->exec("DELETE FROM document_counter WHERE Scope = 'job:{$companyId}'");

    // ── Sandbox tenant + user ────────────────────────────────────────────
    $db->prepare('INSERT INTO company (CompanyId, Name, IsDeleted, StatusId) VALUES (?, ?, 0, 1)')
       ->execute(array($companyId, 'Order Test Co'));
    $db->prepare(
        "INSERT INTO user (UserId, CompanyId, UserType, Name, Surname, Email,
            Password, CreateUserId, ModifyUserId, StatusId, AddressLine2,
            BuildingType, City, CompanyName, PostalCode, Suburb, Metadata)
         VALUES (?, ?, 'Customer', 'Order', 'Test', ?, ?, 'test', 'test', 1, '', '', '', '', '', '', '{}')"
    )->execute(array($userId, $companyId, $userId . '@example.test', Auth::hashPassword('Test123!')));

    // ── Place order: server totals, no client payment trust ─────────────
    $placement = new OrderPlacement($db);
    $request = (object) array(
        'CompanyId' => $companyId,
        'Shipping' => 'delivery',
        'ShippingPrice' => 1, // must be ignored
        'PaymentMethod' => 'payfast',
        'PaymentAmount' => 'deposit',
        'CreateUserId' => $userId,
        'JobItems' => array(
            (object) array('ItemName' => 'Jacket', 'UnitPrice' => 100, 'Quantity' => 2),
            (object) array('ItemName' => 'Skirt', 'UnitPrice' => 50, 'Quantity' => 1),
        ),
        'Metadata' => (object) array(
            'DraftOrderId' => $draftId,
            'discount' => (object) array('DiscountCode' => 'DOES-NOT-EXIST'),
            'payments' => array(array('Amount' => 9999, 'Date' => '2026-01-01', 'Type' => 'Online')),
            'paidAmount' => 9999,
            'dueAmount' => 0,
            'paymentProof' => 'https://example.test/proof.jpg',
        ),
    );
    $placed = $placement->place($request);
    $jobIds[] = $placed['JobId'];
    check_num('items recalculated (100x2 + 50x1 + 150 shipping)', 400.0, $placed['TotalCost']);
    check('invoice number issued', 'INV' . DocumentCounter::lastIssued($db, $companyId), $placed['Metadata']->InvoiceNo);
    check('job number shares the sequence', 'JOB' . DocumentCounter::lastIssued($db, $companyId), $placed['JobNo']);
    check_num('client-claimed paid amount discarded', 0.0, (float) $placed['Metadata']->paidAmount);
    check_num('due equals the server total', 400.0, (float) $placed['Metadata']->dueAmount);
    check('client payments not stored', false, isset($placed['Metadata']->payments));
    check('unknown discount dropped', false, isset($placed['Metadata']->discount));
    check_num('deposit amount is half the total', 200.0, (float) $placed['Metadata']->payfastAmount);
    check('bank proof means pending verification', 'Pending verification', $placed['Metadata']->paymentStatus);
    check('two items stored', 2, count($placed['JobItems']));

    // ── Idempotent replay ───────────────────────────────────────────────
    $counterBefore = DocumentCounter::lastIssued($db, $companyId);
    $replay = $placement->place($request);
    check('replay returns the same order', $placed['JobId'], $replay['JobId']);
    check('replay does not consume a number', $counterBefore, DocumentCounter::lastIssued($db, $companyId));

    // ── Shipping is server-owned ────────────────────────────────────────
    $request2 = (object) array(
        'CompanyId' => $companyId,
        'Shipping' => 'collection',
        'CreateUserId' => $userId,
        'JobItems' => array((object) array('ItemName' => 'Hat', 'UnitPrice' => 80, 'Quantity' => 1)),
        'Metadata' => (object) array('DraftOrderId' => $draftId2),
    );
    $placed2 = $placement->place($request2);
    $jobIds[] = $placed2['JobId'];
    check_num('collection shipping is free', 80.0, $placed2['TotalCost']);
    check_num('stored shipping price is zero', 0.0, (float) $placed2['ShippingPrice']);

    // ── PayFast ITN: verified, idempotent, credited ─────────────────────
    putenv('PAYFAST_MERCHANT_ID=10000100');
    putenv('PAYFAST_PASSPHRASE=test-passphrase');
    putenv('PAYFAST_SKIP_HOST_VALIDATION=1');
    putenv('PAYFAST_SKIP_SERVER_VALIDATION=1');

    $itn = array(
        'm_payment_id' => $draftId,
        'pf_payment_id' => 'PF-TEST-' . bin2hex(random_bytes(4)),
        'payment_status' => 'COMPLETE',
        'item_name' => 'Online order',
        'amount_gross' => '100.00',
        'amount_fee' => '-2.00',
        'amount_net' => '98.00',
        'custom_str1' => '',
        'merchant_id' => '10000100',
    );
    $bad = Payfast::handle($db, array_merge($itn, array('signature' => 'deadbeef')), http_build_query($itn));
    check('ITN with bad signature rejected', 400, $bad['status']);

    $itn['signature'] = Payfast::signature($itn, 'test-passphrase');
    $ok = Payfast::handle($db, $itn, http_build_query($itn));
    check('ITN accepted', 200, $ok['status']);
    $replayItn = Payfast::handle($db, $itn, http_build_query($itn));
    check('ITN replay accepted', 200, $replayItn['status']);

    $stmt = $db->prepare('SELECT Metadata FROM job WHERE JobId = ?');
    $stmt->execute(array($placed['JobId']));
    $meta = json_decode($stmt->fetchColumn(), true);
    check('one payment credited', 1, count($meta['payments']));
    check_num('credited amount', 100.0, (float) $meta['payments'][0]['Amount']);
    check_num('due reduced by the ITN amount', 300.0, (float) $meta['dueAmount']);
    check('payment reference stored', true, !empty($meta['payments'][0]['ReferenceId']));

    $stmt = $db->prepare("SELECT COUNT(*) FROM payment_notification WHERE MerchantPaymentId = ?");
    $stmt->execute(array($draftId));
    check('ITN stored once', 1, (int) $stmt->fetchColumn());

    // Unset test config so a later run starts clean.
    putenv('PAYFAST_MERCHANT_ID');
    putenv('PAYFAST_PASSPHRASE');
    putenv('PAYFAST_SKIP_HOST_VALIDATION');
    putenv('PAYFAST_SKIP_SERVER_VALIDATION');
} finally {
    // Best-effort cleanup: a failed assertion must never leave sandbox rows.
    $safeDelete = function ($sql, $params) use ($db) {
        try {
            $db->prepare($sql)->execute($params);
        } catch (Throwable $e) {
            echo "cleanup warning: {$e->getMessage()}\n";
        }
    };
    foreach ($jobIds as $id) {
        $safeDelete('DELETE FROM jobitem WHERE JobId = ?', array($id));
        $safeDelete('DELETE FROM job WHERE JobId = ?', array($id));
    }
    $safeDelete('DELETE FROM order_request WHERE RequestKey IN (?, ?)', array($draftId, $draftId2));
    $safeDelete('DELETE FROM payment_notification WHERE MerchantPaymentId IN (?, ?)', array($draftId, $draftId2));
    $safeDelete("DELETE FROM document_counter WHERE Scope = 'job:{$companyId}'", array());
    $safeDelete('DELETE FROM user WHERE UserId = ?', array($userId));
    $safeDelete('DELETE FROM company WHERE CompanyId = ?', array($companyId));
}

echo "\n{$checks} checks, {$failures} failures\n";
exit($failures > 0 ? 1 : 0);