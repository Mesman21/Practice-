<?php
// api_delete_user.php
require 'db.php';
session_start();
header('Content-Type: application/json');

// 1. ПЕРЕВІРКА: Тільки Адмін має право видаляти
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Тільки Адмін може видаляти користувачів!']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['user_id'])) {
    echo json_encode(['error' => 'Не вказано ID користувача']);
    exit;
}

try {
    // 2. ЗАХИСТ: Не можна видалити самого себе
    if ($input['user_id'] == $_SESSION['user_id']) {
        echo json_encode(['error' => 'Ви не можете видалити власний акаунт!']);
        exit;
    }

    // 3. ВИДАЛЕННЯ
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute([':id' => $input['user_id']]);

    echo json_encode(['message' => 'Користувача видалено!']);

} catch (PDOException $e) {
    http_response_code(500);
    // Якщо у юзера є прив'язані заявки, база може сваритися.
    // Але зазвичай краще просто видалити юзера, а в заявках user_id стане NULL (якщо налаштовано)
    // або видасть помилку, якщо є жорсткий зв'язок.
    echo json_encode(['error' => 'Помилка видалення: ' . $e->getMessage()]);
}
?>