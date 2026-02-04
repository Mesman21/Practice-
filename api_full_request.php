<?php
// api_full_request.php
require 'db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['error' => 'Дані не отримані']);
    exit;
}

try {
    // 0. ПЕРЕВІРКА НА ДУБЛІКАТ ІНВЕНТАРНОГО НОМЕРА
    if (!empty($data['inventory_number'])) {
        $checkStmt = $pdo->prepare("SELECT id FROM assets WHERE inventory_number = ?");
        $checkStmt->execute([$data['inventory_number']]);
        if ($checkStmt->fetch()) {
            // Якщо знайшли такий номер - зупиняємось і кажемо про це
            echo json_encode(['error' => 'Помилка: Техніка з номером ' . $data['inventory_number'] . ' вже існує в базі! Змініть номер.']);
            exit;
        }
    }

    $pdo->beginTransaction();

    // 1. ЛОКАЦІЯ
    $locStmt = $pdo->prepare("SELECT id FROM locations WHERE building = ? AND room = ?");
    $locStmt->execute([$data['building'], $data['room']]);
    $location = $locStmt->fetch();

    if ($location) {
        $location_id = $location['id'];
    } else {
        $pdo->prepare("INSERT INTO locations (building, room) VALUES (?, ?)")
            ->execute([$data['building'], $data['room']]);
        $location_id = $pdo->lastInsertId();
    }

    // 2. ТЕХНІКА
    $assetStmt = $pdo->prepare("
        INSERT INTO assets (inventory_number, type, model, location_id) 
        VALUES (?, ?, ?, ?)
    ");
    $assetStmt->execute([
        $data['inventory_number'] ?: null, // Якщо пусто, запише NULL (якщо база дозволяє)
        $data['type'],
        $data['model'],
        $location_id
    ]);
    $asset_id = $pdo->lastInsertId();

    // 3. ДЕТАЛІ
    $detailStmt = $pdo->prepare("
        INSERT INTO asset_details (asset_id, processor, ram_size, cartridge_model) 
        VALUES (?, ?, ?, ?)
    ");
    $detailStmt->execute([
        $asset_id,
        $data['processor'],
        $data['ram_size'],
        $data['cartridge_model']
    ]);

    // 4. ТЕКСТ ПРОБЛЕМИ
    $problemText = "";
    if (!empty($data['predefined_problem_id'])) {
        $probStmt = $pdo->prepare("SELECT problem_name FROM predefined_problems WHERE id = ?");
        $probStmt->execute([$data['predefined_problem_id']]);
        $probRow = $probStmt->fetch();
        if ($probRow) {
            $problemText = $probRow['problem_name'];
        }
    }

    // 5. ЗАЯВКА
    // Використовуємо user_id = 1 (Адмін)
    $ticketStmt = $pdo->prepare("
        INSERT INTO tickets (asset_id, user_id, client_name, phone_number, description, problem_description, status) 
        VALUES (?, 1, ?, ?, ?, ?, 'New')
    ");

    $ticketStmt->execute([
        $asset_id,
        $data['client_name'],
        $data['phone_number'],
        $data['description'],
        $problemText
    ]);

    $pdo->commit();
    echo json_encode(['message' => 'Заявку успішно створено!']);

} catch (PDOException $e) {
    // Якщо транзакція вже почалася - відкочуємо
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Якщо помилка все одно 1062 (наприклад, десь в іншому місці), ловимо її тут
    if ($e->getCode() == 23000 && strpos($e->getMessage(), '1062') !== false) {
        echo json_encode(['error' => 'Дублікат даних! Інвентарний номер вже зайнятий.']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Помилка бази: ' . $e->getMessage()]);
    }
}
?>