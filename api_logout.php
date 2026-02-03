<?php
// api_logout.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

session_start();
session_unset();
session_destroy();

http_response_code(200);
echo json_encode(["message" => "Ви успішно вийшли з системи"]);
?>