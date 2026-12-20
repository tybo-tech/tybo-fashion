<?php
// Removes one uploaded file. The client never controls a path:
// only the basename is used and it must resolve inside uploads/.
$fileName = isset($_GET['file']) ? (string) $_GET['file'] : '';
$data = array('Status' => 'Error');

$uploadsDir = realpath(__DIR__ . '/uploads');
$base = basename($fileName);
if ($fileName !== '' && $uploadsDir && $base !== '' && $base !== '.' && $base !== '..') {
    $target = realpath($uploadsDir . DIRECTORY_SEPARATOR . $base);
    $prefix = $uploadsDir . DIRECTORY_SEPARATOR;
    if ($target && strpos($target, $prefix) === 0 && is_file($target)) {
        if (unlink($target)) {
            $data['Status'] = 'Ok';
        }
    }
}

echo json_encode($data);