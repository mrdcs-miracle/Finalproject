<?php

$servername = 'localhost';
$username = 'root';
$password = '';
$dbname = 'customer_db';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset('utf8mb4');
    echo 'connected successfully';
} catch (mysqli_sql_exception $e) {
    echo "Database connection failed: " . $e->getMessage();
    exit;
}