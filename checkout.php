<?php
require_once 'config.php';
header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, 'Login required');
}

$data = json_decode(file_get_contents("php://input"), true);

$name  = $data['name'] ?? '';
$phone = $data['phone'] ?? '';
$email = $data['email'] ?? '';
$city  = $data['city'] ?? '';
$state = $data['state'] ?? '';
$cart  = $data['cart'] ?? '';
$total = $data['total'] ?? 0;
$payment_id = $data['payment_id'] ?? '';

$db = getDB();

$stmt = $db->prepare("
INSERT INTO orders (user_id, buyer_name, phone, email, city, state, cart_json, total_amount, payment_id)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->execute([
    $_SESSION['user_id'],
    $name,
    $phone,
    $email,
    $city,
    $state,
    $cart,
    $total,
    $payment_id
]);

jsonResponse(true, "Order saved successfully");