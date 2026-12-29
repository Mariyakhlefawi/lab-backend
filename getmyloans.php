<?php
require 'config.php';

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if ($user_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Valid user_id is required"]);
    exit();
}

try {
    $stmt = $conn->prepare("
        SELECT l.id, e.name AS equipment_name, c.name AS category_name,
               lb.name AS lab_name, l.pickup_time, l.return_time, l.status
        FROM loans l
        JOIN equipment e ON l.equipment_id = e.id
        JOIN categories c ON e.category_id = c.id
        JOIN labs lb ON e.lab_id = lb.id
        WHERE l.borrower_id = ?
        ORDER BY l.pickup_time DESC
    ");
    $stmt->execute([$user_id]);
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "loans" => $loans
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>
