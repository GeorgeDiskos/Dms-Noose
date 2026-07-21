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

try {
    // 2. Αναζήτηση του χρήστη στη βάση δεδομένων
    $stmt = $conn->prepare("SELECT id, username, password, role, is_active FROM users WHERE username = :username");
    $stmt->bindParam(":username", $username);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // 3. ΑΣΦΑΛΗΣ ΕΛΕΓΧΟΣ: Αν δεν υπάρχει ο χρήστης
    if (!$user) {
        echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
        exit;
    }

    // 4. ΑΣΦΑΛΗΣ ΕΛΕΓΧΟΣ: Αν ο κωδικός είναι λάθος
    if (!password_verify($password, $user['password'])) {
        echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
        exit;
    }

    // 5. Έλεγχος αν ο χρήστης έχει ενεργοποιήσει το account του μέσω email
    if ((int)$user['is_active'] === 0) {
        echo json_encode(["status" => "error", "message" => "Your account is not activated yet. Please check your email."]);
        exit;
    }

    // 6. ΕΠΙΤΥΧΙΑ: Δημιουργία Session
    $_SESSION['logged_in'] = true;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = strtolower($user['role'] ?? 'user');

    echo json_encode([
        "status" => "success",
        "message" => "Access granted! Redirecting to network..."
    ]);

} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database Error: " . $e->getMessage()]);
}
exit;
?>