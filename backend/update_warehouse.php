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

$MAX_PHOTOS = 10;

$productId       = (int)($_POST['product_id'] ?? 0);
$name            = trim($_POST['name'] ?? '');
$category        = trim($_POST['category'] ?? '');
$price           = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$description     = trim($_POST['description'] ?? '');
$sizes           = json_decode($_POST['sizes'] ?? '[]', true) ?: [];
$removeImageIds  = json_decode($_POST['remove_image_ids'] ?? '[]', true) ?: [];
$removeImageIds  = array_map('intval', $removeImageIds);

if (!$productId || $name === '') {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

if ($price < 0) {
    echo json_encode(["success" => false, "message" => "Price cannot be negative."]);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE warehouse_products SET name=:name, category=:category, price=:price, description=:description WHERE id=:id");
    $stmt->execute([':name' => $name, ':category' => $category, ':price' => $price, ':description' => $description, ':id' => $productId]);

    // If this product is already listed in the shop, keep its price in sync
    $merchTableExists = $conn->query("SHOW TABLES LIKE 'merch'")->fetch();
    if ($merchTableExists) {
        $conn->prepare("UPDATE merch SET price = :price WHERE product_id = :id")
             ->execute([':price' => $price, ':id' => $productId]);
    }

    // Replace all size/stock rows
    $conn->prepare("DELETE FROM warehouse_stock WHERE product_id = :id")->execute([':id' => $productId]);

    if (!empty($sizes)) {
        $sizeStmt = $conn->prepare("INSERT INTO warehouse_stock (product_id, size, stock) VALUES (:product_id, :size, :stock)");
        foreach ($sizes as $row) {
            $size = trim($row['size'] ?? '');
            if ($size === '') continue;
            $sizeStmt->execute([
                ':product_id' => $productId,
                ':size'       => $size,
                ':stock'      => max(0, (int)($row['stock'] ?? 0))
            ]);
        }
    }

    $conn->exec("CREATE TABLE IF NOT EXISTS warehouse_product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES warehouse_products(id) ON DELETE CASCADE
    )");

    // Remove any images the admin unchecked, deleting the files too
    if (!empty($removeImageIds)) {
        $placeholders = implode(',', array_fill(0, count($removeImageIds), '?'));
        $fetchStmt = $conn->prepare("SELECT id, image FROM warehouse_product_images WHERE product_id = ? AND id IN ($placeholders)");
        $fetchStmt->execute(array_merge([$productId], $removeImageIds));
        $toDelete = $fetchStmt->fetchAll(PDO::FETCH_ASSOC);

        $delStmt = $conn->prepare("DELETE FROM warehouse_product_images WHERE id = :id AND product_id = :product_id");
        foreach ($toDelete as $row) {
            $delStmt->execute([':id' => $row['id'], ':product_id' => $productId]);
            $path = dirname(__DIR__) . '/uploads/covers/' . $row['image'];
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    // Add any newly uploaded images, capped so the product never exceeds MAX_PHOTOS total
    $countStmt = $conn->prepare("SELECT COUNT(*) FROM warehouse_product_images WHERE product_id = :id");
    $countStmt->execute([':id' => $productId]);
    $remainingSlots = $MAX_PHOTOS - (int)$countStmt->fetchColumn();

    $imageFiles = $_FILES['images'] ?? null;
    if ($remainingSlots > 0 && is_array($imageFiles) && is_array($imageFiles['tmp_name'])) {
        $imageUploadDir = dirname(__DIR__) . '/uploads/covers/';
        if (!is_dir($imageUploadDir)) mkdir($imageUploadDir, 0755, true);

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $insertStmt = $conn->prepare("INSERT INTO warehouse_product_images (product_id, image) VALUES (:product_id, :image)");
        $count = min(count($imageFiles['tmp_name']), $remainingSlots);

        for ($i = 0; $i < $count; $i++) {
            if (($imageFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
            $ext = strtolower(pathinfo($imageFiles['name'][$i], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) continue;
            $newName = md5(time() . $imageFiles['name'][$i] . microtime(true) . $i) . '.' . $ext;
            if (is_uploaded_file($imageFiles['tmp_name'][$i]) && move_uploaded_file($imageFiles['tmp_name'][$i], $imageUploadDir . $newName)) {
                $insertStmt->execute([':product_id' => $productId, ':image' => $newName]);
            }
        }
    }

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    error_log('backend/update_warehouse.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
