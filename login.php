<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

$identifier = trim($_POST['login_identifier'] ?? '');
$password   = $_POST['password'] ?? '';

if (!$identifier || !$password) {
    jsonResponse(false, 'All fields required.');
}

$db = getDB();

$stmt = $db->prepare("
    SELECT id, first_name, last_name, email, phone, password, role
    FROM users
    WHERE email = ? OR phone = ?
    LIMIT 1
");

$stmt->execute([$identifier, $identifier]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    jsonResponse(false, 'User not found.');
}

if (!password_verify($password, $user['password'])) {
    jsonResponse(false, 'Wrong password.');
}

// Start session
session_start();
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_role'] = $user['role'];

jsonResponse(true, 'Login successful', [
    'user' => [
        'id' => $user['id'],
        'name' => $user['first_name'] . ' ' . $user['last_name'],
        'email' => $user['email'],
        'role' => $user['role']
    ]
]);