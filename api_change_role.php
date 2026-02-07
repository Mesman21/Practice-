<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Доступ заборонено']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? 0;
$action = $input['action'] ?? 'change_role'; // 'change_role' або 'reset_password'

try {
    if ($action === 'reset_password') {
        // --- ЗМІНА ПАРОЛЯ ---
        if (empty($input['new_password'])) {
            echo json_encode(['error' => 'Пароль не може бути пустим']);
            exit;
        }
        $hash = password_hash($input['new_password'], PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$hash, $userId]);

        echo json_encode(['message' => 'Пароль успішно змінено!']);

    } else {
        // --- ЗМІНА РОЛІ (Стара логіка) ---
        if ($userId == $_SESSION['user_id']) {
            echo json_encode(['error' => 'Не можна змінювати роль собі']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE users SET role_id = ? WHERE id = ?");
        $stmt->execute([$input['new_role_id'], $userId]);

        echo json_encode(['message' => 'Роль змінено!']);
    }

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>