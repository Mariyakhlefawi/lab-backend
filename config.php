<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host     = getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: '';
$port     = getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: '3306';
$db_name  = getenv('MYSQLDATABASE') ?: getenv('DB_NAME') ?: '';
$username = getenv('MYSQLUSER') ?: getenv('DB_USER') ?: '';
$password = getenv('MYSQLPASSWORD') ?: getenv('DB_PASS') ?: '';

if ($host === '' || $db_name === '' || $username === '') {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database environment variables are missing"]);
    exit();
}

try {
    $conn = new PDO(
        "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit();
}
?>
