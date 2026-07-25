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
    $albumStmt = $conn->prepare("SELECT cover_image FROM albums WHERE id = :id");
    $albumStmt->execute([':id' => $albumId]);
    $album = $albumStmt->fetch(PDO::FETCH_ASSOC);

    $trackStmt = $conn->prepare("SELECT audio_file FROM album_tracks WHERE album_id = :id");
    $trackStmt->execute([':id' => $albumId]);
    $tracks = $trackStmt->fetchAll(PDO::FETCH_ASSOC);

    // Tracks διαγράφονται αυτόματα λόγω ON DELETE CASCADE
    $stmt = $conn->prepare("DELETE FROM albums WHERE id = :id");
    $stmt->execute([':id' => $albumId]);

    if ($album && !empty($album['cover_image']) && $album['cover_image'] !== 'default_cover.jpg') {
        $path = dirname(__DIR__) . '/uploads/covers/' . $album['cover_image'];
        if (is_file($path)) unlink($path);
    }
    foreach ($tracks as $track) {
        if (!empty($track['audio_file'])) {
            $path = dirname(__DIR__) . '/uploads/tracks/' . $track['audio_file'];
            if (is_file($path)) unlink($path);
        }
    }

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>