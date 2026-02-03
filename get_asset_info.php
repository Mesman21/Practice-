<?php
require_once 'db.php';

// Отримуємо ID, який нам передав JavaScript
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // Об'єднуємо таблицю техніки з таблицею деталей
    $stmt = $pdo->prepare("
        SELECT a.model, a.inventory_number, 
               d.processor, d.ram_size, d.storage, d.os_version, d.ip_address 
        FROM assets a
        LEFT JOIN asset_details d ON a.id = d.asset_id
        WHERE a.id = ?
    ");
    $stmt->execute([$id]);
    $result = $stmt->fetch();

    // Перетворюємо масив PHP у JSON
    echo json_encode($result);
}
?>