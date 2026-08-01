<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS hero_panels (
        side VARCHAR(10) PRIMARY KEY,
        image VARCHAR(255) DEFAULT NULL,
        caption VARCHAR(150) DEFAULT NULL,
        link_url VARCHAR(255) DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $descColumn = $conn->query("SHOW COLUMNS FROM hero_panels LIKE 'description'")->fetch();
    if (!$descColumn) {
        $conn->exec("ALTER TABLE hero_panels ADD COLUMN description VARCHAR(300) DEFAULT NULL");
    }

    foreach (['left', 'right'] as $side) {
        $exists = $conn->prepare("SELECT 1 FROM hero_panels WHERE side = :side");
        $exists->execute([':side' => $side]);
        if (!$exists->fetch()) {
            $conn->prepare("INSERT INTO hero_panels (side) VALUES (:side)")->execute([':side' => $side]);
        }
    }

    $stmt = $conn->query("SELECT side, image, caption, link_url, description FROM hero_panels");
    $panels = ['left' => null, 'right' => null];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $panels[$row['side']] = $row;
    }

    echo json_encode(["success" => true, "panels" => $panels]);
} catch (PDOException $e) {
    error_log('backend/get_hero.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
