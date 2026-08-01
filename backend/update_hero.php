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

$side        = trim($_POST['side'] ?? '');
$caption     = trim($_POST['caption'] ?? '');
$linkUrl     = trim($_POST['link_url'] ?? '');
$description = trim($_POST['description'] ?? '');

if (!in_array($side, ['left', 'right'], true)) {
    echo json_encode(["success" => false, "message" => "Invalid panel side."]);
    exit;
}

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS hero_panels (
        side VARCHAR(10) PRIMARY KEY,
        image VARCHAR(255) DEFAULT NULL,
        caption VARCHAR(150) DEFAULT NULL,
        link_url VARCHAR(255) DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $descColumn = $conn->query("SHOW COLUMNS FROM hero_panels LIKE 'description'")->fetch();
    if (!$descColumn) {
        $conn->exec("ALTER TABLE hero_panels ADD COLUMN description VARCHAR(300) DEFAULT NULL");
    }

    $existingStmt = $conn->prepare("SELECT image FROM hero_panels WHERE side = :side");
    $existingStmt->execute([':side' => $side]);
    $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $conn->prepare("INSERT INTO hero_panels (side) VALUES (:side)")->execute([':side' => $side]);
        $existing = ['image' => null];
    }

    $sql    = "UPDATE hero_panels SET caption = :caption, link_url = :link_url, description = :description";
    $params = [':caption' => $caption, ':link_url' => $linkUrl, ':description' => $description, ':side' => $side];

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            echo json_encode(["success" => false, "message" => "Image must be a jpg, png or webp file."]);
            exit;
        }

        $dir = dirname(__DIR__) . '/uploads/covers/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $newName = md5(time() . $_FILES['image']['name'] . microtime(true)) . '.' . $ext;
        if (!is_uploaded_file($_FILES['image']['tmp_name']) || !move_uploaded_file($_FILES['image']['tmp_name'], $dir . $newName)) {
            echo json_encode(["success" => false, "message" => "Failed to upload the image."]);
            exit;
        }

        $sql .= ", image = :image";
        $params[':image'] = $newName;

        if (!empty($existing['image'])) {
            $oldPath = $dir . $existing['image'];
            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }
    }

    $sql .= " WHERE side = :side";
    $conn->prepare($sql)->execute($params);

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/update_hero.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
