<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/session_guard.php';

require_valid_session('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid method."]);
    exit;
}
if (!csrf_verify()) {
    echo json_encode(["success" => false, "message" => "Invalid or missing security token. Please refresh the page and try again."]);
    exit;
}

$input  = json_decode(file_get_contents('php://input'), true);
$itemId = (int)($input['item_id'] ?? 0);

if (!$itemId) {
    echo json_encode(["success" => false, "message" => "Invalid item ID."]);
    exit;
}

try {
    $stmt = $conn->prepare("DELETE FROM merch WHERE id = :id");
    $stmt->execute([':id' => $itemId]);

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/delete_merch.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
