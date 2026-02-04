<?php
// api_change_role.php
require 'db.php';
header('Content-Type: application/json');
session_start(); // Обов'язково стартуємо сесію

// 1. ДІАГНОСТИКА І ЗАХИСТ
// Перевіряємо, чи юзер залогінений і чи він Адмін
// Важливо: у базі роль має бути записана саме як 'Admin' (з великої літери, якщо так було при створенні)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode([
        'error' => 'Доступ заборонено. Тільки для Адміністраторів.',
        'debug_role' => $_SESSION['role'] ?? 'Не визначено' // Це покаже в консолі, ким тебе бачить сервер
    ]);
    exit;
}

// 2. ОТРИМАННЯ ДАНИХ
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['user_id']) || !isset($data['new_role_id'])) {
    echo json_encode(['error' => 'Не вистачає даних для зміни ролі']);
    exit;
}

try {
    // 3. ЗМІНА РОЛІ В БАЗІ
    $stmt = $pdo->prepare("UPDATE users SET role_id = ? WHERE id = ?");
    $stmt->execute([$data['new_role_id'], $data['user_id']]);

    echo json_encode(['message' => 'Роль успішно змінено!']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Помилка бази: ' . $e->getMessage()]);
}
?>