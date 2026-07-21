<?php
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Ελέγχουμε αν υπάρχει session
if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    $role = strtolower($_SESSION['role'] ?? 'user');

    echo json_encode([
        "logged_in" => true,
        "username" => $_SESSION['username'],
        "user_id" => $_SESSION['user_id'],
        "role" => $role
    ]);
} else {
    echo json_encode([
        "logged_in" => false
    ]);
}
exit;
?>
