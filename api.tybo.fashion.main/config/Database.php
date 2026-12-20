<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/headers.php';
require_once __DIR__ . '/../common/common.php';

class Database
{
  public function connect()
  {
    $conn = null;
    try {
      // Credentials come from the environment (.env locally). Never hardcode.
      $host = Env::get('DB_HOST', 'mysql');
      $port = Env::get('DB_PORT', '3306');
      $name = Env::get('DB_NAME', 'tybo_fashion');
      $user = Env::get('DB_USER', 'docker');
      $pass = Env::get('DB_PASS', 'docker');

      $conn = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user,
        $pass
      );

      $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
      // Never leak connection details to the client.
      error_log('Database connection failed: ' . $e->getMessage());
    }
    return $conn;
  }
  public function getGuid($conn)
  {
    $stmt = $conn->prepare("SELECT uuid() as ID from dual");
    $stmt->execute(array());

    if ($stmt->rowCount()) {
      $uuid = $stmt->fetch(PDO::FETCH_ASSOC);
      return $uuid['ID'];
    }
  }
}

function cleanUtf8Array($arr)
{
  return array_map(function ($item) {
    return is_array($item)
      ? cleanUtf8Array($item)
      : (is_string($item) ? mb_convert_encoding($item, 'UTF-8', 'UTF-8') : $item);
  }, $arr);
}


function logData($message)
{
  error_log("-----------------------------------------------------");
  error_log("-----------------------------------------------------");
  error_log("-----------------------------------------------------");
  error_log("-----------------------------------------------------");
  error_log("-----------------------------------------------------");
  error_log($message);
  error_log("-----------------------------------------------------");
  error_log("-----------------------------------------------------");
  error_log("-----------------------------------------------------");
  error_log("-----------------------------------------------------");
  error_log("-----------------------------------------------------");
}
