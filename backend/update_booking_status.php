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

$ALLOWED_STATUSES = ['pending', 'confirmed', 'cancelled'];

$data      = json_decode(file_get_contents('php://input'), true);
$bookingId = (int)($data['booking_id'] ?? 0);
$status    = trim($data['status'] ?? '');

if (!$bookingId || !in_array($status, $ALLOWED_STATUSES, true)) {
    echo json_encode(["success" => false, "message" => "Invalid request."]);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE studio_bookings SET status = :status WHERE id = :id");
    $stmt->execute([':status' => $status, ':id' => $bookingId]);

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/update_booking_status.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
