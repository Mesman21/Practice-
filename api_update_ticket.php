<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'];
$userId = $_SESSION['user_id'] ?? 0;

try {
    $pdo->beginTransaction();

    // Дістаємо старі дані
    $oldStmt = $pdo->prepare("SELECT status FROM tickets WHERE id = ?");
    $oldStmt->execute([$id]);
    $oldData = $oldStmt->fetch(PDO::FETCH_ASSOC);
    $oldStatus = $oldData['status'];

    if (isset($input['action']) && $input['action'] === 'assign_me') {
        // Взяття в роботу
        $stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = 'In_Progress', accepted_at = NOW() WHERE id = ?");
        $stmt->execute([$userId, $id]);

        logToDb($pdo, $id, $userId, 'Взяв у роботу', 'New', 'In_Progress', 'Прийняв заявку');
    }
    elseif (isset($input['status'])) {
        // Зміна статусу
        $newStatus = $input['status'];
        $comment = $input['comment'] ?? '-';

        $sql = "UPDATE tickets SET status = :st";
        if ($newStatus == 'Done' || $newStatus == 'Not_Done') {
            $sql .= ", completed_at = NOW()";
        }
        $sql .= " WHERE id = :id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':st' => $newStatus, ':id' => $id]);

        logToDb($pdo, $id, $userId, 'Зміна статусу', $oldStatus, $newStatus, $comment);
    }

    $pdo->commit();
    echo json_encode(['message' => 'Оновлено']);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['error' => $e->getMessage()]);
}

function logToDb($pdo, $tid, $uid, $type, $old, $new, $com) {
    $stmt = $pdo->prepare("INSERT INTO ticket_logs (ticket_id, user_id, action_type, old_value, new_value, comment) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$tid, $uid, $type, $old, $new, $com]);
}
?>