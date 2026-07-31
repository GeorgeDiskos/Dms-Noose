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

$itemId      = (int)($_POST['item_id'] ?? 0);
$description = trim($_POST['description'] ?? '');
$price       = isset($_POST['price']) ? (float)$_POST['price'] : 0;

if (!$itemId) {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

if ($price < 0) {
    echo json_encode(["success" => false, "message" => "Price cannot be negative."]);
    exit;
}

try {
    $sql = "UPDATE merch SET description=:description, price=:price";
    $params = [
        ':description' => $description,
        ':price'       => $price,
        ':id'          => $itemId
    ];

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $newName = md5(time() . $_FILES['image']['name']) . '.' . $ext;
            $dir = dirname(__DIR__) . '/uploads/covers/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            if (is_uploaded_file($_FILES['image']['tmp_name']) && move_uploaded_file($_FILES['image']['tmp_name'], $dir . $newName)) {
                $sql .= ", image=:image";
                $params[':image'] = $newName;
            }
        }
    }

    $sql .= " WHERE id=:id";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/update_merch.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
