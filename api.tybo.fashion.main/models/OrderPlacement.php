<?php
require_once __DIR__ . '/Job.php';
require_once __DIR__ . '/JobItem.php';
require_once __DIR__ . '/Customer.php';
require_once __DIR__ . '/Discounts.php';
require_once __DIR__ . '/DocumentCounter.php';
require_once __DIR__ . '/JobTotals.php';
require_once __DIR__ . '/PaymentNotification.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../common/Auth.php';

/**
 * Server-authoritative order placement.
 *
 * The client sends the cart, never the truth about money:
 *  - item subtotals, shipping, totals, paid and due are recalculated here;
 *  - discounts are re-fetched and re-validated by code + company + window;
 *  - client-claimed payments are discarded (only verified PayFast
 *    notifications credit a job);
 *  - JOB/INV numbers come from an atomic per-company counter;
 *  - job + items + customer + request key are written in one transaction.
 */
class OrderPlacement
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * @param object $request Job payload from checkout
     * @param array|null $authUser authenticated user row, when present
     * @return array the placed job
     */
    public function place($request, $authUser = null)
    {
        $companyId = isset($request->CompanyId) ? trim((string) $request->CompanyId) : '';
        if ($companyId === '') {
            throw new InvalidArgumentException('CompanyId is required.');
        }
        $items = isset($request->JobItems) && is_array($request->JobItems) ? $request->JobItems : array();
        if (empty($items)) {
            throw new InvalidArgumentException('An order needs at least one item.');
        }

        $company = $this->conn->prepare('SELECT CompanyId FROM company WHERE CompanyId = ? LIMIT 1');
        $company->execute(array($companyId));
        if (!$company->fetchColumn()) {
            throw new InvalidArgumentException('Unknown company.');
        }

        // Identity: a signed-in caller owns the order; otherwise the supplied
        // user id must at least exist.
        if ($authUser) {
            $request->CreateUserId = isset($authUser['UserId']) ? $authUser['UserId'] : '';
        } else {
            $createUserId = isset($request->CreateUserId) ? (string) $request->CreateUserId : '';
            if ($createUserId !== '') {
                $check = $this->conn->prepare('SELECT UserId FROM user WHERE UserId = ? LIMIT 1');
                $check->execute(array($createUserId));
                if (!$check->fetchColumn()) {
                    $createUserId = '';
                }
            }
            $request->CreateUserId = $createUserId;
        }
        $request->ModifyUserId = $request->CreateUserId;

        $metadata = $this->toArray(isset($request->Metadata) ? $request->Metadata : null);
        unset($metadata['payments']); // never trust client-claimed payments
        if (isset($metadata['discount']) && is_object($metadata['discount'])) {
            $metadata['discount'] = get_object_vars($metadata['discount']);
        }
        $metadata['discount'] = $this->serverDiscount($metadata, $companyId);
        $metadata['paidAmount'] = 0;
        $metadata['dueAmount'] = 0;
        $metadata['isOnlinePaymentComplete'] = false;
        $metadata['paymentStatus'] = !empty($metadata['paymentProof']) ? 'Pending verification' : 'Not paid';

        // Item rows are recalculated from unit price × quantity.
        $itemRows = array();
        foreach ($items as $item) {
            if (!is_object($item)) {
                continue;
            }
            $quantity = (int) (isset($item->Quantity) ? $item->Quantity : 0);
            $unitPrice = (float) (isset($item->UnitPrice) ? $item->UnitPrice : 0);
            if ($quantity < 1) {
                throw new InvalidArgumentException('Item quantity must be at least 1.');
            }
            if ($unitPrice < 0) {
                throw new InvalidArgumentException('Item price cannot be negative.');
            }
            $item->Quantity = $quantity;
            $item->UnitPrice = $unitPrice;
            $item->SubTotal = number_format($unitPrice * $quantity, 2, '.', '');
            $item->FeaturedImageUrl = isset($item->FeaturedImageUrl) ? $item->FeaturedImageUrl : '';
            $item->Size = isset($item->Size) ? $item->Size : '';
            $item->Colour = isset($item->Colour) ? $item->Colour : '';
            $item->ItemName = isset($item->ItemName) ? $item->ItemName : 'Item';
            $item->ItemType = isset($item->ItemType) ? $item->ItemType : '';
            $item->Measurements = isset($item->Measurements) ? $item->Measurements : array();
            $item->Metadata = isset($item->Metadata) ? $item->Metadata : new stdClass();
            $itemRows[] = array('UnitPrice' => $unitPrice, 'Quantity' => $quantity);
        }
        if (empty($itemRows)) {
            throw new InvalidArgumentException('An order needs at least one valid item.');
        }

        // Shipping is server-owned: collection is free, delivery is flat.
        $shippingLabel = isset($request->Shipping) ? (string) $request->Shipping : '';
        $isCollection = stripos($shippingLabel, 'collect') !== false;
        $shippingPrice = $shippingLabel === '' || $isCollection ? 0.0 : (float) Env::int('DELIVERY_FEE', 150);

        $totals = JobTotals::calculate($itemRows, $metadata, $shippingPrice);
        $metadata = JobTotals::applyTotalsToMetadata($metadata, $totals);
        $payfastAmount = (isset($request->PaymentAmount) && $request->PaymentAmount === 'deposit')
            ? round($totals['totalCost'] / 2, 2)
            : $totals['totalCost'];
        $metadata['payfastAmount'] = $payfastAmount;
        $metadata['dueToday'] = $payfastAmount;
        $request->TotalCost = $totals['totalCost']; // never the client total

        $requestKey = '';
        if (!empty($metadata['DraftOrderId'])) {
            $requestKey = (string) $metadata['DraftOrderId'];
        } elseif (!empty($metadata['IdempotencyKey'])) {
            $requestKey = (string) $metadata['IdempotencyKey'];
        }
        if ($requestKey !== '') {
            $existing = $this->jobForRequest($requestKey);
            if ($existing) {
                return $existing; // idempotent replay
            }
        }

        // Job shell defaults.
        $request->Tittle = !empty($request->Tittle) ? $request->Tittle : 'Online order';
        $request->JobType = 'Online Shop';
        $request->Status = !empty($request->Status) ? $request->Status : 'Not started';
        $request->Class = !empty($request->Class) ? $request->Class : 'not-started';
        $request->StatusId = 1;
        $request->StartDate = date('Y-m-d H:i:s');
        $request->CustomerId = isset($request->CustomerId) ? $request->CustomerId : '';
        $request->CustomerName = isset($request->CustomerName) ? $request->CustomerName : '';
        $request->Description = isset($request->Description) ? $request->Description : '';
        $request->TotalDays = isset($request->TotalDays) ? $request->TotalDays : 0;
        $request->ShippingPrice = $shippingPrice;
        $request->Metadata = $metadata;

        if (!empty($request->Customer) && is_object($request->Customer)) {
            $request->Customer->CompanyId = $companyId;
            if (empty($request->Customer->CustomerType)) {
                $request->Customer->CustomerType = 'Customer';
            }
            if (empty($request->Customer->Password)) {
                $request->Customer->Password = bin2hex(random_bytes(16));
            }
            if (!empty($request->Customer->Name)) {
                $request->CustomerName = $request->Customer->Name;
            }
        }

        $this->conn->beginTransaction();
        try {
            $number = DocumentCounter::issue($this->conn, $companyId);
            $request->JobNo = 'JOB' . $number;
            $metadata['InvoiceNo'] = 'INV' . $number;
            $request->Metadata = $metadata;

            $jobId = Auth::uuid();
            $jobModel = new Job($this->conn);
            $created = $jobModel->Create($jobId, $request);
            if (!is_array($created) || empty($created['JobId'])) {
                throw new RuntimeException('Could not create the order.');
            }

            if ($requestKey !== '') {
                $this->conn->prepare('INSERT INTO order_request (RequestKey, JobId) VALUES (?,?)')
                    ->execute(array($requestKey, $jobId));
            }

            $jobItemModel = new JobItem($this->conn);
            foreach ($items as $item) {
                $item->JobId = $jobId;
                $item->CompanyId = $companyId;
                $item->StatusId = isset($item->StatusId) ? $item->StatusId : 1;
                if (empty($item->CreateUserId)) {
                    $item->CreateUserId = $request->CreateUserId;
                }
                $item->ModifyUserId = $item->CreateUserId;
                $saved = $jobItemModel->Create($item);
                if (!is_array($saved) || empty($saved['JobItemId'])) {
                    throw new RuntimeException('Could not save an order item.');
                }
            }

            if (!empty($request->Customer) && !empty($request->Customer->Email)) {
                $customerModel = new Customer($this->conn);
                $existing = $customerModel->getByEmail($request->Customer->Email, $companyId);
                if ($existing && !empty($existing['CustomerId'])) {
                    $jobModel->UpdateCustomerId($existing['CustomerId'], $jobId);
                } else {
                    $newCustomer = $customerModel->add($request->Customer);
                    if (isset($newCustomer['CustomerId'])) {
                        $jobModel->UpdateCustomerId($newCustomer['CustomerId'], $jobId);
                    }
                }
            }

            if ($requestKey !== '') {
                $notifications = new PaymentNotification($this->conn);
                $notifications->applyToJob($jobId, $requestKey);
            }

            $this->conn->commit();
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            if ($e instanceof PDOException && (string) $e->getCode() === '23000' && $requestKey !== '') {
                $existing = $this->jobForRequest($requestKey);
                if ($existing) {
                    return $existing;
                }
            }
            throw $e;
        }

        return $jobModel->GetJobById($jobId);
    }

    private function jobForRequest($requestKey)
    {
        $stmt = $this->conn->prepare('SELECT JobId FROM order_request WHERE RequestKey = ?');
        $stmt->execute(array($requestKey));
        $jobId = $stmt->fetchColumn();
        if (!$jobId) {
            return null;
        }
        $job = new Job($this->conn);
        return $job->GetJobById($jobId);
    }

    private function serverDiscount($metadata, $companyId)
    {
        $client = isset($metadata['discount']) ? $metadata['discount'] : null;
        if (is_object($client)) {
            $client = get_object_vars($client);
        }
        if (empty($client['DiscountCode'])) {
            return null;
        }

        $discounts = new Discounts($this->conn);
        $server = $discounts->getByDiscountCode($client['DiscountCode'], $companyId);
        if (!is_array($server) || empty($server['DiscountCode'])) {
            return null;
        }
        if (isset($server['Method']) && $server['Method'] !== 'Discount Code') {
            return null;
        }

        $now = time();
        if (!empty($server['StartDate'])) {
            $start = strtotime(trim($server['StartDate'] . ' ' . (isset($server['StartTime']) ? $server['StartTime'] : '00:00:00')));
            if ($start && $start > $now) {
                return null;
            }
        }
        if (!empty($server['EndDate'])) {
            $end = strtotime(trim($server['EndDate'] . ' ' . (isset($server['EndTime']) ? $server['EndTime'] : '23:59:59')));
            if ($end && $end < $now) {
                return null;
            }
        }
        return $server;
    }

    private function toArray($value)
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_object($value)) {
            return get_object_vars($value);
        }
        return array();
    }
}