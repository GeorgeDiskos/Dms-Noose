<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(["success" => false, "message" => "Unauthorized."]);
    exit;
}

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS studio_bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        booking_date DATE NOT NULL,
        booking_time TIME NOT NULL,
        duration_minutes INT NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        notes TEXT DEFAULT NULL,
        contact_name VARCHAR(150) DEFAULT NULL,
        contact_email VARCHAR(150) DEFAULT NULL,
        contact_phone VARCHAR(30) DEFAULT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    foreach (['notes' => 'TEXT', 'contact_name' => 'VARCHAR(150)', 'contact_email' => 'VARCHAR(150)', 'contact_phone' => 'VARCHAR(30)'] as $col => $type) {
        $exists = $conn->query("SHOW COLUMNS FROM studio_bookings LIKE '$col'")->fetch();
        if (!$exists) {
            $conn->exec("ALTER TABLE studio_bookings ADD COLUMN $col $type DEFAULT NULL");
        }
    }

    $stmt = $conn->query("
        SELECT sb.id, sb.booking_date, sb.booking_time, sb.duration_minutes, sb.status, sb.notes,
               sb.contact_name, sb.contact_email, sb.contact_phone, u.username
        FROM studio_bookings sb
        JOIN users u ON u.id = sb.user_id
        ORDER BY sb.booking_date ASC, sb.booking_time ASC
    ");
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "bookings" => $bookings]);
} catch (PDOException $e) {
    error_log('backend/get_all_bookings.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
