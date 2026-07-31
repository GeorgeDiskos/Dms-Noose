<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS studio_bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        booking_date DATE NOT NULL,
        booking_time TIME NOT NULL,
        duration_minutes INT NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        notes TEXT DEFAULT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $notesColumn = $conn->query("SHOW COLUMNS FROM studio_bookings LIKE 'notes'")->fetch();
    if (!$notesColumn) {
        $conn->exec("ALTER TABLE studio_bookings ADD COLUMN notes TEXT DEFAULT NULL");
    }

    // Only the slot itself is public — never who booked it.
    $stmt = $conn->query("
        SELECT booking_date, booking_time, duration_minutes
        FROM studio_bookings
        WHERE status != 'cancelled' AND booking_date >= CURDATE()
        ORDER BY booking_date, booking_time
    ");
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["success" => true, "bookings" => $bookings]);
} catch (PDOException $e) {
    error_log('backend/get_bookings.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
