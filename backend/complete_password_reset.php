<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';

// No session/CSRF gate here on purpose -- whoever opens the emailed link
// might not be logged in on this browser at all (that's the whole point
// of a token-based reset). Possession of the token IS the credential,
// same trust model as verify.php/delete_account.php.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$token = $data['token'] ?? '';
$password = $data['password'] ?? '';
$confirmPassword = $data['confirmPassword'] ?? '';

if (empty($token)) {
    echo json_encode(["status" => "error", "message" => "Missing reset token."]);
    exit;
}

// Same rules as Register.html's client-side check (scripts/register.js) --
// kept in sync here so a request that skips/tampers with the page's own
// JS still can't set a weak password.
if (strlen($password) < 8) {
    echo json_encode(["status" => "error", "message" => "Password must have more than 8 characters."]);
    exit;
}
if (!preg_match('/[A-ZΑ-Ω]/u', $password)) {
    echo json_encode(["status" => "error", "message" => "Password must contain at least 1 capital character."]);
    exit;
}
if (!preg_match('/[0-9]/', $password)) {
    echo json_encode(["status" => "error", "message" => "Password must contain at least 1 number."]);
    exit;
}
if (preg_match_all('/[-!#$%&()\[\]]/', $password) < 2) {
    echo json_encode(["status" => "error", "message" => "Password must contain at least 2 of the following symbols: -!#$%&()[]"]);
    exit;
}
if ($password !== $confirmPassword) {
    echo json_encode(["status" => "error", "message" => "Passwords do not match."]);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = :token");
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(["status" => "error", "message" => "Invalid or expired reset link."]);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $updateStmt = $conn->prepare("UPDATE users SET password = :password, reset_token = NULL WHERE id = :id");
    $updateStmt->execute([':password' => $hashed, ':id' => $user['id']]);

    echo json_encode(["status" => "success", "message" => "Password changed successfully."]);
} catch (PDOException $e) {
    error_log('backend/complete_password_reset.php: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "A server error occurred. Please try again."]);
}
exit;
