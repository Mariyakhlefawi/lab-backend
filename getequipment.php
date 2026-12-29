<?php
require 'config.php';

$category_id = $_GET['category_id'] ?? null;
$lab_id = $_GET['lab_id'] ?? null;
$pickup = $_GET['pickup_time'] ?? null;
$return = $_GET['return_time'] ?? null;

$sql = "SELECT e.*, c.name AS category_name, l.name AS lab_name, l.bay_capacity
        FROM equipment e
        JOIN categories c ON e.category_id = c.id
        JOIN labs l ON e.lab_id = l.id
        WHERE 1=1";
$params = [];

if ($category_id) {
    $sql .= " AND e.category_id = ?";
    $params[] = $category_id;
}
if ($lab_id) {
    $sql .= " AND e.lab_id = ?";
    $params[] = $lab_id;
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// إذا الطالب اختار وقت استلام وإرجاع، نحسب الكمية المتبقية بدون تعارض
if ($pickup && $return) {
    $filtered = [];
    foreach ($items as $item) {
        $check = $conn->prepare("
            SELECT COUNT(*) FROM loans
            WHERE equipment_id = ?
              AND status IN ('upcoming', 'active')
              AND pickup_time < ? AND return_time > ?
        ");
        $check->execute([$item['id'], $return, $pickup]);
        $booked_count = (int)$check->fetchColumn();
        $remaining = $item['total_stock'] - $booked_count;

        if ($remaining > 0) {
            $item['remaining_stock'] = $remaining;
            $filtered[] = $item;
        }
    }
    $items = $filtered;
} else {
    foreach ($items as &$item) {
        $item['remaining_stock'] = (int)$item['total_stock'];
    }
}

echo json_encode(["status" => "success", "equipment" => $items]);
?>