<?php
require 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
$borrower_id = isset($data['borrower_id']) ? (int)$data['borrower_id'] : 0;
$equipment_id = isset($data['equipment_id']) ? (int)$data['equipment_id'] : 0;
$pickup_raw = $data['pickup_time'] ?? null;
$return_raw = $data['return_time'] ?? null;

if ($borrower_id <= 0 || $equipment_id <= 0 || !$pickup_raw || !$return_raw) {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit();
}

$pickup_ts = strtotime($pickup_raw);
$return_ts = strtotime($return_raw);

if ($pickup_ts === false || $return_ts === false || $return_ts <= $pickup_ts) {
    echo json_encode(["status" => "error", "message" => "Invalid time window; return time must be after pickup time"]);
    exit();
}

$pickup_time = date('Y-m-d H:i:s', $pickup_ts);
$return_time = date('Y-m-d H:i:s', $return_ts);

try {
    $conn->beginTransaction();

    // 1. منع تعارض مواعيد الطالب
    $overlap = $conn->prepare("
        SELECT COUNT(*) FROM loans
        WHERE borrower_id = ?
          AND LOWER(status) IN ('upcoming', 'active')
          AND pickup_time < ? AND return_time > ?
    ");
    $overlap->execute([$borrower_id, $return_time, $pickup_time]);
    if ((int)$overlap->fetchColumn() > 0) {
        $conn->rollBack();
        echo json_encode(["status" => "error", "message" => "You already have an overlapping loan during this time."]);
        exit();
    }

    // 2. قفل سجل المعدة والتحقق من المخزون المتاح ضمن Transaction
    $eq = $conn->prepare("SELECT total_stock FROM equipment WHERE id = ? FOR UPDATE");
    $eq->execute([$equipment_id]);
    $total_stock = $eq->fetchColumn();

    if ($total_stock === false) {
        $conn->rollBack();
        echo json_encode(["status" => "error", "message" => "Equipment not found"]);
        exit();
    }

    $booked = $conn->prepare("
        SELECT COUNT(*) FROM loans
        WHERE equipment_id = ?
          AND LOWER(status) IN ('upcoming', 'active')
          AND pickup_time < ? AND return_time > ?
    ");
    $booked->execute([$equipment_id, $return_time, $pickup_time]);
    if ((int)$booked->fetchColumn() >= (int)$total_stock) {
        $conn->rollBack();
        echo json_encode(["status" => "error", "message" => "No units available for the selected time window."]);
        exit();
    }

    // 3. حفظ طلب الاستعارة
    $insert = $conn->prepare("
        INSERT INTO loans (borrower_id, equipment_id, pickup_time, return_time, status)
        VALUES (?, ?, ?, ?, 'upcoming')
    ");
    $insert->execute([$borrower_id, $equipment_id, $pickup_time, $return_time]);

    $conn->commit();
    echo json_encode(["status" => "success", "message" => "Loan request submitted successfully!"]);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>
