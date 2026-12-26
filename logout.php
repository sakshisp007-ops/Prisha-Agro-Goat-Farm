<?php
// ============================================================
//  logout.php  — Destroy session and redirect to homepage
// ============================================================

require_once 'config.php';
session_start();
session_unset();
session_destroy();

// If called via AJAX, return JSON; otherwise redirect
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
} else {
    header('Location: index.html');
}
exit;
