<?php
// login.php
require 'db.php';
session_start();

// Отримуємо дані (з JSON або з форми)
$inputJSON = json_decode(file_get_contents('php://input'), true);
$username = $inputJSON['username'] ?? $_POST['username'] ?? '';
$password = $inputJSON['password'] ?? $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(['message' => 'Введіть логін і пароль']);
    exit;
}

try {
    // Шукаємо юзера (і його роль role_name)
    $stmt = $pdo->prepare("
        SELECT u.id, u.username, u.password_hash, r.role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.username = :username
    ");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Перевіряємо пароль
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role_name'];

        echo json_encode(['message' => 'Вхід успішний']);
    } else {
        http_response_code(401);
        echo json_encode(['message' => 'Невірний логін або пароль']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Помилка бази даних']);
}
?>