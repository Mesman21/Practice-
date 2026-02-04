<?php
// api_get_users.php
require 'db.php';
header('Content-Type: application/json');

try {
    // Вибираємо користувачів і назву їхньої ролі
    // (використовуємо role_name, бо так у тебе в базі)
    $sql = "
        SELECT u.id, u.username, u.role_id, r.role_name 
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.id
        ORDER BY u.id ASC
    ";

    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($users);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>