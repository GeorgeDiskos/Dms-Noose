<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/session_guard.php';

// Any logged-in user can read their own saved cart -- no admin role needed.
require_valid_session();

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS cart_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        item_id VARCHAR(64) NOT NULL,
        title VARCHAR(255) NOT NULL,
        producer VARCHAR(255) DEFAULT NULL,
        price DECIMAL(10,2) NOT NULL,
        cover VARCHAR(255) DEFAULT NULL,
        qty INT NOT NULL DEFAULT 1,
        UNIQUE KEY unique_user_item (user_id, item_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $stmt = $conn->prepare("SELECT item_id, title, producer, price, cover, qty FROM cart_items WHERE user_id = :user_id ORDER BY id ASC");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);

    // item_id is stored as a string (VARCHAR) so it can hold either a
    // beat's plain numeric id or a merch composite id like "merch-12-M"
    // (see currentCartId() in merch-item.php) -- reported back as-is
    // under `id`, matching the shape scripts/home.js already builds cart
    // entries in (see addToCart()).
    $cart = array_map(function ($row) {
        return [
            'id'       => $row['item_id'],
            'title'    => $row['title'],
            'producer' => $row['producer'],
            'price'    => (float)$row['price'],
            'cover'    => $row['cover'],
            'qty'      => (int)$row['qty'],
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    echo json_encode(["success" => true, "cart" => $cart]);
} catch (PDOException $e) {
    error_log('backend/get_cart.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred.", "cart" => []]);
}
?>
