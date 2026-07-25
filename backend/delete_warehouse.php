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

$input     = json_decode(file_get_contents('php://input'), true);
$productId = (int)($input['product_id'] ?? 0);

if (!$productId) {
    echo json_encode(["success" => false, "message" => "Invalid product ID."]);
    exit;
}

try {
    $imgStmt = $conn->prepare("SELECT image FROM warehouse_product_images WHERE product_id = :id");
    $imgStmt->execute([':id' => $productId]);
    $images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

    $merchExists = $conn->query("SHOW TABLES LIKE 'merch'")->fetch();
    $merchImage = null;
    if ($merchExists) {
        $merchStmt = $conn->prepare("SELECT image FROM merch WHERE product_id = :id");
        $merchStmt->execute([':id' => $productId]);
        $merchImage = $merchStmt->fetchColumn();
    }

    // Cascades to warehouse_stock, warehouse_product_images AND any shop listing (merch) built on this product
    $stmt = $conn->prepare("DELETE FROM warehouse_products WHERE id = :id");
    $stmt->execute([':id' => $productId]);

    $coverDir = dirname(__DIR__) . '/uploads/covers/';
    $filesToDelete = $images;
    if ($merchImage && $merchImage !== 'default_cover.jpg') {
        $filesToDelete[] = $merchImage;
    }
    foreach (array_unique($filesToDelete) as $image) {
        if (empty($image) || $image === 'default_cover.jpg') continue;
        $path = $coverDir . $image;
        if (is_file($path)) unlink($path);
    }

    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
