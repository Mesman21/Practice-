<?php
// api_logout.php
session_start();
session_unset();
session_destroy(); // Знищуємо сесію

header("Content-Type: application/json");
echo json_encode(["message" => "Ви успішно вийшли"]);
?>*