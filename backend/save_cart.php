<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/session_guard.php';

// Any logged-in user can save their own cart -- no admin role needed.
require_valid_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit;
}
if (!csrf_verify()) {
    echo json_encode(["success" => false, "message" => "Invalid or missing security token. Please refresh the page and try again."]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$cart = is_array($data['cart'] ?? null) ? $data['cart'] : [];

$userId = (int)$_SESSION['user_id'];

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

    // Full replace: whatever the client currently has IS the cart from now
    // on. Simplest correct semantics for "save this snapshot" -- the
    // merge logic (guest + previously-saved DB cart) already happened
    // client-side (see mergeCartOnLogin() in scripts/home.js) before this
    // ever gets called, so there's no merging left to do here.
    $conn->beginTransaction();
    $conn->prepare("DELETE FROM cart_items WHERE user_id = :user_id")->execute([':user_id' => $userId]);

    $insert = $conn->prepare("INSERT INTO cart_items (user_id, item_id, title, producer, price, cover, qty)
                               VALUES (:user_id, :item_id, :title, :producer, :price, :cover, :qty)");
    foreach ($cart as $item) {
        $itemId = trim((string)($item['id'] ?? ''));
        if ($itemId === '') continue; // skip anything malformed rather than failing the whole save

        $insert->execute([
            ':user_id'  => $userId,
            ':item_id'  => $itemId,
            ':title'    => (string)($item['title'] ?? ''),
            ':producer' => $item['producer'] ?? null,
            ':price'    => (float)($item['price'] ?? 0),
            ':cover'    => $item['cover'] ?? null,
            ':qty'      => max(1, (int)($item['qty'] ?? 1)),
        ]);
    }
    $conn->commit();

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('backend/save_cart.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred."]);
}
?>
