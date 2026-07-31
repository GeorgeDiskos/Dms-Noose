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

$albumId    = (int)($_POST['album_id'] ?? 0);
$title      = trim($_POST['title'] ?? '');
$year       = (int)($_POST['release_year'] ?? date('Y'));
$tracksJson = $_POST['tracks'] ?? '[]';
$tracks     = json_decode($tracksJson, true) ?: [];

if (!$albumId || $title === '') {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

try {
    // 1. Update album info
    $cover_image = null;

    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp'], true)) {
            $newName = md5(time() . $_FILES['cover']['name']) . '.' . $ext;
            $dir = dirname(__DIR__) . '/uploads/covers/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            if (is_uploaded_file($_FILES['cover']['tmp_name']) && move_uploaded_file($_FILES['cover']['tmp_name'], $dir . $newName)) {
                $cover_image = $newName;
            }
        }
    }

    if ($cover_image) {
        $stmt = $conn->prepare("UPDATE albums SET title=:title, release_year=:year, cover_image=:cover WHERE id=:id");
        $stmt->execute([':title' => $title, ':year' => $year, ':cover' => $cover_image, ':id' => $albumId]);
    } else {
        $stmt = $conn->prepare("UPDATE albums SET title=:title, release_year=:year WHERE id=:id");
        $stmt->execute([':title' => $title, ':year' => $year, ':id' => $albumId]);
    }

    // 2. Replace all tracks (delete old, insert new)
    $conn->prepare("DELETE FROM album_tracks WHERE album_id = :id")->execute([':id' => $albumId]);

    if (!empty($tracks)) {
        $trackUploadDir = dirname(__DIR__) . '/uploads/tracks/';
        if (!is_dir($trackUploadDir)) mkdir($trackUploadDir, 0755, true);

        $trackFiles = $_FILES['track_files'] ?? null;
        $allowedAudioExtensions = ['mp3', 'wav', 'm4a', 'ogg', 'aac'];

        $ins = $conn->prepare("INSERT INTO album_tracks (album_id, title, artist, audio_file) VALUES (:album_id, :title, :artist, :audio_file)");
        $index = 0;
        foreach ($tracks as $track) {
            $t = trim($track['title'] ?? '');
            if ($t === '') continue;

            $audioFile = trim($track['audio_file'] ?? '') ?: null;

            $fileTmpPath = $trackFiles['tmp_name'][$index] ?? null;
            $fileError = $trackFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE;
            $fileName = $trackFiles['name'][$index] ?? '';

            if (is_array($trackFiles) && is_string($fileTmpPath) && $fileTmpPath !== '' && $fileError === UPLOAD_ERR_OK) {
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                if (in_array($fileExtension, $allowedAudioExtensions, true)) {
                    $newFileName = md5(time() . $fileName . microtime(true)) . '.' . $fileExtension;
                    if (is_uploaded_file($fileTmpPath) && move_uploaded_file($fileTmpPath, $trackUploadDir . $newFileName)) {
                        $audioFile = $newFileName;
                    }
                }
            }

            $ins->execute([
                ':album_id'   => $albumId,
                ':title'      => $t,
                ':artist'     => trim($track['artist'] ?? ''),
                ':audio_file' => $audioFile
            ]);

            $index++;
        }
    }

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/update_album.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>