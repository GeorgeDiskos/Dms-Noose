<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Unauthorized."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid method."]);
    exit;
}

$input   = json_decode(file_get_contents('php://input'), true);
$albumId = (int)($input['album_id'] ?? 0);

if (!$albumId) {
    echo json_encode(["success" => false, "message" => "Invalid album ID."]);
    exit;
}

try {
    // Tracks διαγράφονται αυτόματα λόγω ON DELETE CASCADE
    $stmt = $conn->prepare("DELETE FROM albums WHERE id = :id");
    $stmt->execute([':id' => $albumId]);

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>