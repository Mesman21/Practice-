<?php
// api_update_ticket.php
require 'db.php';
session_start();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;
$action = $input['action'] ?? 'update_status'; // 'update_status' або 'assign_me'

if (!$id || !isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Помилка доступу або даних']);
    exit;
}

try {
    if ($action === 'assign_me') {
        // ЛОГІКА ПРИЙНЯТТЯ ЗАЯВКИ
        // 1. Перевіряємо, чи вона ще вільна
        $check = $pdo->prepare("SELECT assigned_to FROM tickets WHERE id = ?");
        $check->execute([$id]);
        $ticket = $check->fetch();

        if ($ticket['assigned_to'] !== null) {
            echo json_encode(['error' => 'Заявку вже забрали!']);
            exit;
        }

        // 2. Закріплюємо за поточним юзером
        $sql = "UPDATE tickets SET assigned_to = :uid, status = 'In_Progress' WHERE id = :tid";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['uid' => $_SESSION['user_id'], 'tid' => $id]);

        echo json_encode(['message' => 'Заявку прийнято!']);

    } else {
        // ЛОГІКА ЗМІНИ СТАТУСУ (Як було раніше)
        $status = $input['status'];
        $sql = "UPDATE tickets SET status = :status WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['status' => $status, 'id' => $id]);

        echo json_encode(['message' => 'Статус оновлено']);
    }

} catch (PDOException $e) {
    echo json_encode(['error' => 'SQL Error']);
}
?>