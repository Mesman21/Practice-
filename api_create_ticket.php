<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';
session_start();

// 1. Перевіряємо, чи юзер залогінений
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["message" => "Ви не авторизовані. Увійдіть у систему."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"));

// Нам більше не треба applicant_name, ми беремо $_SESSION['user_id']
if (!empty($data->asset_id) && !empty($data->problem_description)) {
    try {
        $sql = "INSERT INTO tickets (asset_id, user_id, phone, description, status, created_at)
                VALUES (:asset_id, :user_id, :phone, :desc, 'New', NOW())";

        $stmt = $pdo->prepare($sql);

        $phone = !empty($data->phone) ? $data->phone : ''; // Телефон необов'язковий

        $stmt->bindParam(":asset_id", $data->asset_id);
        $stmt->bindParam(":user_id", $_SESSION['user_id']); // <--- БЕРЕМО З СЕСІЇ (АВТОМАТИЧНО)
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":desc", $data->problem_description);

        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Заявку створено від імені ID: " . $_SESSION['user_id']]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Не вдалося створити заявку."]);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Неповні дані. Потрібні: asset_id, problem_description"]);
}
?>