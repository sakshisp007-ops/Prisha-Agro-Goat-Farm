<?php
// ============================================================
//  sell_goat.php  — Submit a goat listing (Sell Your Goat form)
//  Fields: owner, phone, location, breed, age, weight,
//          price, use, notes, photos (file upload)
// ============================================================

require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

// --- Collect & validate ---
$owner    = clean($_POST['owner']    ?? '');
$phone    = clean($_POST['phone']    ?? '');
$location = clean($_POST['location'] ?? '');
$breed    = clean($_POST['breed']    ?? '');
$age      = (int)($_POST['age']      ?? 0);
$weight   = (float)($_POST['weight'] ?? 0);
$price    = (float)($_POST['price']  ?? 0);
$use      = clean($_POST['use']      ?? 'Breeding');
$notes    = clean($_POST['notes']    ?? '');

$allowedUses = ['Breeding', 'Dairy', 'Meat'];
if (!in_array($use, $allowedUses)) $use = 'Breeding';

if (!$owner || !$phone || !$location || !$breed) {
    jsonResponse(false, 'Owner name, phone, location and breed are required.');
}

if (!preg_match('/^[0-9]{10}$/', $phone)) {
    jsonResponse(false, 'Please enter a valid 10-digit phone number.');
}

if ($age < 1 || $age > 120) {
    jsonResponse(false, 'Age must be between 1 and 120 months.');
}

if ($weight < 5 || $weight > 150) {
    jsonResponse(false, 'Weight must be between 5 and 150 kg.');
}

if ($price < 1000) {
    jsonResponse(false, 'Price must be at least ₹1,000.');
}

// --- Handle photo upload ---
$imageUrl = null;
if (!empty($_FILES['photos']['name'][0])) {
    $file       = $_FILES['photos'];
    $allowed    = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $maxSize    = 5 * 1024 * 1024; // 5 MB

    // Only process the first photo
    $tmpName  = $file['tmp_name'][0];
    $mimeType = mime_content_type($tmpName);

    if (!in_array($mimeType, $allowed)) {
        jsonResponse(false, 'Only JPG, PNG, WEBP or GIF images are allowed.');
    }

    if ($file['size'][0] > $maxSize) {
        jsonResponse(false, 'Image must be smaller than 5 MB.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $ext      = pathinfo($file['name'][0], PATHINFO_EXTENSION);
    $filename = 'goat_' . uniqid() . '.' . strtolower($ext);
    $dest     = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($tmpName, $dest)) {
        jsonResponse(false, 'Failed to save image. Please try again.');
    }

    $imageUrl = UPLOAD_URL . $filename;
}

// --- Get user_id from session if logged in ---
$userId = null;
@session_start();
if (!empty($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
}

// --- Insert listing ---
$db   = getDB();
$stmt = $db->prepare(
    'INSERT INTO goat_listings
        (user_id, owner_name, phone, location, breed, age_months, weight_kg, price, use_category, health_notes, image_url, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
);
$stmt->execute([$userId, $owner, $phone, $location, $breed, $age, $weight, $price, $use, $notes, $imageUrl]);

jsonResponse(true, 'Your goat listing has been submitted! We will review and contact you shortly.', [
    'listing_id' => $db->lastInsertId()
]);
