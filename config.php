<?php
$host = "localhost";
$user = "root";
$pass = ""; // your DB password
$db   = "chama"; // your DB name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
