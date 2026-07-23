<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Unauthorized access."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit;
}

$MUSIC_KEYS = ['C Major','C Minor','C# Major','C# Minor','D Major','D Minor','D# Major','D# Minor',
    'E Major','E Minor','F Major','F Minor','F# Major','F# Minor','G Major','G Minor',
    'G# Major','G# Minor','A Major','A Minor','A# Major','A# Minor','B Major','B Minor'];

$title     = trim($_POST['title'] ?? '');
$producer  = trim($_POST['producer'] ?? '');
$genre     = trim($_POST['genre'] ?? '');
$bpm       = !empty($_POST['bpm']) ? (int)$_POST['bpm'] : null;
$price     = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$music_key = trim($_POST['music_key'] ?? '');
$music_key = in_array($music_key, $MUSIC_KEYS, true) ? $music_key : null;

if ($title === '') {
    echo json_encode(["success" => false, "message" => "Title is required."]);
    exit;
}

if ($price < 0) {
    echo json_encode(["success" => false, "message" => "Price cannot be negative."]);
    exit;
}

$cover_image = 'default_cover.jpg';
$audio_file  = null;

$coverUploadDir = dirname(__DIR__) . '/uploads/covers/';
if (!is_dir($coverUploadDir)) {
    mkdir($coverUploadDir, 0755, true);
}

if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $newName = md5(time() . $_FILES['cover']['name']) . '.' . $ext;
        if (is_uploaded_file($_FILES['cover']['tmp_name']) && move_uploaded_file($_FILES['cover']['tmp_name'], $coverUploadDir . $newName)) {
            $cover_image = $newName;
        }
    }
}

$trackUploadDir = dirname(__DIR__) . '/uploads/tracks/';
if (!is_dir($trackUploadDir)) {
    mkdir($trackUploadDir, 0755, true);
}

if (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['audio']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['mp3', 'wav', 'm4a', 'ogg', 'aac'], true)) {
        $newName = md5(time() . $_FILES['audio']['name'] . microtime(true)) . '.' . $ext;
        if (is_uploaded_file($_FILES['audio']['tmp_name']) && move_uploaded_file($_FILES['audio']['tmp_name'], $trackUploadDir . $newName)) {
            $audio_file = $newName;
        }
    }
}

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
        music_key VARCHAR(20) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $columnExists = $conn->query("SHOW COLUMNS FROM beats LIKE 'music_key'")->fetch();
    if (!$columnExists) {
        $conn->exec("ALTER TABLE beats ADD COLUMN music_key VARCHAR(20) DEFAULT NULL");
    }

    $stmt = $conn->prepare("INSERT INTO beats (title, producer, genre, bpm, price, cover_image, audio_file, music_key)
                             VALUES (:title, :producer, :genre, :bpm, :price, :cover_image, :audio_file, :music_key)");
    $stmt->execute([
        ':title'       => $title,
        ':producer'    => $producer,
        ':genre'       => $genre,
        ':bpm'         => $bpm,
        ':price'       => $price,
        ':cover_image' => $cover_image,
        ':audio_file'  => $audio_file,
        ':music_key'   => $music_key
    ]);

    echo json_encode(["success" => true, "message" => "Beat added to the shop!"]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
?>
