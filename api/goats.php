<?php
// ============================================================
//  api/goats.php  — Public API: return approved goat listings
//  Called by: loadGoatsFromAPI() in index.html
//  GET /api/goats.php                  → all approved listings
//  GET /api/goats.php?breed=Beetal     → filter by breed
//  GET /api/goats.php?use=Dairy        → filter by use
//  GET /api/goats.php?max_price=30000  → filter by price
//  GET /api/goats.php?id=5             → single listing
// ============================================================

require_once '../config.php';
header('Content-Type: application/json');

$db = getDB();

// Single listing by ID
if (!empty($_GET['id'])) {
    $id   = (int)$_GET['id'];
    $stmt = $db->prepare('SELECT * FROM goat_listings WHERE id = ? AND status = "approved"');
    $stmt->execute([$id]);
    $goat = $stmt->fetch();
    if (!$goat) {
        jsonResponse(false, 'Listing not found.');
    }
    jsonResponse(true, 'OK', ['goat' => $goat]);
}

// Build dynamic query
$where  = ['status = "approved"'];
$params = [];

if (!empty($_GET['breed'])) {
    $where[]  = 'breed LIKE ?';
    $params[] = '%' . $_GET['breed'] . '%';
}

if (!empty($_GET['use'])) {
    $where[]  = 'use_category = ?';
    $params[] = $_GET['use'];
}

if (!empty($_GET['region'])) {
    $where[]  = 'region LIKE ?';
    $params[] = '%' . $_GET['region'] . '%';
}

if (!empty($_GET['max_price'])) {
    $where[]  = 'price <= ?';
    $params[] = (float)$_GET['max_price'];
}

if (!empty($_GET['search'])) {
    $where[]  = '(breed LIKE ? OR location LIKE ? OR description LIKE ?)';
    $term     = '%' . $_GET['search'] . '%';
    $params   = array_merge($params, [$term, $term, $term]);
}

$sql  = 'SELECT * FROM goat_listings WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$goats = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'count'   => count($goats),
    'goats'   => $goats,
]);
