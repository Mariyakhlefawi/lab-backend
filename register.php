<?php
require 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
$full_name = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$role = $data['role'] ?? 'borrower';

if (empty($full_name) || empty($email) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit();
}

// التحقق من صيغة الإيميل ووجود الدومين
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Invalid email format"]);
    exit();
}

$domain = substr(strrchr($email, "@"), 1);
if (!checkdnsrr($domain, "MX")) {
    echo json_encode(["status" => "error", "message" => "Email domain does not exist"]);
    exit();
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$code = strval(rand(100000, 999999));

try {
    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, role, verification_code) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$full_name, $email, $hash, $role, $code]);
    
    // هون بتقدري تضيفي mail() لإرسال الكود، وحالياً منرجعه بالـ response للتجربة السريعة
    echo json_encode([
        "status" => "success",
        "message" => "Account created. Please verify your email.",
        "verification_code" => $code
    ]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Email already exists"]);
}
?>