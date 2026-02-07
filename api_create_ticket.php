<?php
// api_create_ticket.php
require 'db.php';
header('Content-Type: application/json');

// Отримуємо дані
$input = json_decode(file_get_contents('php://input'), true);

// Перевірка, чи є опис
if (empty($input['problem_description']) || empty($input['client_name'])) {
    echo json_encode(['error' => 'Будь ласка, заповніть ім\'я та опис проблеми']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. СТВОРЮЄМО ЛОКАЦІЮ
    $stmt = $pdo->prepare("INSERT INTO locations (building, room, name) VALUES (:b, :r, 'Робоче місце')");
    $stmt->execute([
        ':b' => $input['building'] ?? 'Головний',
        ':r' => $input['room'] ?? 'Не вказано'
    ]);
    $location_id = $pdo->lastInsertId();

    // 2. СТВОРЮЄМО "НЕВІДОМИЙ ПРИСТРІЙ" (Щоб база не сварилася)
    $auto_inv = 'SYS-' . date('His') . rand(10,99);

    $stmt = $pdo->prepare("INSERT INTO assets (type, model, inventory_number, location_id) VALUES ('Other', 'Не вказано', :inv, :loc_id)");
    $stmt->execute([
        ':inv'    => $auto_inv,
        ':loc_id' => $location_id
    ]);
    $asset_id = $pdo->lastInsertId();

    // 3. СТВОРЮЄМО ЗАЯВКУ
    $stmt = $pdo->prepare("INSERT INTO tickets (asset_id, client_name, phone_number, problem_description, status, created_at) VALUES (:aid, :client, :phone, :prob, 'New', NOW())");
    $stmt->execute([
        ':aid'    => $asset_id,
        ':client' => $input['client_name'],
        ':phone'  => $input['phone_number'],
        ':prob'   => $input['problem_description']
    ]);

    $newTicketId = $pdo->lastInsertId();

    // === 4. ПИШЕМО В ІСТОРІЮ (ЛОГИ) ===
    // Фіксуємо факт створення заявки
    $logStmt = $pdo->prepare("INSERT INTO ticket_logs (ticket_id, user_id, action_type, old_value, new_value, comment, created_at) VALUES (?, NULL, 'Створення', NULL, 'New', 'Заявка подана клієнтом', NOW())");
    $logStmt->execute([$newTicketId]);

    $pdo->commit();

    // ВІДПОВІДЬ
    echo json_encode([
        'message' => 'Заявку створено',
        'ticket_id' => $newTicketId
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['error' => 'Помилка бази даних: ' . $e->getMessage()]);
}
?>