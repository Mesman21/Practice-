<?php
// api_get_tickets.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once 'db.php';
session_start();

// --- БЕЗПЕКА ---
// Розкоментуй це, коли запрацює логін. Поки хай буде так, щоб ти побачив таблицю.
/*
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Operator')) {
    http_response_code(403);
    echo json_encode(["message" => "Доступ заборонено."]);
    exit;
}
*/

try {
    // Цей запит НЕ змінює базу. Він просто читає дані з 4 таблиць одночасно.
    $sql = "
        SELECT 
            t.id,
            t.client_name,
            t.phone_number,
            t.problem_description,
            t.description,
            t.status,
            t.created_at,
            
            -- Тягнемо з таблиці assets (твоя назва model)
            a.type AS device_type,
            a.model AS device_model,
            a.inventory_number,
            
            -- Тягнемо з таблиці asset_details (твої назви processor, ram_size)
            d.processor AS spec_processor,
            d.ram_size AS spec_ram,
            
            -- Тягнемо з таблиці locations (твої назви building, room)
            CONCAT(l.building, ', Каб. ', l.room) AS location_address
            
        FROM tickets t
        LEFT JOIN assets a ON t.asset_id = a.id
        LEFT JOIN asset_details d ON a.id = d.asset_id
        LEFT JOIN locations l ON a.location_id = l.id
        
        ORDER BY t.created_at DESC
    ";

    $stmt = $pdo->query($sql);
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($tickets);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Помилка SQL: " . $e->getMessage()]);
}
?>