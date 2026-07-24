<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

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

    $stmt = $conn->query("SELECT id, title, category, description, price, image FROM merch ORDER BY created_at DESC");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as &$item) {
        $sizeStmt = $conn->prepare("SELECT size, stock FROM merch_sizes WHERE merch_id = :id ORDER BY id");
        $sizeStmt->execute([':id' => $item['id']]);
        $item['sizes'] = $sizeStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(["success" => true, "items" => $items]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
