<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL); // Don't display errors to user
ini_set('log_errors', 1);

$host = "localhost";
$user = "root";
$password = "";
$database = "company_db"/*  "company_ai" */;

$conn = new mysqli($host, $user, $password, $database);

// Return JSON error instead of plain text
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode([
        "success" => false,
        "error" => "Database connection failed",
        "details" => $conn->connect_error
    ]);
    exit;
}

$conn->set_charset("utf8mb4");
