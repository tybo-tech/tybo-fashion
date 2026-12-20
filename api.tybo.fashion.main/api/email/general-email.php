<?php
// Retired: this endpoint was an unauthenticated open mail relay.
// Transactional mail is sent server-side through common/Mailer.php.
header('Content-Type: application/json');
http_response_code(410);
echo json_encode(array('error' => 'This endpoint has been retired.'));