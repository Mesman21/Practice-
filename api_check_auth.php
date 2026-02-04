<?php
// api_check_auth.php
require 'db.php';
session_start();
header("Content-Type: application/json");

// Перевіряємо сесію
if (isset($_SESSION['user_id'])) {
    echo json_encode([
        "is_logged_in" => true,
        "role" => $_SESSION['role'] // Тут буде те, що записав login.php (Admin або Operator)
    ]);
} else {
    echo json_encode([
        "is_logged_in" => false
    ]);
}
?>

