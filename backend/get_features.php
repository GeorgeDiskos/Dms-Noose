<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

try {
    $tableExisted = (bool) $conn->query("SHOW TABLES LIKE 'feature_cards'")->fetch();

    if ($tableExisted) {
        // The table used to be keyed by a fixed "position" (1-4) with an
        // emoji "icon" instead of a real photo. Migrate any existing rows
        // into the current free-form, photo-based schema.
        $legacyColumn = $conn->query("SHOW COLUMNS FROM feature_cards LIKE 'position'")->fetch();
        if ($legacyColumn) {
            $legacyRows = $conn->query("SELECT position, title, description FROM feature_cards ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
            $conn->exec("DROP TABLE feature_cards");
            $conn->exec("CREATE TABLE feature_cards (
                id INT AUTO_INCREMENT PRIMARY KEY,
                image VARCHAR(255) DEFAULT NULL,
                title VARCHAR(100) DEFAULT NULL,
                description VARCHAR(300) DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            $insert = $conn->prepare("INSERT INTO feature_cards (title, description, sort_order) VALUES (:title, :description, :sort_order)");
            foreach ($legacyRows as $row) {
                $insert->execute([
                    ':title' => $row['title'], ':description' => $row['description'], ':sort_order' => (int)$row['position'],
                ]);
            }
        }

        $imageColumn = $conn->query("SHOW COLUMNS FROM feature_cards LIKE 'image'")->fetch();
        if (!$imageColumn) {
            $conn->exec("ALTER TABLE feature_cards ADD COLUMN image VARCHAR(255) DEFAULT NULL");
        }

        $linkColumn = $conn->query("SHOW COLUMNS FROM feature_cards LIKE 'link_url'")->fetch();
        if (!$linkColumn) {
            $conn->exec("ALTER TABLE feature_cards ADD COLUMN link_url VARCHAR(255) DEFAULT NULL");
        }
    } else {
        $conn->exec("CREATE TABLE feature_cards (
            id INT AUTO_INCREMENT PRIMARY KEY,
            image VARCHAR(255) DEFAULT NULL,
            title VARCHAR(100) DEFAULT NULL,
            description VARCHAR(300) DEFAULT NULL,
            link_url VARCHAR(255) DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    $stmt = $conn->query("SELECT id, image, title, description, link_url FROM feature_cards ORDER BY sort_order ASC, id ASC");
    $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "cards" => $cards]);
} catch (PDOException $e) {
    error_log('backend/get_features.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
