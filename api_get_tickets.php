<?php
// api_get_tickets.php
require 'db.php';
session_start();
header('Content-Type: application/json');

// Перевірка доступу
if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$current_user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

try {
    // МАГІЯ SQL: Зшиваємо 4 таблиці разом (Tickets + Assets + Locations + Users)
    $sql = "SELECT 
                t.id, t.client_name, t.phone_number, t.problem_description, t.status, t.assigned_to,
                a.model AS device_model, 
                a.inventory_number,
                l.building, l.room,
                u.username AS master_name
            FROM tickets t
            LEFT JOIN assets a ON t.asset_id = a.id
            LEFT JOIN locations l ON a.location_id = l.id
            LEFT JOIN users u ON t.assigned_to = u.id "; // Тут беремо ім'я майстра

    // Фільтрація для Адміна та Оператора
    if ($role === 'Admin') {
        $sql .= "ORDER BY (t.status = 'New') DESC, t.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    } else {
        $sql .= "WHERE t.assigned_to IS NULL OR t.assigned_to = :my_id 
                 ORDER BY (t.status = 'New') DESC, t.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['my_id' => $current_user_id]);
    }

    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Формуємо красиву адресу для кожної заявки
    foreach ($tickets as &$ticket) {
        $build = $ticket['building'] ?? '';
        $room = $ticket['room'] ?? '';
        // Склеюємо адресу в один рядок
        $ticket['location_address'] = trim("$build $room") ?: 'Не вказано';
    }

    echo json_encode([
        'current_user_id' => $current_user_id,
        'role' => $role,
        'data' => $tickets
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>