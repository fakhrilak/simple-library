<?php

$host = 'storage.zilog.zil';
$db   = 'library_app';
$user = 'zilog';
$pass = 'P@ssw0rd*1';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
    $pdo = new PDO($dsn, $user, $pass);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
?>
