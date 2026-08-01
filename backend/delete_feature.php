<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/csrf.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Unauthorized."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid method."]);
    exit;
}
if (!csrf_verify()) {
    echo json_encode(["success" => false, "message" => "Invalid or missing security token. Please refresh the page and try again."]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id   = (int)($data['id'] ?? 0);

if (!$id) {
    echo json_encode(["success" => false, "message" => "Invalid card ID."]);
    exit;
}

try {
    $existingStmt = $conn->prepare("SELECT image FROM feature_cards WHERE id = :id");
    $existingStmt->execute([':id' => $id]);
    $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("DELETE FROM feature_cards WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if ($existing && !empty($existing['image'])) {
        $imagePath = dirname(__DIR__) . '/uploads/covers/' . $existing['image'];
        if (is_file($imagePath)) {
            unlink($imagePath);
        }
    }

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/delete_feature.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
