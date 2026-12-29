<?php
// نستدعي ملف الاتصال بقاعدة البيانات وإعدادات الـ CORS
require 'config.php';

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

// نرجّع كل البيانات بصيغة JSON لتطبيق Flutter ليرسم منها الـ Charts والجدول
echo json_encode([
    "status" => "success",
    "top_borrowers" => $top_borrowers,
    "top_items" => $top_items,
    "loan_history" => $loan_history
]);
?>