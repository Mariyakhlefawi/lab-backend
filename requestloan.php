<?php
require 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
$borrower_id = $data['borrower_id'] ?? null;
$equipment_id = $data['equipment_id'] ?? null;
$pickup_time = $data['pickup_time'] ?? null;
$return_time = $data['return_time'] ?? null;

if (!$borrower_id || !$equipment_id || !$pickup_time || !$return_time) {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit();
}

if ($return_time <= $pickup_time) {
    echo json_encode(["status" => "error", "message" => "Return time must be after pickup time"]);
    exit();
}

// 1. منع تعارض مواعيد الطالب (No Overlapping Borrower Loans)
$overlap = $conn->prepare("
    SELECT COUNT(*) FROM loans
    WHERE borrower_id = ?
      AND status IN ('upcoming', 'active')
      AND pickup_time < ? AND return_time > ?
");
$overlap->execute([$borrower_id, $return_time, $pickup_time]);
if ($overlap->fetchColumn() > 0) {
    echo json_encode(["status" => "error", "message" => "You already have an overlapping loan during this time."]);
    exit();
}

// 2. التأكد من الكمية المتاحة للمعدة (Equipment Stock Limit)
$eq = $conn->prepare("SELECT total_stock FROM equipment WHERE id = ?");
$eq->execute([$equipment_id]);
$total_stock = $eq->fetchColumn();

if ($total_stock === false) {
    echo json_encode(["status" => "error", "message" => "Equipment not found"]);
    exit();
}

$booked = $conn->prepare("
    SELECT COUNT(*) FROM loans
    WHERE equipment_id = ?
      AND status IN ('upcoming', 'active')
      AND pickup_time < ? AND return_time > ?
");
$booked->execute([$equipment_id, $return_time, $pickup_time]);
if ($booked->fetchColumn() >= $total_stock) {
    echo json_encode(["status" => "error", "message" => "No units available for the selected time window."]);
    exit();
}

// 3. حفظ طلب الاستعارة
$insert = $conn->prepare("
    INSERT INTO loans (borrower_id, equipment_id, pickup_time, return_time, status)
    VALUES (?, ?, ?, ?, 'upcoming')
");
$insert->execute([$borrower_id, $equipment_id, $pickup_time, $return_time]);

echo json_encode(["status" => "success", "message" => "Loan request submitted successfully!"]);
?>
