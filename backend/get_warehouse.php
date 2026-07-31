<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Unauthorized."]);
    exit;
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

    $stmt = $conn->query("SELECT id, name, category, price, description FROM warehouse_products ORDER BY name");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as &$product) {
        $sizeStmt = $conn->prepare("SELECT size, stock FROM warehouse_stock WHERE product_id = :id ORDER BY id");
        $sizeStmt->execute([':id' => $product['id']]);
        $product['sizes'] = $sizeStmt->fetchAll(PDO::FETCH_ASSOC);

        $imgStmt = $conn->prepare("SELECT id, image FROM warehouse_product_images WHERE product_id = :id ORDER BY id");
        $imgStmt->execute([':id' => $product['id']]);
        $product['images'] = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(["success" => true, "products" => $products]);
} catch (PDOException $e) {
    error_log('backend/get_warehouse.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
