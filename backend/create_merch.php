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

$productId     = (int)($_POST['product_id'] ?? 0);
$description   = trim($_POST['description'] ?? '');
$price         = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$imageFilename = trim($_POST['image_filename'] ?? '');

if (!$productId) {
    echo json_encode(["success" => false, "message" => "Please choose a product from the warehouse."]);
    exit;
}

if ($price < 0) {
    echo json_encode(["success" => false, "message" => "Price cannot be negative."]);
    exit;
}

$image = 'default_cover.jpg';

$imageUploadDir = dirname(__DIR__) . '/uploads/covers/';
if (!is_dir($imageUploadDir)) {
    mkdir($imageUploadDir, 0755, true);
}

if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $newName = md5(time() . $_FILES['image']['name']) . '.' . $ext;
        if (is_uploaded_file($_FILES['image']['tmp_name']) && move_uploaded_file($_FILES['image']['tmp_name'], $imageUploadDir . $newName)) {
            $image = $newName;
        }
    }
}

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS warehouse_product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES warehouse_products(id) ON DELETE CASCADE
    )");

    if ($image === 'default_cover.jpg' && $imageFilename !== '') {
        // Quick-add flow: reuse one of the product's existing warehouse photos
        // instead of requiring a fresh upload. Verify it actually belongs to
        // this product before trusting the filename.
        $imgCheck = $conn->prepare("SELECT image FROM warehouse_product_images WHERE product_id = :id AND image = :image");
        $imgCheck->execute([':id' => $productId, ':image' => $imageFilename]);
        if ($imgCheck->fetch()) {
            $image = $imageFilename;
        }
    }

    $merchExists = $conn->query("SHOW TABLES LIKE 'merch'")->fetch();
    if ($merchExists) {
        $legacyColumn = $conn->query("SHOW COLUMNS FROM merch LIKE 'title'")->fetch();
        if ($legacyColumn) {
            $conn->exec("DROP TABLE IF EXISTS merch_sizes");
            $conn->exec("DROP TABLE IF EXISTS merch");
        }
    }

    $conn->exec("CREATE TABLE IF NOT EXISTS merch (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        description TEXT DEFAULT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        image VARCHAR(255) NOT NULL DEFAULT 'default_cover.jpg',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES warehouse_products(id) ON DELETE CASCADE
    )");

    $exists = $conn->prepare("SELECT id FROM warehouse_products WHERE id = :id");
    $exists->execute([':id' => $productId]);
    if (!$exists->fetch()) {
        echo json_encode(["success" => false, "message" => "That warehouse product no longer exists."]);
        exit;
    }

    $alreadyListed = $conn->prepare("SELECT id FROM merch WHERE product_id = :id");
    $alreadyListed->execute([':id' => $productId]);
    if ($alreadyListed->fetch()) {
        echo json_encode(["success" => false, "message" => "This product is already listed in the shop."]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO merch (product_id, description, price, image)
                             VALUES (:product_id, :description, :price, :image)");
    $stmt->execute([
        ':product_id'  => $productId,
        ':description' => $description,
        ':price'       => $price,
        ':image'       => $image
    ]);

    echo json_encode(["success" => true, "message" => "Item added to the shop!"]);
} catch (PDOException $e) {
    error_log('backend/create_merch.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
