<?php
// 1. Заголовки (щоб фронтенд міг до нас стукатись)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

session_start();
require_once 'db.php'; // <--- ОБОВ'ЯЗКОВО додай це, інакше $pdo не буде!

// 2. БЛОК БЕЗПЕКИ (Твій код)
// Перевірка: чи залогінений взагалі?
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Ви не авторизовані"]);
    exit;
}

// Перевірка: чи це Адмін?
if ($_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(["error" => "У вас немає прав доступу (Тільки для Адмінів)"]);
    exit;
}

// 3. БЛОК ВИДАЛЕННЯ (Те, що дописуємо)
$data = json_decode(file_get_contents("php://input"));

if (!empty($data->id)) {
    try {
        // Готуємо запит на видалення
        $stmt = $pdo->prepare("DELETE FROM assets WHERE id = :id");
        $stmt->bindParam(":id", $data->id);

        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                http_response_code(200);
                echo json_encode(["message" => "Техніку успішно видалено."]);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Техніку з таким ID не знайдено."]);
            }
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Не вдалося видалити."]);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Помилка БД: " . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Не вказано ID техніки."]);
}
?>