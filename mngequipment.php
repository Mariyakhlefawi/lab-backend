<?php
header('Content-Type: application/json; charset=utf-8');
require 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON payload"]);
    exit();
}

$action = $data['action'] ?? '';

try {
    if ($action === 'add') {
        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');
        $category_id = (int)($data['category_id'] ?? 0);
        $lab_id = (int)($data['lab_id'] ?? 0);
        $total_stock = (int)($data['total_stock'] ?? 0);

        if ($name === '' || $category_id <= 0 || $lab_id <= 0 || $total_stock <= 0) {
            echo json_encode(["status" => "error", "message" => "All fields are required and stock must be > 0"]);
            exit();
        }

        $stmt = $conn->prepare("
            INSERT INTO equipment (name, description, category_id, lab_id, total_stock)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $description, $category_id, $lab_id, $total_stock]);

        echo json_encode(["status" => "success", "message" => "Equipment added successfully!"]);
    } elseif ($action === 'update') {
        $equipment_id = (int)($data['equipment_id'] ?? 0);
        $new_stock = (int)($data['total_stock'] ?? -1);

        if ($equipment_id <= 0 || $new_stock < 0) {
            echo json_encode(["status" => "error", "message" => "Valid equipment_id and total_stock are required"]);
            exit();
        }

        $check = $conn->prepare("
            SELECT COUNT(*) FROM loans
            WHERE equipment_id = ?
              AND status IN ('upcoming', 'active')
        ");
        $check->execute([$equipment_id]);
        $active_loans_count = (int)$check->fetchColumn();

        if ($new_stock < $active_loans_count) {
            echo json_encode([
                "status" => "error",
                "message" => "Cannot reduce stock below $active_loans_count because of active/upcoming loans."
            ]);
            exit();
        }

        $update = $conn->prepare("UPDATE equipment SET total_stock = ? WHERE id = ?");
        $update->execute([$new_stock, $equipment_id]);

        echo json_encode(["status" => "success", "message" => "Stock updated successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid action. Use 'add' or 'update'."]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
