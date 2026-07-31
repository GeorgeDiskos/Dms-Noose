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

$MUSIC_KEYS = ['C Major','C Minor','C# Major','C# Minor','Db Major','Db Minor','D Major','D Minor',
    'D# Major','D# Minor','Eb Major','Eb Minor','E Major','E Minor','F Major','F Minor',
    'F# Major','F# Minor','Gb Major','Gb Minor','G Major','G Minor','G# Major','G# Minor',
    'Ab Major','Ab Minor','A Major','A Minor','A# Major','A# Minor','Bb Major','Bb Minor',
    'B Major','B Minor'];

// Same genre list Looperman uses for its beat search filters
$GENRES = ['8Bit Chiptune','Acid','Acoustic','Afrobeat','Ambient','Big Room','Blues','Boom Bap',
    'Breakbeat','Chill Out','Cinematic','Classical','Comedy','Country','Crunk','Dance','Dancehall',
    'Deep House','Dirty','Disco','Drum And Bass','Dub','Dubstep','EDM','Electro','Electronic',
    'Ethnic','Folk','Funk','Fusion','Garage','Glitch','Grime','Grunge','Hardcore','Hardstyle',
    'Heavy Metal','Hip Hop','House','Indie','Industrial','Jazz','Jungle','Latin','Lo-Fi','Math Rock',
    'Moombahton','Orchestral','Phonk','Pop','Psychedelic','Punk','Rap','Rave','Reggae','Reggaeton',
    'Religious','RnB','Rock','Samba','Ska','Soul','Spoken Word','Techno','Trance','Trap','Trip Hop',
    'UK Drill','Vaporwave','Weird'];

$title     = trim($_POST['title'] ?? '');
$producer  = trim($_POST['producer'] ?? '');
$genre     = trim($_POST['genre'] ?? '');
$genre     = in_array($genre, $GENRES, true) ? $genre : null;
$bpm       = !empty($_POST['bpm']) ? (int)$_POST['bpm'] : null;
$price     = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$music_key = trim($_POST['music_key'] ?? '');
$music_key = in_array($music_key, $MUSIC_KEYS, true) ? $music_key : null;

// Every field is required to list a beat — title, producer, genre, bpm, key,
// price, cover image, preview audio and the full (sellable) audio file.
if ($title === '') {
    echo json_encode(["success" => false, "message" => "Title is required."]);
    exit;
}
if ($producer === '') {
    echo json_encode(["success" => false, "message" => "Producer is required."]);
    exit;
}
if ($genre === null) {
    echo json_encode(["success" => false, "message" => "Please select a genre."]);
    exit;
}
if ($bpm === null) {
    echo json_encode(["success" => false, "message" => "BPM is required."]);
    exit;
}
if ($music_key === null) {
    echo json_encode(["success" => false, "message" => "Please select a key."]);
    exit;
}
if ($price < 0) {
    echo json_encode(["success" => false, "message" => "Price cannot be negative."]);
    exit;
}
if (!isset($_FILES['cover']) || $_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "Cover image is required."]);
    exit;
}
if (!isset($_FILES['preview']) || $_FILES['preview']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "Preview file is required."]);
    exit;
}
if (!isset($_FILES['audio']) || $_FILES['audio']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "message" => "Full beat file is required."]);
    exit;
}

$coverUploadDir = dirname(__DIR__) . '/uploads/covers/';
if (!is_dir($coverUploadDir)) {
    mkdir($coverUploadDir, 0755, true);
}

$cover_image = null;
$coverExt = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
if (!in_array($coverExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
    echo json_encode(["success" => false, "message" => "Cover image must be a jpg, png or webp file."]);
    exit;
}
$coverName = md5(time() . $_FILES['cover']['name']) . '.' . $coverExt;
if (is_uploaded_file($_FILES['cover']['tmp_name']) && move_uploaded_file($_FILES['cover']['tmp_name'], $coverUploadDir . $coverName)) {
    $cover_image = $coverName;
} else {
    echo json_encode(["success" => false, "message" => "Failed to upload the cover image."]);
    exit;
}

$trackUploadDir = dirname(__DIR__) . '/uploads/tracks/';
if (!is_dir($trackUploadDir)) {
    mkdir($trackUploadDir, 0755, true);
}

$allowedAudioExt = ['mp3', 'wav', 'm4a', 'ogg', 'aac'];

$previewExt = strtolower(pathinfo($_FILES['preview']['name'], PATHINFO_EXTENSION));
if (!in_array($previewExt, $allowedAudioExt, true)) {
    echo json_encode(["success" => false, "message" => "Preview file must be an audio file (mp3, wav, m4a, ogg, aac)."]);
    exit;
}
$preview_file = md5(time() . $_FILES['preview']['name'] . microtime(true)) . '.' . $previewExt;
if (!is_uploaded_file($_FILES['preview']['tmp_name']) || !move_uploaded_file($_FILES['preview']['tmp_name'], $trackUploadDir . $preview_file)) {
    echo json_encode(["success" => false, "message" => "Failed to upload the preview file."]);
    exit;
}

$audioExt = strtolower(pathinfo($_FILES['audio']['name'], PATHINFO_EXTENSION));
if (!in_array($audioExt, $allowedAudioExt, true)) {
    echo json_encode(["success" => false, "message" => "Full beat file must be an audio file (mp3, wav, m4a, ogg, aac)."]);
    exit;
}
$audio_file = md5(time() . $_FILES['audio']['name'] . microtime(true)) . '.' . $audioExt;
if (!is_uploaded_file($_FILES['audio']['tmp_name']) || !move_uploaded_file($_FILES['audio']['tmp_name'], $trackUploadDir . $audio_file)) {
    echo json_encode(["success" => false, "message" => "Failed to upload the full beat file."]);
    exit;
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

    $stmt = $conn->prepare("INSERT INTO beats (title, producer, genre, bpm, price, cover_image, audio_file, preview_file, music_key)
                             VALUES (:title, :producer, :genre, :bpm, :price, :cover_image, :audio_file, :preview_file, :music_key)");
    $stmt->execute([
        ':title'        => $title,
        ':producer'     => $producer,
        ':genre'        => $genre,
        ':bpm'          => $bpm,
        ':price'        => $price,
        ':cover_image'  => $cover_image,
        ':audio_file'   => $audio_file,
        ':preview_file' => $preview_file,
        ':music_key'    => $music_key
    ]);

    echo json_encode(["success" => true, "message" => "Beat added to the shop!"]);
} catch (PDOException $e) {
    error_log('backend/create_beat.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
