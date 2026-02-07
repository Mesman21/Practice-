<?php
// api_get_tickets.php
require 'db.php';
session_start();
header('Content-Type: application/json');

$userId = $_SESSION['user_id'] ?? 0;
$role = $_SESSION['role'] ?? 'Guest';
$view = $_GET['view'] ?? 'tickets';

try {
    if ($view === 'history') {
        // --- ІСТОРІЯ (Тільки для Адміна) ---
        if ($role !== 'Admin') {
            echo json_encode(['data' => []]); // Пусто для оператора
            exit;
        }

        $sql = "SELECT l.*, u.username, t.id as ticket_real_id 
                FROM ticket_logs l 
                LEFT JOIN users u ON l.user_id = u.id 
                LEFT JOIN tickets t ON l.ticket_id = t.id
                ORDER BY l.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $rawLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Перекладаємо статуси для історії
        $statusMap = [
            'New' => '🆕 Нова',
            'In_Progress' => '🛠 В роботі',
            'Done' => '✅ Готово',
            'Not_Done' => '❌ Не виконано',
            'Створення' => '✨ Створено'
        ];

        foreach ($rawLogs as &$log) {
            $log['old_value'] = $statusMap[$log['old_value']] ?? $log['old_value'];
            $log['new_value'] = $statusMap[$log['new_value']] ?? $log['new_value'];
        }

        $data = $rawLogs;

    } else {
        // --- ЗАЯВКИ ---
        $sql = "SELECT t.*, 
                a.model as device_model, a.inventory_number,
                l.building, l.room,
                u.username as master_name
                FROM tickets t
                LEFT JOIN assets a ON t.asset_id = a.id
                LEFT JOIN locations l ON a.location_id = l.id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE 1=1";

        // Фільтр для Оператора: Бачить тільки "Нові" АБО "Свої"
        if ($role !== 'Admin') {
            $sql .= " AND (t.assigned_to IS NULL OR t.assigned_to = :uid)";
        }

        $sql .= " ORDER BY FIELD(t.status, 'New', 'In_Progress', 'Not_Done', 'Done'), t.created_at DESC";

        $stmt = $pdo->prepare($sql);
        if ($role !== 'Admin') {
            $stmt->execute([':uid' => $userId]);
        } else {
            $stmt->execute();
        }

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'data' => $data,
        'current_user_id' => $userId,
        'role' => $role
    ]);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>