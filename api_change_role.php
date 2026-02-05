<?php
// api_change_role.php
require 'db.php';
session_start();
header('Content-Type: application/json');

// Перевірка, чи це Адмін (безпека)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Тільки Адмін може міняти ролі!']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['user_id']) || empty($input['new_role_id'])) {
    echo json_encode(['error' => 'Не передані дані']);
    exit;
}

try {
    // Не дозволяємо Адміну випадково розжалувати самого себе (захист від дурня)
    if ($input['user_id'] == $_SESSION['user_id'] && $input['new_role_id'] != 1) {
        echo json_encode(['error' => 'Ви не можете змінити роль самому собі!']);
        exit;
    }

    // Оновлюємо роль
    $sql = "UPDATE users SET role_id = :role WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':role' => $input['new_role_id'],
        ':id'   => $input['user_id']
    ]);

    echo json_encode(['message' => 'Роль успішно змінено!']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Помилка бази: ' . $e->getMessage()]);
}
?>