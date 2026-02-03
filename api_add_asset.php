<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';
session_start();

// Тільки Адмін!
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(["message" => "Тільки Адмін може додавати техніку."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->type) && !empty($data->model) && !empty($data->inventory_number) && !empty($data->location_id)) {
    try {
        $sql = "INSERT INTO assets (type, model, inventory_number, location_id) VALUES (:type, :model, :inv, :loc)";
        $stmt = $pdo->prepare($sql);

        $stmt->bindParam(":type", $data->type);
        $stmt->bindParam(":model", $data->model);
        $stmt->bindParam(":inv", $data->inventory_number);
        $stmt->bindParam(":loc", $data->location_id);

        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Техніку успішно додано.", "id" => $pdo->lastInsertId()]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Не вдалося додати техніку."]);
        }
    } catch (PDOException $e) {
        http_response_code(500); // Швидше за все дублікат інвентарного номера
        echo json_encode(["error" => "Помилка (можливо, такий інвентарний номер вже є): " . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Неповні дані (потрібні: type, model, inventory_number, location_id)."]);
}
?>