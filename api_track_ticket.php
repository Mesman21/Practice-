<?php
// api_track_ticket.php
require 'db.php';
header('Content-Type: application/json');

$id = $_GET['id'] ?? 0;

try {
    // 1. Беремо саму заявку
    $stmt = $pdo->prepare("SELECT id, status, problem_description, created_at, client_name FROM tickets WHERE id = ?");
    $stmt->execute([$id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ticket) {
        // 2. Беремо ОСТАННІЙ коментар майстра з логів
        // Шукаємо лог, де статус змінився на Done або Not_Done
        $logStmt = $pdo->prepare("SELECT comment, created_at FROM ticket_logs WHERE ticket_id = ? ORDER BY created_at DESC LIMIT 1");
        $logStmt->execute([$id]);
        $lastLog = $logStmt->fetch(PDO::FETCH_ASSOC);

        // Додаємо коментар до відповіді
        $ticket['master_comment'] = $lastLog['comment'] ?? 'В процесі...';
        $ticket['last_update'] = $lastLog['created_at'] ?? $ticket['created_at'];

        echo json_encode($ticket);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Заявку не знайдено']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server Error']);
}
?>