<?php
require_once __DIR__ . '/JobTotals.php';
require_once __DIR__ . '/../common/Auth.php';

/**
 * Verified payment notifications (currently PayFast ITN).
 *
 * Only notifications that passed signature/merchant validation are stored.
 * Crediting a job is idempotent: a provider payment id is credited once,
 * and the payment journal stays the single ledger the admin UI reads.
 */
class PaymentNotification
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /** Stores one provider notification; false when it already existed. */
    public function store($provider, $providerPaymentId, $merchantPaymentId, $amount, $status, $rawPayload = null)
    {
        $stmt = $this->conn->prepare(
            'INSERT IGNORE INTO payment_notification
             (NotificationId, Provider, ProviderPaymentId, MerchantPaymentId, Amount, Status, RawPayload)
             VALUES (?,?,?,?,?,?,?)'
        );
        $stmt->execute(array(
            Auth::uuid(),
            $provider,
            $providerPaymentId,
            $merchantPaymentId,
            number_format((float) $amount, 2, '.', ''),
            $status,
            $rawPayload,
        ));
        return $stmt->rowCount() > 0;
    }

    /** Job matching a merchant payment id (draft-order id or invoice number). */
    public function findJobId($merchantPaymentId)
    {
        if ((string) $merchantPaymentId === '') {
            return null;
        }
        $stmt = $this->conn->prepare(
            "SELECT JobId FROM job
             WHERE Metadata IS NOT NULL AND JSON_VALID(Metadata)
               AND (JSON_UNQUOTE(JSON_EXTRACT(Metadata, '$.DraftOrderId')) = ?
                    OR JSON_UNQUOTE(JSON_EXTRACT(Metadata, '$.InvoiceNo')) = ?)
             ORDER BY CreateDate DESC LIMIT 1"
        );
        $stmt->execute(array($merchantPaymentId, $merchantPaymentId));
        $id = $stmt->fetchColumn();
        return $id === false ? null : $id;
    }

    /**
     * Credits every unapplied COMPLETE notification for this merchant payment
     * id to the job. Call inside a transaction.
     * @return int number of notifications applied
     */
    public function applyToJob($jobId, $merchantPaymentId)
    {
        $stmt = $this->conn->prepare(
            "SELECT NotificationId, ProviderPaymentId, Amount
             FROM payment_notification
             WHERE MerchantPaymentId = ? AND Status = 'COMPLETE' AND AppliedAt IS NULL
             FOR UPDATE"
        );
        $stmt->execute(array($merchantPaymentId));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $applied = 0;
        foreach ($rows as $row) {
            if ($this->creditJob($jobId, (float) $row['Amount'], $row['ProviderPaymentId'])) {
                $this->conn->prepare(
                    'UPDATE payment_notification SET JobId = ?, AppliedAt = NOW() WHERE NotificationId = ?'
                )->execute(array($jobId, $row['NotificationId']));
                $applied++;
            }
        }
        return $applied;
    }

    private function creditJob($jobId, $amount, $providerPaymentId)
    {
        $stmt = $this->conn->prepare('SELECT Metadata, ShippingPrice FROM job WHERE JobId = ? FOR UPDATE');
        $stmt->execute(array($jobId));
        $job = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$job) {
            return false;
        }

        $metadata = json_decode(isset($job['Metadata']) ? $job['Metadata'] : '', true);
        if (!is_array($metadata)) {
            $metadata = array();
        }
        $payments = isset($metadata['payments']) && is_array($metadata['payments']) ? $metadata['payments'] : array();
        foreach ($payments as $payment) {
            if (isset($payment['ReferenceId']) && $payment['ReferenceId'] === $providerPaymentId) {
                return true; // already credited
            }
        }
        $payments[] = array(
            'Amount' => round($amount, 2),
            'Date' => date('Y-m-d H:i:s'),
            'Type' => 'Online',
            'ReferenceId' => $providerPaymentId,
        );
        $metadata['payments'] = $payments;

        $items = $this->conn->prepare('SELECT UnitPrice, Quantity FROM jobitem WHERE JobId = ?');
        $items->execute(array($jobId));
        $totals = JobTotals::calculate($items->fetchAll(PDO::FETCH_ASSOC), $metadata, $job['ShippingPrice']);
        $metadata = JobTotals::applyTotalsToMetadata($metadata, $totals);
        $metadata['paymentStatus'] = $totals['dueAmount'] <= 0 ? 'Paid' : 'Partial';
        $metadata['isOnlinePaymentComplete'] = $totals['dueAmount'] <= 0;

        $this->conn->prepare(
            'UPDATE job SET Metadata = ?, TotalCost = ?, ModifyDate = NOW() WHERE JobId = ?'
        )->execute(array(
            json_encode($metadata),
            number_format($totals['totalCost'], 2, '.', ''),
            $jobId,
        ));
        return true;
    }
}