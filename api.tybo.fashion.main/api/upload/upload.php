<?php
// Public on purpose: used by admin media widgets AND guest checkout proof
// uploads. The stored path, extension and content are validated server-side.
include_once '../../config/Database.php';
include_once '../../models/Images.php';

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    echo json_encode('No file uploaded');
    exit;
}

$file = $_FILES['file'];
if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
    echo json_encode('failed' . (int) $file['error']);
    exit;
}

$maxBytes = 10 * 1024 * 1024;
if ((int) $file['size'] > $maxBytes) {
    echo json_encode('File too large');
    exit;
}

$allowedExtensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf');
$extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
if (!in_array($extension, $allowedExtensions, true)) {
    echo json_encode('Invalid file type');
    exit;
}

$allowedMime = array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf');
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);
if (!in_array($mime, $allowedMime, true)) {
    echo json_encode('Invalid file content');
    exit;
}

$target_dir = 'uploads/';
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0775, true);
}

// The client "name" is a hint only: basename it, sanitize it, and add entropy
// so it can never traverse directories or overwrite another file.
$hint = isset($_POST['name']) ? (string) $_POST['name'] : 'file';
$base = preg_replace('/[^A-Za-z0-9_-]/', '', pathinfo(basename($hint), PATHINFO_FILENAME));
if ($base === '') {
    $base = 'file';
}
$target_file = $target_dir . $base . '-' . bin2hex(random_bytes(6)) . '.' . $extension;

if (!move_uploaded_file($file['tmp_name'], $target_file)) {
    echo json_encode('failed' . (int) $file['error']);
    exit;
}

if (isset($_POST['Url'])) {
    $database = new Database();
    $db = $database->connect();
    $service = new Images($db);
    $url = $_POST['Url'] . $target_file;
    $result = $service->SaveUploaded(
        isset($_POST['OtherId']) ? $_POST['OtherId'] : '',
        isset($_POST['UserId']) ? $_POST['UserId'] : '',
        $url
    );
    echo json_encode($result);
} else {
    echo json_encode($target_file);
}