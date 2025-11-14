<?php
// config.php
ini_set('display_errors', 0); // turn off in production
error_reporting(E_ALL);

$DB_DSN = "mysql:host=localhost;dbname=chama;charset=utf8mb4";
$DB_USER = "root";
$DB_PASS = "";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false, // use real prepares
];

try {
    $pdo = new PDO($DB_DSN, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // don't show DB error details to users
    error_log("DB connection failed: " . $e->getMessage());
    http_response_code(500);
    exit("Internal Server Error");
}
