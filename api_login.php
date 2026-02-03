<?php
// api_login.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';

session_start(); // Стартуємо сесію

// Отримуємо JSON від фронтенду
$data = json_decode(file_get_contents("php://input"));

if (!empty($data->username) && !empty($data->password)) {
    // Шукаємо користувача
    $stmt = $pdo->prepare("
        SELECT u.id, u.username, u.password_hash, r.role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.username = :username
    ");
    $stmt->execute(['username' => $data->username]);
    $user = $stmt->fetch();

    // Перевіряємо пароль
    if ($user && password_verify($data->password, $user['password_hash'])) {
        // Записуємо в сесію
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role_name'];

        http_response_code(200);
        echo json_encode([
            "message" => "Вхід успішний",
            "user" => [
                "id" => $user['id'],
                "username" => $user['username'],
                "role" => $user['role_name']
            ]
        ]);
    } else {
        http_response_code(401); // Unauthorized
        echo json_encode(["message" => "Невірний логін або пароль"]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Вкажіть username та password"]);
}
?>