<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

// Get data
$name     = clean($_POST['name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$phone    = clean($_POST['phone'] ?? '');

if (!$name || !$email || !$password) {
    jsonResponse(false, 'All fields are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Invalid email.');
}

// Check existing
$db = getDB();
$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);

if ($stmt->fetch()) {
    jsonResponse(false, 'Email already exists.');
}

// Insert
$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $db->prepare("
    INSERT INTO users (name, email, phone, password)
    VALUES (?, ?, ?, ?)
");

$stmt->execute([$name, $email, $phone, $hash]);

$userId = $db->lastInsertId();

// Start session
session_start();
$_SESSION['user_id'] = $userId;

// Response
jsonResponse(true, 'Registration successful', [
    'user' => [
        'id' => $userId,
        'name' => $name,
        'email' => $email
    ]
]);