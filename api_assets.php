<?php
require 'db.php';
header('Content-Type: application/json');

// Отримуємо параметри фільтрації
$building = $_GET['building'] ?? '';
$room = $_GET['room'] ?? '';

try {
    $sql = "SELECT a.*, l.building, l.room, 
            d.processor, d.ram_size 
            FROM assets a
            LEFT JOIN locations l ON a.location_id = l.id
            LEFT JOIN asset_details d ON a.id = d.asset_id
            WHERE 1=1"; // Хак, щоб зручно додавати AND

    $params = [];

    if (!empty($building)) {
        $sql .= " AND l.building LIKE :b";
        $params[':b'] = "%$building%";
    }
    if (!empty($room)) {
        $sql .= " AND l.room LIKE :r";
        $params[':r'] = "%$room%";
    }

    $sql .= " ORDER BY l.building, l.room"; // Сортуємо по місцю

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>