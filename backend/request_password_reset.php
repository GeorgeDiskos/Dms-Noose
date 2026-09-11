<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/session_guard.php';
require_once __DIR__ . '/send_email.php';

require_valid_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
    exit;
}
if (!csrf_verify()) {
    echo json_encode(["status" => "error", "message" => "Invalid or missing security token. Please refresh the page and try again."]);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("SELECT username, email FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(["status" => "error", "message" => "Account not found."]);
        exit;
    }

    // A fresh token every request -- clicking "Change Password" again
    // before using the first email just invalidates the previous link,
    // same one-active-token-at-a-time idea as the other token columns.
    $token = bin2hex(random_bytes(32));
    $updateStmt = $conn->prepare("UPDATE users SET reset_token = :token WHERE id = :id");
    $updateStmt->execute([':token' => $token, ':id' => $userId]);

    $resetLink = "http://localhost/Dms-Noose/reset_password.php?token=" . $token;

    $emailHtml = '
        <div style="background-color: #03001e; color: #ffffff; padding: 30px; font-family: sans-serif; border-radius: 8px; max-width: 500px;">
            <h1 style="color: #c088f1; border-bottom: 2px solid #16dbf8; padding-bottom: 10px; font-size: 24px;">PASSWORD RESET REQUEST</h1>
            <p style="font-size: 16px; color: #16dbf8;">Hey <strong>' . htmlspecialchars($user['username']) . '</strong>,</p>
            <p style="font-size: 14px; line-height: 1.6;">We received a request to change your CYBER-NET account password. Click below to set a new one.</p>
            <p style="font-size: 14px; line-height: 1.6;">If this wasn\'t you, just ignore this email and your password stays exactly as it is.</p>
            <br>
            <div style="text-align: center;">
                <a href="' . $resetLink . '"
                   style="background-color: transparent; color: #c088f1; border: 2px solid #c088f1; padding: 12px 24px; text-decoration: none; font-weight: bold; border-radius: 4px; display: inline-block; letter-spacing: 1px;">
                   CHANGE MY PASSWORD
                </a>
            </div>
        </div>
    ';

    $emailResult = sendEmail($user['email'], $user['username'], 'Reset Your Password | DMS NOOSE', $emailHtml);

    if ($emailResult['status'] !== 'success') {
        error_log('backend/request_password_reset.php: ' . $emailResult['message']);
        echo json_encode(["status" => "error", "message" => "Could not send the reset email. Please try again later."]);
        exit;
    }

    echo json_encode(["status" => "success", "message" => "Reset email sent. Check your inbox to set a new password."]);
} catch (PDOException $e) {
    error_log('backend/request_password_reset.php: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "A server error occurred. Please try again."]);
}
exit;
