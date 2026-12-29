<?php
// نستدعي ملف الاتصال بقاعدة البيانات وإعدادات الـ CORS
require 'config.php';

// نقرأ البيانات القادمة من تطبيق Flutter بصيغة JSON
$data = json_decode(file_get_contents("php://input"), true);

// نقرأ نوع العملية المطلوبة: 'add' لإضافة معدة جديدة، أو 'update' لتعديل معدة موجودة
$action = $data['action'] ?? '';

if ($action === 'add') {
    // --- العملية الأولى: إضافة معدة جديدة ---
    $name = trim($data['name'] ?? '');               // اسم المعدة (مثل Oscilloscope)
    $description = trim($data['description'] ?? ''); // وصف المعدة ومواصفاتها
    $category_id = $data['category_id'] ?? null;     // رقم الفئة (Electronics, Robotics...)
    $lab_id = $data['lab_id'] ?? null;               // رقم المختبر
    $attendant_id = $data['attendant_id'] ?? null;   // رقم أمين المختبر المسؤول
    $total_stock = (int)($data['total_stock'] ?? 0); // العدد الكلي للقطع

    // نتحقق إنو البيانات الأساسية موجودة والكمية أكبر من صفر
    if (!$name || !$category_id || !$lab_id || !$attendant_id || $total_stock <= 0) {
        echo json_encode(["status" => "error", "message" => "All fields are required and stock must be > 0"]);
        exit();
    }

    // نُدخل المعدة الجديدة لجدول equipment
    $stmt = $conn->prepare("
        INSERT INTO equipment (name, description, category_id, lab_id, attendant_id, total_stock)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $description, $category_id, $lab_id, $attendant_id, $total_stock]);

    echo json_encode(["status" => "success", "message" => "Equipment added successfully!"]);

} elseif ($action === 'update') {
    // --- العملية الثانية: تعديل الكمية لمعدة موجودة ---
    $equipment_id = $data['equipment_id'] ?? null;   // رقم المعدة المراد تعديلها
    $new_stock = (int)($data['total_stock'] ?? 0);   // الكمية الجديدة

    if (!$equipment_id || $new_stock < 0) {
        echo json_encode(["status" => "error", "message" => "Valid equipment_id and total_stock are required"]);
        exit();
    }

    // --- شرط منع التعارض: التأكد إنو الكمية الجديدة ما بتقل عن عدد الحجوزات الحالية/القادمة ---
    $check = $conn->prepare("
        SELECT COUNT(*) FROM loans
        WHERE equipment_id = ?
          AND status IN ('upcoming', 'active')
    ");
    $check->execute([$equipment_id]);
    $active_loans_count = (int)$check->fetchColumn();

    // إذا أمين المختبر حاول يقلل الكمية لرقم أقل من القطع المحجوزة حالياً، نرفض التعديل
    if ($new_stock < $active_loans_count) {
        echo json_encode([
            "status" => "error",
            "message" => "Cannot reduce stock below $active_loans_count because of active/upcoming loans."
        ]);
        exit();
    }

    // إذا ما في تعارض، نحدّث الكمية بقاعدة البيانات
    $update = $conn->prepare("UPDATE equipment SET total_stock = ? WHERE id = ?");
    $update->execute([$new_stock, $equipment_id]);

    echo json_encode(["status" => "success", "message" => "Stock updated successfully!"]);
} else {
    echo json_encode(["status" => "error", "message" => "Invalid action. Use 'add' or 'update'."]);
}
?>