<?php
// index.php
// Вказуємо, що ми віддаємо JSON (машинний код), а не HTML
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// Формуємо відповідь: статус сервера і список доступних посилань (ендпоінтів)
$response = [
    "project" => "IT Asset Management System",
    "status" => "running",
    "version" => "1.0.0",
    "server_time" => date("Y-m-d H:i:s"),
    "developer_message" => "Use endpoints below to fetch data",
    "endpoints" => [
        "get_all_assets" => "/praktuka/api_assets.php",      // Отримати список техніки
        "get_asset_details" => "/praktuka/get_asset_info.php?id=1", // Деталі (приклад)
        "auth_login" => "/praktuka/api_login.php",           // (Треба буде переробити логін під API)
        "create_ticket" => "/praktuka/api_create_ticket.php" // Створити заявку
    ]
];

// Виводимо це на екран
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>