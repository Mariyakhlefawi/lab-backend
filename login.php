<?php
require 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password_hash'])) {
    echo json_encode(["status" => "error", "message" => "Invalid email or password"]);
    exit();
}

// إنشاء Token صالح لـ 24 ساعة
$token = bin2hex(random_bytes(32));
$expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));

$update = $conn->prepare("UPDATE users SET session_token = ?, session_expires_at = ? WHERE id = ?");
$update->execute([$token, $expires_at, $user['id']]);

echo json_encode([
    "status" => "success",
    "token" => $token,
    "expires_at" => $expires_at,
    "user" => [
        "id" => $user['id'],
        "full_name" => $user['full_name'],
        "email" => $user['email'],
        "role" => $user['role']
    ]
]);
?>

