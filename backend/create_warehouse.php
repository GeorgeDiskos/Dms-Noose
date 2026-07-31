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

$MAX_PHOTOS = 10;

$name        = trim($_POST['name'] ?? '');
$category    = trim($_POST['category'] ?? '');
$price       = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$description = trim($_POST['description'] ?? '');
$sizes       = json_decode($_POST['sizes'] ?? '[]', true) ?: [];

if ($name === '') {
    echo json_encode(["success" => false, "message" => "Product name is required."]);
    exit;
}

if ($price < 0) {
    echo json_encode(["success" => false, "message" => "Price cannot be negative."]);
    exit;
}

$imageUploadDir = dirname(__DIR__) . '/uploads/covers/';
if (!is_dir($imageUploadDir)) {
    mkdir($imageUploadDir, 0755, true);
}

$uploadedImages = [];
$imageFiles = $_FILES['images'] ?? null;
if (is_array($imageFiles) && is_array($imageFiles['tmp_name'])) {
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $count = min(count($imageFiles['tmp_name']), $MAX_PHOTOS);
    for ($i = 0; $i < $count; $i++) {
        if (($imageFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
        $ext = strtolower(pathinfo($imageFiles['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) continue;
        $newName = md5(time() . $imageFiles['name'][$i] . microtime(true) . $i) . '.' . $ext;
        if (is_uploaded_file($imageFiles['tmp_name'][$i]) && move_uploaded_file($imageFiles['tmp_name'][$i], $imageUploadDir . $newName)) {
            $uploadedImages[] = $newName;
        }
    }
}

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS warehouse_products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        category VARCHAR(100) DEFAULT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        description TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $priceColumn = $conn->query("SHOW COLUMNS FROM warehouse_products LIKE 'price'")->fetch();
    if (!$priceColumn) {
        $conn->exec("ALTER TABLE warehouse_products ADD COLUMN price DECIMAL(10,2) NOT NULL DEFAULT 0");
    }

    $descColumn = $conn->query("SHOW COLUMNS FROM warehouse_products LIKE 'description'")->fetch();
    if (!$descColumn) {
        $conn->exec("ALTER TABLE warehouse_products ADD COLUMN description TEXT DEFAULT NULL");
    }

    $conn->exec("CREATE TABLE IF NOT EXISTS warehouse_stock (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        size VARCHAR(20) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        FOREIGN KEY (product_id) REFERENCES warehouse_products(id) ON DELETE CASCADE
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS warehouse_product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES warehouse_products(id) ON DELETE CASCADE
    )");

    $stmt = $conn->prepare("INSERT INTO warehouse_products (name, category, price, description) VALUES (:name, :category, :price, :description)");
    $stmt->execute([':name' => $name, ':category' => $category, ':price' => $price, ':description' => $description]);

    $productId = (int)$conn->lastInsertId();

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

    if (!empty($uploadedImages)) {
        $imgStmt = $conn->prepare("INSERT INTO warehouse_product_images (product_id, image) VALUES (:product_id, :image)");
        foreach ($uploadedImages as $image) {
            $imgStmt->execute([':product_id' => $productId, ':image' => $image]);
        }
    }

    echo json_encode(["success" => true, "message" => "Product added to the warehouse!"]);
} catch (PDOException $e) {
    error_log('backend/create_warehouse.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
