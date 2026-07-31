<?php
session_start();

header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/csrf.php';



if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Unauthorized access."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit;
}
if (!csrf_verify()) {
    echo json_encode(["success" => false, "message" => "Invalid or missing security token. Please refresh the page and try again."]);
    exit;
}

$title = trim($_POST['title'] ?? '');
$release_year = !empty($_POST['release_year']) ? (int) $_POST['release_year'] : (int) date('Y');
$cover_image = 'default_cover.jpg';
$tracks = $_POST['tracks'] ?? [];
$trackFiles = $_FILES['track_files'] ?? null;

if (!is_array($tracks) || $tracks === []) {
    $trackTitles = $_POST['track_titles'] ?? [];
    $trackArtists = $_POST['track_artists'] ?? [];
    $tracks = [];

    $trackCount = max(count((array) $trackTitles), count((array) $trackArtists));
    for ($i = 0; $i < $trackCount; $i++) {
        $trackTitle = trim($trackTitles[$i] ?? '');
        if ($trackTitle === '') {
            continue;
        }

        $tracks[] = [
            'title' => $trackTitle,
            'artist' => trim($trackArtists[$i] ?? '')
        ];
    }
}

$trackUploadDir = dirname(__DIR__) . '/uploads/tracks/';
if (!is_dir($trackUploadDir)) {
    mkdir($trackUploadDir, 0755, true);
}

if ($title === '') {
    echo json_encode(["success" => false, "message" => "Title is required."]);
    exit;
}

if (isset($_FILES['cover']) && is_array($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['cover']['tmp_name'];
    $fileName = $_FILES['cover']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    if (in_array($fileExtension, $allowedExtensions, true)) {
        $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
        $coverUploadDir = dirname(__DIR__) . '/uploads/covers/';

        if (!is_dir($coverUploadDir)) {
            mkdir($coverUploadDir, 0755, true);
        }

        $destPath = $coverUploadDir . $newFileName;
        if (is_uploaded_file($fileTmpPath) && move_uploaded_file($fileTmpPath, $destPath)) {
            $cover_image = $newFileName;
        }
    }
}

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

    $stmt = $conn->prepare("INSERT INTO albums (title, release_year, cover_image) VALUES (:title, :release_year, :cover_image)");
    $stmt->execute([
        ':title' => $title,
        ':release_year' => $release_year,
        ':cover_image' => $cover_image
    ]);

    $albumId = (int) $conn->lastInsertId();

    if (is_array($tracks)) {
        $trackStmt = $conn->prepare("INSERT INTO album_tracks (album_id, title, artist, duration, audio_file) VALUES (:album_id, :title, :artist, :duration, :audio_file)");
        foreach (array_values($tracks) as $index => $track) {
            $trackTitle = trim($track['title'] ?? '');
            if ($trackTitle === '') {
                continue;
            }

            $audioFile = null;
            $fileTmpPath = $trackFiles['tmp_name'][$index] ?? null;
            $fileError = $trackFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE;
            $fileName = $trackFiles['name'][$index] ?? '';

            if (
                is_array($trackFiles) &&
                is_string($fileTmpPath) &&
                $fileTmpPath !== '' &&
                $fileError === UPLOAD_ERR_OK
            ) {
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedAudioExtensions = ['mp3', 'wav', 'm4a', 'ogg', 'aac'];

                if (in_array($fileExtension, $allowedAudioExtensions, true)) {
                    $newFileName = md5(time() . $fileName . microtime(true)) . '.' . $fileExtension;
                    $destPath = $trackUploadDir . $newFileName;
                    if (is_uploaded_file($fileTmpPath) && move_uploaded_file($fileTmpPath, $destPath)) {
                        $audioFile = $newFileName;
                    }
                }
            }

            $trackStmt->execute([
                ':album_id' => $albumId,
                ':title' => $trackTitle,
                ':artist' => trim($track['artist'] ?? ''),
                ':duration' => trim($track['duration'] ?? ''),
                ':audio_file' => $audioFile
            ]);
        }
    }

    echo json_encode(["success" => true, "message" => "Playlist created successfully!"]);
} catch (PDOException $e) {
    error_log('backend/create_album.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>