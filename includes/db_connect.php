<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Central MySQL PDO Connection Handler

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'apexbank';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // If the database does not exist, let callers know (handles setup phases)
    if ($e->getCode() == 1049) {
        $pdo = null;
    } else {
        die("Connection failure: " . $e->getMessage());
    }
}
