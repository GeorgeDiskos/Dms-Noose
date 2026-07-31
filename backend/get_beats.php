<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

$isAdmin = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true
    && strtolower($_SESSION['role'] ?? '') === 'admin';

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS beats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        producer VARCHAR(150) DEFAULT NULL,
        genre VARCHAR(100) DEFAULT NULL,
        bpm INT DEFAULT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        cover_image VARCHAR(255) NOT NULL DEFAULT 'default_cover.jpg',
        audio_file VARCHAR(255) DEFAULT NULL,
        preview_file VARCHAR(255) DEFAULT NULL,
        music_key VARCHAR(20) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $columnExists = $conn->query("SHOW COLUMNS FROM beats LIKE 'music_key'")->fetch();
    if (!$columnExists) {
        $conn->exec("ALTER TABLE beats ADD COLUMN music_key VARCHAR(20) DEFAULT NULL");
    }

    $previewColumnExists = $conn->query("SHOW COLUMNS FROM beats LIKE 'preview_file'")->fetch();
    if (!$previewColumnExists) {
        $conn->exec("ALTER TABLE beats ADD COLUMN preview_file VARCHAR(255) DEFAULT NULL");
    }

    $stmt = $conn->query("SELECT id, title, producer, genre, bpm, music_key, price, cover_image, audio_file, preview_file FROM beats ORDER BY created_at DESC");
    $beats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // The full (purchasable) audio file must never reach a non-admin client —
    // only the preview is meant to be public/streamable before a sale exists.
    if (!$isAdmin) {
        foreach ($beats as &$beat) {
            unset($beat['audio_file']);
        }
        unset($beat);
    }

    echo json_encode(["success" => true, "beats" => $beats]);
} catch (PDOException $e) {
    error_log('backend/get_beats.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
