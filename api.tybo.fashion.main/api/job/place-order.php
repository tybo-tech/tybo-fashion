<?php
include_once '../../config/Database.php';
include_once '../../common/Auth.php';
include_once '../../models/OrderPlacement.php';

$response = array('success' => false, 'message' => '', 'data' => null);

try {
    $data = json_decode(file_get_contents('php://input'));
    if (!is_object($data)) {
        throw new InvalidArgumentException('Invalid input data.');
    }

    $database = new Database();
    $db = $database->connect();
    if (!($db instanceof PDO)) {
        throw new RuntimeException('Service unavailable.');
    }

    $authUser = Auth::currentUser($db);
    $placement = new OrderPlacement($db);
    $placed = $placement->place($data, $authUser);

    $response['success'] = true;
    $response['message'] = 'Order placed successfully.';
    $response['data'] = $placed;
} catch (InvalidArgumentException $e) {
    $response['message'] = $e->getMessage();
} catch (Throwable $e) {
    error_log('place-order failed: ' . $e->getMessage());
    $response['message'] = 'Order could not be placed. Please try again.';
}

echo json_encode($response);