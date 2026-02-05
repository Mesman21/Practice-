<?php
// api_create_user.php
require 'db.php';
session_start(); // ОБОВ'ЯЗКОВО стартуємо сесію, щоб знати, хто стукає
header('Content-Type: application/json');

// 1. ЖОРСТКИЙ ФЕЙС-КОНТРОЛЬ
// Якщо ти не Адмін - до побачення.
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Доступ заборонено! Тільки Адмін може додавати людей.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['username']) || empty($input['password'])) {
    echo json_encode(['error' => 'Заповніть всі поля']);
    exit;
}

try {
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$input['username']]);
    if ($check->fetch()) {
        echo json_encode(['error' => 'Такий користувач вже існує']);
        exit;
    }

    $hashed_password = password_hash($input['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (username, password_hash, role_id) VALUES (:name, :pass, :role)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':name' => $input['username'],
        ':pass' => $hashed_password,
        ':role' => $input['role_id']
    ]);

    echo json_encode(['message' => 'Працівника успішно додано!']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Помилка бази: ' . $e->getMessage()]);
}
?>