<?php
// ============================================================
//  contact.php  — Save contact/inquiry message
//  Fields: name, phone, message
// ============================================================

require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

$name    = clean($_POST['name']    ?? '');
$phone   = clean($_POST['phone']   ?? '');
$message = clean($_POST['message'] ?? '');

if (!$name || !$phone || !$message) {
    jsonResponse(false, 'Name, phone and message are required.');
}

if (!preg_match('/^[0-9]{10}$/', $phone)) {
    jsonResponse(false, 'Please enter a valid 10-digit WhatsApp number.');
}

if (strlen($message) < 10) {
    jsonResponse(false, 'Message is too short. Please describe what you are looking for.');
}

$db   = getDB();
$stmt = $db->prepare(
    'INSERT INTO contact_messages (name, phone, message) VALUES (?, ?, ?)'
);
$stmt->execute([$name, $phone, $message]);

jsonResponse(true, 'Thank you, ' . $name . '! Your message has been received. We will contact you on WhatsApp soon.');
