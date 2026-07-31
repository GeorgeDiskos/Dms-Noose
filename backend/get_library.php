<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS albums (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        release_year INT NOT NULL DEFAULT 2026,
        cover_image VARCHAR(255) NOT NULL DEFAULT 'default_cover.jpg',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS album_tracks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        album_id INT NOT NULL,
        title VARCHAR(150) NOT NULL,
        artist VARCHAR(150) DEFAULT NULL,
        duration VARCHAR(20) DEFAULT NULL,
        audio_file VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE
    )");

    $columnExists = $conn->query("SHOW COLUMNS FROM album_tracks LIKE 'audio_file'")->fetch();
    if (!$columnExists) {
        $conn->exec("ALTER TABLE album_tracks ADD COLUMN audio_file VARCHAR(255) DEFAULT NULL");
    }

    $stmt = $conn->query("SELECT id, title, release_year, cover_image FROM albums ORDER BY created_at DESC");
    $albums = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($albums as &$album) {
        $trackStmt = $conn->prepare("SELECT title, artist, duration, audio_file FROM album_tracks WHERE album_id = :album_id ORDER BY id");
        $trackStmt->execute([':album_id' => $album['id']]);
        $album['tracks'] = $trackStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(["success" => true, "albums" => $albums]);
} catch (PDOException $e) {
    error_log('backend/get_library.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>