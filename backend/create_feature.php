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

$title       = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$linkUrl     = trim($_POST['link_url'] ?? '');

if ($title === '') {
    echo json_encode(["success" => false, "message" => "Title is required."]);
    exit;
}

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS feature_cards (
        id INT AUTO_INCREMENT PRIMARY KEY,
        image VARCHAR(255) DEFAULT NULL,
        title VARCHAR(100) DEFAULT NULL,
        description VARCHAR(300) DEFAULT NULL,
        link_url VARCHAR(255) DEFAULT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $linkColumn = $conn->query("SHOW COLUMNS FROM feature_cards LIKE 'link_url'")->fetch();
    if (!$linkColumn) {
        $conn->exec("ALTER TABLE feature_cards ADD COLUMN link_url VARCHAR(255) DEFAULT NULL");
    }

    $image = null;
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
        $image = $newName;
    }

    $maxOrder = (int)$conn->query("SELECT COALESCE(MAX(sort_order), -1) FROM feature_cards")->fetchColumn();

    $stmt = $conn->prepare("INSERT INTO feature_cards (image, title, description, link_url, sort_order) VALUES (:image, :title, :description, :link_url, :sort_order)");
    $stmt->execute([':image' => $image, ':title' => $title, ':description' => $description, ':link_url' => $linkUrl, ':sort_order' => $maxOrder + 1]);

    echo json_encode(["success" => true, "id" => $conn->lastInsertId()]);
} catch (PDOException $e) {
    error_log('backend/create_feature.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
