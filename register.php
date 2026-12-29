<?php
require 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
$full_name = trim($data['full_name'] ?? '');
$email = strtolower(trim($data['email'] ?? ''));
$password = $data['password'] ?? '';

// دائماً borrower عند التسجيل العام لمنع تصعيد الصلاحيات
$role = 'borrower';

if (empty($full_name) || empty($email) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit();
}

if (strlen($password) < 6) {
    echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters"]);
    exit();
}

// التحقق من صيغة الإيميل ووجود الدومين
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Invalid email format"]);
    exit();
}

$domain = substr(strrchr($email, "@"), 1);
if (!checkdnsrr($domain, "MX") && !checkdnsrr($domain, "A")) {
    echo json_encode(["status" => "error", "message" => "Email domain does not exist"]);
    exit();
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$code = strval(random_int(100000, 999999));

try {
    // فحص إذا الإيميل مسجّل مسبقاً
    $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->execute([$email]);
    if ($check->fetch()) {
        echo json_encode(["status" => "error", "message" => "Email already exists"]);
        exit();
    }

    $stmt = $conn->prepare("
        INSERT INTO users (full_name, email, password_hash, role, verification_code, is_verified)
        VALUES (?, ?, ?, ?, ?, 0)
    ");
    $stmt->execute([$full_name, $email, $hash, $role, $code]);

    // للتجربة/العرض بدون إعداد SMTP خارجي على Railway
    echo json_encode([
        "status" => "success",
        "message" => "Account created. Please verify your email.",
        "verification_code" => $code
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Registration failed: " . $e->getMessage()
    ]);
}
?>
