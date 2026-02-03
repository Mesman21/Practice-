<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';
session_start();

// 1. ЗАХИСТ: Тільки Адмін або Оператор можуть бачити заявки
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Operator')) {
    http_response_code(403);
    echo json_encode(["message" => "Доступ заборонено."]);
    exit;
}

try {
    // Вибираємо заявки + інфо про техніку + інфо про кабінет
    // Сортуємо: спочатку нові ('New'), потім старі
    $sql = "SELECT t.id, t.applicant_name, t.phone, t.description, t.status, t.created_at, 
                   a.model, a.inventory_number, l.room
            FROM tickets t
            LEFT JOIN assets a ON t.asset_id = a.id
            LEFT JOIN locations l ON a.location_id = l.id
            ORDER BY FIELD(t.status, 'New', 'In Progress', 'Done') ASC, t.created_at DESC";

    $stmt = $pdo->query($sql);
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($tickets);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>