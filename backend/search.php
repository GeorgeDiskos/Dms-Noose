<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

$q = trim($_GET['q'] ?? '');

if (mb_strlen($q) < 2) {
    echo json_encode(["success" => true, "results" => []]);
    exit;
}

$like = '%' . $q . '%';
$results = [];

try {
    // ── PLAYLISTS ────────────────────────────────────────────────
    $albumsExist = $conn->query("SHOW TABLES LIKE 'albums'")->fetch();
    if ($albumsExist) {
        $stmt = $conn->prepare("
            SELECT id, title, release_year, cover_image
            FROM albums
            WHERE title LIKE :q
            ORDER BY title
            LIMIT 5
        ");
        $stmt->execute([':q' => $like]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $results[] = [
                'type'     => 'playlist',
                'id'       => (int)$row['id'],
                'title'    => $row['title'],
                'subtitle' => 'Playlist • ' . $row['release_year'],
                'image'    => $row['cover_image'],
                'url'      => 'music_library.php'
            ];
        }
    }

    // ── BEATS ────────────────────────────────────────────────────
    $beatsExist = $conn->query("SHOW TABLES LIKE 'beats'")->fetch();
    if ($beatsExist) {
        $stmt = $conn->prepare("
            SELECT id, title, producer, genre, cover_image
            FROM beats
            WHERE title LIKE :q OR producer LIKE :q OR genre LIKE :q
            ORDER BY title
            LIMIT 5
        ");
        $stmt->execute([':q' => $like]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $subtitle = 'Beat';
            if (!empty($row['producer'])) $subtitle .= ' • ' . $row['producer'];
            $results[] = [
                'type'     => 'beat',
                'id'       => (int)$row['id'],
                'title'    => $row['title'],
                'subtitle' => $subtitle,
                'image'    => $row['cover_image'],
                'url'      => 'shop.php'
            ];
        }
    }

    // ── MERCH ────────────────────────────────────────────────────
    $merchExists = $conn->query("SHOW TABLES LIKE 'merch'")->fetch();
    $warehouseExists = $conn->query("SHOW TABLES LIKE 'warehouse_products'")->fetch();
    if ($merchExists && $warehouseExists) {
        $stmt = $conn->prepare("
            SELECT m.id, wp.name AS title, wp.category, m.image
            FROM merch m
            JOIN warehouse_products wp ON wp.id = m.product_id
            WHERE wp.name LIKE :q OR wp.category LIKE :q
            ORDER BY wp.name
            LIMIT 5
        ");
        $stmt->execute([':q' => $like]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $subtitle = 'Merch';
            if (!empty($row['category'])) $subtitle .= ' • ' . $row['category'];
            $results[] = [
                'type'     => 'merch',
                'id'       => (int)$row['id'],
                'title'    => $row['title'],
                'subtitle' => $subtitle,
                'image'    => $row['image'],
                'url'      => 'merch-item.php?id=' . (int)$row['id']
            ];
        }
    }

    echo json_encode(["success" => true, "results" => $results]);
} catch (PDOException $e) {
    error_log('backend/search.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
