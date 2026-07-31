<?php
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Ελέγχουμε αν υπάρχει session
if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    $role = strtolower($_SESSION['role'] ?? 'user');
    $email = '';

    require_once __DIR__ . '/config/config.php';
    try {
        $stmt = $conn->prepare("SELECT email FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $email = $stmt->fetchColumn() ?: '';
    } catch (PDOException $e) {
        $email = '';
    }

    echo json_encode([
        "logged_in" => true,
        "username" => $_SESSION['username'],
        "user_id" => $_SESSION['user_id'],
        "role" => $role,
        "email" => $email
    ]);
} else {
    echo json_encode([
        "logged_in" => false
    ]);
}
exit;
?>
