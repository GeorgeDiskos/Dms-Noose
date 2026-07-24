<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Unauthorized."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid method."]);
    exit;
}

$itemId      = (int)($_POST['item_id'] ?? 0);
$title       = trim($_POST['title'] ?? '');
$category    = trim($_POST['category'] ?? '');
$description = trim($_POST['description'] ?? '');
$price       = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$sizes       = json_decode($_POST['sizes'] ?? '[]', true) ?: [];

if (!$itemId || $title === '') {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

if ($price < 0) {
    echo json_encode(["success" => false, "message" => "Price cannot be negative."]);
    exit;
}

try {
    $sql = "UPDATE merch SET title=:title, category=:category, description=:description, price=:price";
    $params = [
        ':title'       => $title,
        ':category'    => $category,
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

    // Replace all size/stock rows
    $conn->prepare("DELETE FROM merch_sizes WHERE merch_id = :id")->execute([':id' => $itemId]);

    if (!empty($sizes)) {
        $sizeStmt = $conn->prepare("INSERT INTO merch_sizes (merch_id, size, stock) VALUES (:merch_id, :size, :stock)");
        foreach ($sizes as $row) {
            $size = trim($row['size'] ?? '');
            if ($size === '') continue;
            $sizeStmt->execute([
                ':merch_id' => $itemId,
                ':size'     => $size,
                ':stock'    => max(0, (int)($row['stock'] ?? 0))
            ]);
        }
    }

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
