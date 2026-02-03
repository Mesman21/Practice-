<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';
session_start();

// 1. ЗАХИСТ: Це можуть робити тільки Адмін або Оператор
// Гостей сюди не пускаємо
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Operator')) {
    http_response_code(403);
    echo json_encode(["message" => "У вас немає прав змінювати статус заявок."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"));

// Очікуємо ID тікета і новий статус (наприклад: "In Progress", "Done", "Closed")
if (!empty($data->id) && !empty($data->status)) {
    try {
        $stmt = $pdo->prepare("UPDATE tickets SET status = :status, updated_at = NOW() WHERE id = :id");
        $stmt->bindParam(":status", $data->status);
        $stmt->bindParam(":id", $data->id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(["message" => "Статус заявки оновлено."]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Не вдалося оновити статус."]);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Не вказано ID або новий статус."]);
}
?>