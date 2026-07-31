<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/csrf.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Please sign in to book the studio."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit;
}
if (!csrf_verify()) {
    echo json_encode(["success" => false, "message" => "Invalid or missing security token. Please refresh the page and try again."]);
    exit;
}

$OPEN_HOUR  = 10;
$CLOSE_HOUR = 22;

$data           = json_decode(file_get_contents('php://input'), true);
$date           = trim($data['booking_date'] ?? '');
$time           = trim($data['booking_time'] ?? '');
$durationHours  = isset($data['duration_hours']) ? (int)$data['duration_hours'] : 0;
$notes          = trim($data['notes'] ?? '');
$contactName    = trim($data['contact_name'] ?? '');
$contactEmail   = trim($data['contact_email'] ?? '');
$contactPhone   = trim($data['contact_phone'] ?? '');

if ($contactName === '') {
    echo json_encode(["success" => false, "message" => "Please enter your full name."]);
    exit;
}
if (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "message" => "Please enter a valid email address."]);
    exit;
}
if ($contactPhone === '') {
    echo json_encode(["success" => false, "message" => "Please enter a phone number."]);
    exit;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(["success" => false, "message" => "Invalid date."]);
    exit;
}

$bookingDate = DateTime::createFromFormat('Y-m-d', $date);
$today = new DateTime('today');
if (!$bookingDate || $bookingDate < $today) {
    echo json_encode(["success" => false, "message" => "You can't book a date in the past."]);
    exit;
}

if (!preg_match('/^([01][0-9]|2[0-3]):00$/', $time)) {
    echo json_encode(["success" => false, "message" => "Invalid time slot."]);
    exit;
}
$startHour = (int)substr($time, 0, 2);

if ($durationHours < 1 || $durationHours > 4) {
    echo json_encode(["success" => false, "message" => "Duration must be between 1 and 4 hours."]);
    exit;
}

if ($startHour < $OPEN_HOUR || ($startHour + $durationHours) > $CLOSE_HOUR) {
    echo json_encode(["success" => false, "message" => "That falls outside studio hours (10:00–22:00)."]);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$newStart = $startHour;
$newEnd   = $startHour + $durationHours;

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

    // Overlap check: any non-cancelled booking on this date whose range intersects the requested one
    $stmt = $conn->prepare("
        SELECT booking_time, duration_minutes FROM studio_bookings
        WHERE booking_date = :date AND status != 'cancelled'
    ");
    $stmt->execute([':date' => $date]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $existing) {
        $existingStart = (int)substr($existing['booking_time'], 0, 2);
        $existingEnd   = $existingStart + ((int)$existing['duration_minutes'] / 60);
        if ($newStart < $existingEnd && $existingStart < $newEnd) {
            echo json_encode(["success" => false, "message" => "That time overlaps an existing booking. Please pick another slot."]);
            exit;
        }
    }

    $stmt = $conn->prepare("INSERT INTO studio_bookings (user_id, booking_date, booking_time, duration_minutes, status, notes, contact_name, contact_email, contact_phone)
                             VALUES (:user_id, :date, :time, :duration, 'pending', :notes, :contact_name, :contact_email, :contact_phone)");
    $stmt->execute([
        ':user_id'       => $userId,
        ':date'          => $date,
        ':time'          => $time . ':00',
        ':duration'      => $durationHours * 60,
        ':notes'         => $notes !== '' ? $notes : null,
        ':contact_name'  => $contactName,
        ':contact_email' => $contactEmail,
        ':contact_phone' => $contactPhone
    ]);

    echo json_encode(["success" => true, "message" => "Booking request sent! We'll confirm it shortly."]);
} catch (PDOException $e) {
    error_log('backend/create_booking.php: ' . $e->getMessage());
    echo json_encode(["success" => false, "message" => "A server error occurred. Please try again."]);
}
?>
