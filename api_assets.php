<?php
// Дозволяємо фронтенду звертатися до нас (CORS), якщо вони на іншому порті
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';

try {
    // 1. Вибираємо техніку
    $stmt = $pdo->query("
        SELECT a.id, a.type, a.model, a.inventory_number, l.room 
        FROM assets a 
        LEFT JOIN locations l ON a.location_id = l.id
    ");
    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Віддаємо чистий JSON
    echo json_encode($assets);

} catch (PDOException $e) {
    // Якщо помилка — віддаємо її у JSON форматі
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>