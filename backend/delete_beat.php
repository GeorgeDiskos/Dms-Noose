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

$input  = json_decode(file_get_contents('php://input'), true);
$beatId = (int)($input['beat_id'] ?? 0);

if (!$beatId) {
    echo json_encode(["success" => false, "message" => "Invalid beat ID."]);
    exit;
}

try {
    $fetchStmt = $conn->prepare("SELECT cover_image, audio_file, preview_file FROM beats WHERE id = :id");
    $fetchStmt->execute([':id' => $beatId]);
    $beat = $fetchStmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("DELETE FROM beats WHERE id = :id");
    $stmt->execute([':id' => $beatId]);

    if ($beat) {
        if (!empty($beat['cover_image']) && $beat['cover_image'] !== 'default_cover.jpg') {
            $path = dirname(__DIR__) . '/uploads/covers/' . $beat['cover_image'];
            if (is_file($path)) unlink($path);
        }
        if (!empty($beat['audio_file'])) {
            $path = dirname(__DIR__) . '/uploads/tracks/' . $beat['audio_file'];
            if (is_file($path)) unlink($path);
        }
        if (!empty($beat['preview_file']) && $beat['preview_file'] !== ($beat['audio_file'] ?? null)) {
            $path = dirname(__DIR__) . '/uploads/tracks/' . $beat['preview_file'];
            if (is_file($path)) unlink($path);
        }
    }

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/delete_beat.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
