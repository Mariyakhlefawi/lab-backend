<?php
// نستدعي ملف الاتصال بقاعدة البيانات وإعدادات الـ CORS
require 'config.php';

try {
    // 1. أكثر 5 طلاب استعارة (Top Borrowers Chart)
    $top_borrowers_stmt = $conn->prepare("
        SELECT u.full_name, COUNT(l.id) AS total_loans
        FROM loans l
        JOIN users u ON l.borrower_id = u.id
        GROUP BY l.borrower_id, u.full_name
        ORDER BY total_loans DESC
        LIMIT 5
    ");
    $top_borrowers_stmt->execute();
    $top_borrowers = $top_borrowers_stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. أكثر 5 معدات طلباً (Top Equipment Items Chart)
    $top_items_stmt = $conn->prepare("
        SELECT e.name, COUNT(l.id) AS total_loans
        FROM loans l
        JOIN equipment e ON l.equipment_id = e.id
        GROUP BY l.equipment_id, e.name
        ORDER BY total_loans DESC
        LIMIT 5
    ");
    $top_items_stmt->execute();
    $top_items = $top_items_stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. سجل الاستعارات الكامل (Loan History: القديم، الحالي، القادم)
    $history_stmt = $conn->prepare("
        SELECT l.id, u.full_name AS borrower_name, e.name AS equipment_name,
               c.name AS category_name, lb.name AS lab_name,
               l.pickup_time, l.return_time, l.status
        FROM loans l
        JOIN users u ON l.borrower_id = u.id
        JOIN equipment e ON l.equipment_id = e.id
        JOIN categories c ON e.category_id = c.id
        JOIN labs lb ON e.lab_id = lb.id
        ORDER BY l.pickup_time DESC
    ");
    $history_stmt->execute();
    $loan_history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. دليل المشرفين (Attendants Directory)
    $attendants_stmt = $conn->prepare("
        SELECT id, full_name, email, role
        FROM users
        WHERE role = 'attendant'
        ORDER BY full_name ASC
    ");
    $attendants_stmt->execute();
    $attendants = $attendants_stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. دليل المعدات مع المخزون والفترات الزمنية (Equipment Directory)
    // ملاحظة: إذا جدول equipment ما فيه عمود availability_window، غيّري السطر لـ 'Standard Lab Hours' AS availability_window
    $equipment_stmt = $conn->prepare("
        SELECT e.id, e.name, c.name AS category_name, lb.name AS lab_name,
               e.total_stock, e.availability_window
        FROM equipment e
        JOIN categories c ON e.category_id = c.id
        JOIN labs lb ON e.lab_id = lb.id
        ORDER BY e.name ASC
    ");
    $equipment_stmt->execute();
    $equipment = $equipment_stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "top_borrowers" => $top_borrowers,
        "top_items" => $top_items,
        "loan_history" => $loan_history,
        "attendants" => $attendants,
        "equipment" => $equipment
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Failed to load admin analytics: " . $e->getMessage()
    ]);
}
?>
