<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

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

    // The merch table used to store title/category/sizes directly (pre-warehouse
    // design). Rebuild it against the new warehouse-linked schema if that's what's there.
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

    $stmt = $conn->query("
        SELECT m.id, m.price, m.image, wp.id AS product_id, wp.name AS title, wp.category, wp.description
        FROM merch m
        JOIN warehouse_products wp ON wp.id = m.product_id
        ORDER BY m.created_at DESC
    ");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as &$item) {
        $sizeStmt = $conn->prepare("SELECT size, stock FROM warehouse_stock WHERE product_id = :id ORDER BY id");
        $sizeStmt->execute([':id' => $item['product_id']]);
        $item['sizes'] = $sizeStmt->fetchAll(PDO::FETCH_ASSOC);

        $imgStmt = $conn->prepare("SELECT id, image FROM warehouse_product_images WHERE product_id = :id ORDER BY id");
        $imgStmt->execute([':id' => $item['product_id']]);
        $item['images'] = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(["success" => true, "items" => $items]);
} catch (PDOException $e) {
    error_log('backend/get_merch.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
