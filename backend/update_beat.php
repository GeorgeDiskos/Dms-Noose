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

$beatId    = (int)($_POST['beat_id'] ?? 0);
$title     = trim($_POST['title'] ?? '');
$producer  = trim($_POST['producer'] ?? '');
$genre     = trim($_POST['genre'] ?? '');
$genre     = in_array($genre, $GENRES, true) ? $genre : null;
$bpm       = !empty($_POST['bpm']) ? (int)$_POST['bpm'] : null;
$price     = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$music_key = trim($_POST['music_key'] ?? '');
$music_key = in_array($music_key, $MUSIC_KEYS, true) ? $music_key : null;

if (!$beatId || $title === '') {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

if ($price < 0) {
    echo json_encode(["success" => false, "message" => "Price cannot be negative."]);
    exit;
}

try {
    $sql = "UPDATE beats SET title=:title, producer=:producer, genre=:genre, bpm=:bpm, price=:price, music_key=:music_key";
    $params = [
        ':title'     => $title,
        ':producer'  => $producer,
        ':genre'     => $genre,
        ':bpm'       => $bpm,
        ':price'     => $price,
        ':music_key' => $music_key,
        ':id'        => $beatId
    ];

    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $newName = md5(time() . $_FILES['cover']['name']) . '.' . $ext;
            $dir = dirname(__DIR__) . '/uploads/covers/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            if (is_uploaded_file($_FILES['cover']['tmp_name']) && move_uploaded_file($_FILES['cover']['tmp_name'], $dir . $newName)) {
                $sql .= ", cover_image=:cover_image";
                $params[':cover_image'] = $newName;
            }
        }
    }

    if (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['audio']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['mp3', 'wav', 'm4a', 'ogg', 'aac'], true)) {
            $newName = md5(time() . $_FILES['audio']['name'] . microtime(true)) . '.' . $ext;
            $dir = dirname(__DIR__) . '/uploads/tracks/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            if (is_uploaded_file($_FILES['audio']['tmp_name']) && move_uploaded_file($_FILES['audio']['tmp_name'], $dir . $newName)) {
                $sql .= ", audio_file=:audio_file";
                $params[':audio_file'] = $newName;
            }
        }
    }

    if (isset($_FILES['preview']) && $_FILES['preview']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['preview']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['mp3', 'wav', 'm4a', 'ogg', 'aac'], true)) {
            $newName = md5(time() . $_FILES['preview']['name'] . microtime(true)) . '.' . $ext;
            $dir = dirname(__DIR__) . '/uploads/tracks/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            if (is_uploaded_file($_FILES['preview']['tmp_name']) && move_uploaded_file($_FILES['preview']['tmp_name'], $dir . $newName)) {
                $sql .= ", preview_file=:preview_file";
                $params[':preview_file'] = $newName;
            }
        }
    }

    $sql .= " WHERE id=:id";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/update_beat.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
