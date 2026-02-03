<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';
session_start();

// 1. СУВОРИЙ ЗАХИСТ: Тільки Адмін!
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(["message" => "Доступ заборонено. Тільки для Адміністраторів."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"));

// Потрібно знати ID користувача і ID нової ролі (1=Admin, 2=Operator, 3=Guest)
if (!empty($data->user_id) && !empty($data->new_role_id)) {
    try {
        // Оновлюємо роль
        $stmt = $pdo->prepare("UPDATE users SET role_id = :role_id WHERE id = :id");
        $stmt->bindParam(":role_id", $data->new_role_id);
        $stmt->bindParam(":id", $data->user_id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(["message" => "Роль користувача успішно змінено."]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Не вдалося змінити роль."]);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Вкажіть user_id та new_role_id."]);
}
?>