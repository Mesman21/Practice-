<?php
// api_track_ticket.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';

// Перевіряємо, чи прийшов ID заявки від користувача
if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(["message" => "Не вказано ID заявки"]);
    exit;
}

$id = $_GET['id'];

try {
    // Шукаємо ТІЛЬКИ ОДНУ заявку за її ID
    // Також підтягуємо модель техніки, щоб показати юзеру
    $sql = "SELECT t.id, t.status, t.created_at, t.problem_description, a.model AS device_model
            FROM tickets t
            LEFT JOIN assets a ON t.asset_id = a.id
            WHERE t.id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $id);
    $stmt->execute();

    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ticket) {
        // Якщо знайшли — віддаємо JSON
        echo json_encode($ticket);
    } else {
        // Якщо такої заявки немає
        http_response_code(404);
        echo json_encode(["message" => "Заявку не знайдено"]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Помилка сервера: " . $e->getMessage()]);
}
?>