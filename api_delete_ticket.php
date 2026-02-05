<?php
// api_delete_ticket.php
require 'db.php';
session_start();
header('Content-Type: application/json');

// 1. ЗАХИСТ: Тільки Адмін
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Тільки Адмін може видаляти заявки!']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['id'])) {
    echo json_encode(['error' => 'Не вказано ID']);
    exit;
}

try {
    // 2. ВИДАЛЕННЯ
    $stmt = $pdo->prepare("DELETE FROM tickets WHERE id = :id");
    $stmt->execute([':id' => $input['id']]);

    echo json_encode(['message' => 'Заявку видалено!']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Помилка: ' . $e->getMessage()]);
}
?>