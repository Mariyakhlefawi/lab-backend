<?php
header("Content-Type: application/json; charset=UTF-8");

echo json_encode([
    "status" => "success",
    "message" => "Campus Lab Equipment API is running",
    "endpoints" => [
        "login" => "/login.php",
        "register" => "/register.php",
        "equipment" => "/getequipment.php",
        "my_loans" => "/getmyloans.php",
        "admin_analytics" => "/adminanalytics.php",
        "manage_equipment" => "/mngequipment.php"
    ]
]);
?>
