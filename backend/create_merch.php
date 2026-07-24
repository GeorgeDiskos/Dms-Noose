<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Unauthorized access."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit;
}

$title       = trim($_POST['title'] ?? '');
$category    = trim($_POST['category'] ?? '');
$description = trim($_POST['description'] ?? '');
$price       = isset($_POST['price']) ? (float)$_POST['price'] : 0;
$sizes       = json_decode($_POST['sizes'] ?? '[]', true) ?: [];

if ($title === '') {
    echo json_encode(["success" => false, "message" => "Title is required."]);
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
    $conn->exec("CREATE TABLE IF NOT EXISTS merch (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        category VARCHAR(100) DEFAULT NULL,
        description TEXT DEFAULT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        image VARCHAR(255) NOT NULL DEFAULT 'default_cover.jpg',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $columnExists = $conn->query("SHOW COLUMNS FROM merch LIKE 'sizes'")->fetch();
    if ($columnExists) {
        $conn->exec("ALTER TABLE merch DROP COLUMN sizes");
    }

    $conn->exec("CREATE TABLE IF NOT EXISTS merch_sizes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        merch_id INT NOT NULL,
        size VARCHAR(20) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        FOREIGN KEY (merch_id) REFERENCES merch(id) ON DELETE CASCADE
    )");

    $stmt = $conn->prepare("INSERT INTO merch (title, category, description, price, image)
                             VALUES (:title, :category, :description, :price, :image)");
    $stmt->execute([
        ':title'       => $title,
        ':category'    => $category,
        ':description' => $description,
        ':price'       => $price,
        ':image'       => $image
    ]);

    $merchId = (int)$conn->lastInsertId();

    if (!empty($sizes)) {
        $sizeStmt = $conn->prepare("INSERT INTO merch_sizes (merch_id, size, stock) VALUES (:merch_id, :size, :stock)");
        foreach ($sizes as $row) {
            $size = trim($row['size'] ?? '');
            if ($size === '') continue;
            $sizeStmt->execute([
                ':merch_id' => $merchId,
                ':size'     => $size,
                ':stock'    => max(0, (int)($row['stock'] ?? 0))
            ]);
        }
    }

    echo json_encode(["success" => true, "message" => "Merch item added to the shop!"]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
?>
