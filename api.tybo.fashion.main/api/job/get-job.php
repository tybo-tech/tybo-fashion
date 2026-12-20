<?php
include_once '../../config/Database.php';
include_once '../../models/Job.php';
include_once '../../common/Auth.php';

$JobId = isset($_GET['JobId']) ? trim((string) $_GET['JobId']) : '';
if ($JobId === '') {
    http_response_code(400);
    echo json_encode(array('error' => 'JobId is required.'));
    exit;
}

$database = new Database();
$db = $database->connect();

$job = new Job($db);
$result = $job->GetJobById($JobId);

if (!$result || (is_array($result) && isset($result['ERROR']))) {
    echo json_encode($result);
    exit;
}

$companyId = isset($result['CompanyId']) ? (string) $result['CompanyId'] : '';
$ownerId = isset($result['CreateUserId']) ? (string) $result['CreateUserId'] : '';
$authUser = Auth::currentUser($db);

if ($authUser) {
    $type = isset($authUser['UserType']) ? $authUser['UserType'] : '';
    $isStaff = in_array($type, array('Admin', 'Staff'), true);
    if ($isStaff) {
        $userCompany = isset($authUser['CompanyId']) ? (string) $authUser['CompanyId'] : '';
        if (!Auth::isPlatformAdmin($authUser) && $userCompany !== $companyId) {
            http_response_code(403);
            echo json_encode(array('error' => 'Forbidden.'));
            exit;
        }
    } elseif ((isset($authUser['UserId']) ? $authUser['UserId'] : '') !== $ownerId) {
        http_response_code(403);
        echo json_encode(array('error' => 'Forbidden.'));
        exit;
    }
} else {
    // Guest receipt: the unguessable JobId is the capability. Keep only what
    // the receipt page renders; never expose the customer, company, payment
    // journal, proof of payment, measurements or internal notes.
    unset($result['Customer'], $result['Company'], $result['Order'], $result['CountOrders']);

    $meta = isset($result['Metadata']) ? $result['Metadata'] : null;
    if (is_string($meta)) {
        $meta = json_decode($meta, true);
    } elseif (is_object($meta)) {
        $meta = get_object_vars($meta);
    }
    $meta = is_array($meta) ? $meta : array();
    $safeMeta = array_intersect_key($meta, array_flip(array('InvoiceNo', 'Source')));
    if (empty($safeMeta)) {
        $safeMeta = array('InvoiceNo' => isset($result['JobNo']) ? $result['JobNo'] : '');
    }
    $result['Metadata'] = $safeMeta;
    if (!empty($result['JobItems']) && is_array($result['JobItems'])) {
        $keep = array('JobItemId', 'ItemName', 'Size', 'Quantity', 'SubTotal', 'FeaturedImageUrl', 'ItemType', 'Colour');
        foreach ($result['JobItems'] as $index => $item) {
            if (is_array($item)) {
                $result['JobItems'][$index] = array_intersect_key($item, array_flip($keep));
            } elseif (is_object($item)) {
                foreach (get_object_vars($item) as $key => $value) {
                    if (!in_array($key, $keep, true)) {
                        unset($item->$key);
                    }
                }
            }
        }
    }
}

echo json_encode(cleanUtf8Array($result));