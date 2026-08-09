<?php
session_start();
header('Content-Type: application/json');

// Σύνδεση με τη βάση δεδομένων
require_once __DIR__ . '/config/config.php';

// ΔΙΑΒΑΣΜΑ JSON: Παίρνουμε το raw input από το JavaScript fetch
$jsonInput = file_get_contents('php://input');
$data = json_decode($jsonInput, true);

// Αντιστοίχιση των μεταβλητών
$username = $data['username'] ?? '';
$password = $data['password'] ?? '';

// 1. Έλεγχος για άδεια πεδία
if (empty($username) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "All fields are required."]);
    exit;
}

// Brute-force protection: lock an IP out after too many failed attempts
// in a short window, regardless of which username it's trying.
$MAX_ATTEMPTS = 8;
$WINDOW_MINUTES = 10;
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (ip_address, attempted_at)
    )");

    // Opportunistic cleanup so the table doesn't grow forever.
    $conn->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");

    $countStmt = $conn->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = :ip AND attempted_at > (NOW() - INTERVAL $WINDOW_MINUTES MINUTE)");
    $countStmt->execute([':ip' => $ip]);
    if ((int)$countStmt->fetchColumn() >= $MAX_ATTEMPTS) {
        echo json_encode(["status" => "error", "message" => "Too many failed login attempts. Please try again in a few minutes."]);
        exit;
    }

    // 2. Αναζήτηση του χρήστη στη βάση δεδομένων
    $stmt = $conn->prepare("SELECT id, username, password, role, is_active FROM users WHERE username = :username");
    $stmt->bindParam(":username", $username);
    $stmt->execute();

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // 3+4. ΑΣΦΑΛΗΣ ΕΛΕΓΧΟΣ: άγνωστος χρήστης ή λάθος κωδικός — ίδιο μήνυμα και
    // στις δύο περιπτώσεις ώστε να μην αποκαλύπτεται ποιο username υπάρχει.
    if (!$user || !password_verify($password, $user['password'] ?? '')) {
        $conn->prepare("INSERT INTO login_attempts (ip_address) VALUES (:ip)")->execute([':ip' => $ip]);
        echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
        exit;
    }

    // 5. Έλεγχος αν ο χρήστης έχει ενεργοποιήσει το account του μέσω email
    if ((int)$user['is_active'] === 0) {
        echo json_encode(["status" => "error", "message" => "Your account is not activated yet. Please check your email."]);
        exit;
    }

    // 6. ΕΠΙΤΥΧΙΑ: Δημιουργία Session — νέο session id ώστε ένα ID που
    // υπήρχε πριν τη σύνδεση (π.χ. από session fixation) να μην ισχύει πια.
    session_regenerate_id(true);
    $_SESSION['logged_in'] = true;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = strtolower($user['role'] ?? 'user');
    // Anchors for session_guard.php's idle/absolute timeout checks --
    // see backend/session_guard.php.
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();

    $conn->prepare("DELETE FROM login_attempts WHERE ip_address = :ip")->execute([':ip' => $ip]);

    echo json_encode([
        "status" => "success",
        "message" => "Access granted! Redirecting to network..."
    ]);

} catch (PDOException $e) {
    error_log('backend/logIn.php: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "A server error occurred. Please try again."]);
}
exit;
?>