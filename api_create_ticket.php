<?php
// api_create_ticket.php
require 'db.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

// Проста валідація
if (empty($input['inventory_number']) || empty($input['device_model'])) {
    echo json_encode(['error' => 'Заповніть модель та інвентарний номер']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. СТВОРЮЄМО ЛОКАЦІЮ (Завжди створюємо нову точку, щоб історія була точною)
    $stmt = $pdo->prepare("INSERT INTO locations (building, room, name) VALUES (:b, :r, 'Робоче місце')");
    $stmt->execute([
        ':b' => $input['building'] ?? 'Не вказано',
        ':r' => $input['room'] ?? ''
    ]);
    $location_id = $pdo->lastInsertId();

    // 2. СТВОРЮЄМО ТЕХНІКУ (ASSET)
    // ТУТ ГОЛОВНА ЗМІНА: Ми просто робимо INSERT.
    // Навіть якщо номер 202015 вже був 100 разів, ми створюємо 101-й запис.
    // У кожного запису буде свій унікальний ID (1, 2, 3...), тому вони не переплутаються.
    $stmt = $pdo->prepare("INSERT INTO assets (type, model, inventory_number, location_id) VALUES (:type, :model, :inv, :loc_id)");
    $stmt->execute([
        ':type'  => $input['type'] ?? 'Other',
        ':model' => $input['device_model'],
        ':inv'   => $input['inventory_number'], // Може повторюватись скільки завгодно
        ':loc_id'=> $location_id
    ]);
    $asset_id = $pdo->lastInsertId();

    // 3. ДОДАЄМО ДЕТАЛІ (CPU/RAM)
    if (!empty($input['spec_processor']) || !empty($input['spec_ram'])) {
        $stmt = $pdo->prepare("INSERT INTO asset_details (asset_id, processor, ram_size) VALUES (:aid, :cpu, :ram)");
        $stmt->execute([
            ':aid' => $asset_id,
            ':cpu' => $input['spec_processor'] ?? '',
            ':ram' => $input['spec_ram'] ?? ''
        ]);
    }

    // 4. СТВОРЮЄМО ЗАЯВКУ
    // Прив'язуємось до щойно створеного $asset_id
    $stmt = $pdo->prepare("INSERT INTO tickets (asset_id, client_name, phone_number, problem_description, status, user_id) VALUES (:aid, :client, :phone, :prob, 'New', NULL)");
    $stmt->execute([
        ':aid'    => $asset_id,
        ':client' => $input['client_name'],
        ':phone'  => $input['phone_number'],
        ':prob'   => $input['problem_description']
    ]);

    $newTicketId = $pdo->lastInsertId();
    $pdo->commit();

    echo json_encode(['message' => 'Заявку створено!', 'ticket_id' => $newTicketId]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Помилка: ' . $e->getMessage()]);
}
?>