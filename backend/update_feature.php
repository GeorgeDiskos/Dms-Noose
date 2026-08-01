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

$id          = (int)($_POST['id'] ?? 0);
$title       = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$linkUrl     = trim($_POST['link_url'] ?? '');

if (!$id) {
    echo json_encode(["success" => false, "message" => "Invalid card ID."]);
    exit;
}
if ($title === '') {
    echo json_encode(["success" => false, "message" => "Title is required."]);
    exit;
}

try {
    $existingStmt = $conn->prepare("SELECT image FROM feature_cards WHERE id = :id");
    $existingStmt->execute([':id' => $id]);
    $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        echo json_encode(["success" => false, "message" => "Card not found."]);
        exit;
    }

    $sql    = "UPDATE feature_cards SET title = :title, description = :description, link_url = :link_url";
    $params = [':title' => $title, ':description' => $description, ':link_url' => $linkUrl, ':id' => $id];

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

    $sql .= " WHERE id = :id";
    $conn->prepare($sql)->execute($params);

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/update_feature.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
