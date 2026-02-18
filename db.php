<?php
$host = 'localhost';
$user = 'eightbd1_sham';
$pass = 'Sham@Jarif_2024';
$dbname = 'eightbd1_styleage';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error); // ❗ Log error instead of printing
    http_response_code(500);
    exit;
}

if (!$conn->set_charset("utf8mb4")) {
    error_log("Error setting character set utf8mb4: " . $conn->error);
    http_response_code(500);
    exit;
}
