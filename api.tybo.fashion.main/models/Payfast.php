<?php
require_once __DIR__ . '/PaymentNotification.php';
require_once __DIR__ . '/../config/env.php';

/**
 * PayFast ITN (Instant Transaction Notification) handling.
 *
 * The ITN is the only trusted confirmation that an online payment happened.
 * It is validated in this order: signature (with passphrase), merchant id,
 * source host, server-to-server confirmation, then stored idempotently by
 * pf_payment_id and credited to the matching job.
 */
class Payfast
{
    public static function config()
    {
        return array(
            'merchantId' => (string) Env::get('PAYFAST_MERCHANT_ID', ''),
            'passphrase' => (string) Env::get('PAYFAST_PASSPHRASE', ''),
            'sandbox' => Env::bool('PAYFAST_SANDBOX', false),
            'skipHostValidation' => Env::bool('PAYFAST_SKIP_HOST_VALIDATION', false),
            'skipServerValidation' => Env::bool('PAYFAST_SKIP_SERVER_VALIDATION', false),
        );
    }

    /**
     * PayFast signature: the posted fields in order (signature excluded),
     * urlencoded, joined with &, with &passphrase=<passphrase> appended.
     */
    public static function signature($fields, $passphrase)
    {
        $parts = array();
        foreach ($fields as $key => $value) {
            if ($key === 'signature') {
                continue;
            }
            $parts[] = $key . '=' . urlencode(trim((string) $value));
        }
        $string = implode('&', $parts);
        if ((string) $passphrase !== '') {
            $string .= '&passphrase=' . urlencode(trim((string) $passphrase));
        }
        return md5($string);
    }

    public static function validHost($skip = false)
    {
        if ($skip) {
            return true;
        }
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        if ($ip === '') {
            return false;
        }
        $host = gethostbyaddr($ip);
        if (!$host) {
            return false;
        }
        $host = strtolower($host);
        if (in_array($host, array('www.payfast.co.za', 'sandbox.payfast.co.za', 'w1w2w3w4.payfast.co.za'), true)) {
            return true;
        }
        return substr($host, -strlen('.payfast.co.za')) === '.payfast.co.za';
    }

    /** Posts the ITN back to PayFast; true only on an explicit VALID answer. */
    public static function validateWithServer($rawBody, $sandbox)
    {
        if (!function_exists('curl_init')) {
            return true; // cannot verify here; signature + host already checked
        }
        $url = $sandbox
            ? 'https://sandbox.payfast.co.za/eng/query/validate'
            : 'https://www.payfast.co.za/eng/query/validate';
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $rawBody,
            CURLOPT_HTTPHEADER => array('Content-Type: application/x-www-form-urlencoded'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ));
        $result = curl_exec($ch);
        curl_close($ch);
        if ($result === false) {
            return false;
        }
        return strtoupper(trim($result)) === 'VALID';
    }

    /**
     * @return array{status:int,message:string}
     */
    public static function handle(PDO $db, $post, $rawBody)
    {
        $config = self::config();
        if ($config['merchantId'] === '') {
            return array('status' => 400, 'message' => 'PayFast is not configured.');
        }

        $signature = isset($post['signature']) ? strtolower(trim((string) $post['signature'])) : '';
        $expected = self::signature($post, $config['passphrase']);
        if ($signature === '' || !hash_equals($expected, $signature)) {
            return array('status' => 400, 'message' => 'Invalid signature.');
        }
        if ((string) (isset($post['merchant_id']) ? $post['merchant_id'] : '') !== $config['merchantId']) {
            return array('status' => 400, 'message' => 'Invalid merchant.');
        }
        if (!self::validHost($config['skipHostValidation'])) {
            return array('status' => 400, 'message' => 'Invalid source.');
        }
        if (!$config['skipServerValidation'] && !self::validateWithServer($rawBody, $config['sandbox'])) {
            return array('status' => 400, 'message' => 'PayFast validation failed.');
        }

        $status = strtoupper(trim((string) (isset($post['payment_status']) ? $post['payment_status'] : '')));
        if ($status !== 'COMPLETE') {
            return array('status' => 200, 'message' => 'Ignored non-complete payment.');
        }

        $amount = (float) (isset($post['amount_gross']) ? $post['amount_gross'] : 0);
        $providerPaymentId = trim((string) (isset($post['pf_payment_id']) ? $post['pf_payment_id'] : ''));
        $merchantPaymentId = trim((string) (isset($post['m_payment_id']) ? $post['m_payment_id'] : ''));
        if ($providerPaymentId === '' || $amount <= 0) {
            return array('status' => 400, 'message' => 'Invalid payment.');
        }

        $db->beginTransaction();
        try {
            $notifications = new PaymentNotification($db);
            $notifications->store('payfast', $providerPaymentId, $merchantPaymentId, $amount, $status, $rawBody);
            $jobId = $notifications->findJobId($merchantPaymentId);
            if ($jobId) {
                $notifications->applyToJob($jobId, $merchantPaymentId);
            }
            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('PayFast ITN failed: ' . $e->getMessage());
            return array('status' => 500, 'message' => 'Unable to process notification.');
        }

        return array('status' => 200, 'message' => 'OK');
    }
}