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

    // A fresh token every request -- clicking "Delete Account" again before
    // confirming the first email just invalidates the previous link, same
    // one-active-token-at-a-time idea as the activation token in
    // newUser.php/verify.php.
    $token = bin2hex(random_bytes(32));
    $updateStmt = $conn->prepare("UPDATE users SET delete_token = :token WHERE id = :id");
    $updateStmt->execute([':token' => $token, ':id' => $userId]);

    $confirmLink = "http://localhost/Dms-Noose/delete_account.php?token=" . $token;

    $emailHtml = '
        <div style="background-color: #03001e; color: #ffffff; padding: 30px; font-family: sans-serif; border-radius: 8px; max-width: 500px;">
            <h1 style="color: #ff3333; border-bottom: 2px solid #ff3333; padding-bottom: 10px; font-size: 24px;">ACCOUNT DELETION REQUEST</h1>
            <p style="font-size: 16px; color: #16dbf8;">Hey <strong>' . htmlspecialchars($user['username']) . '</strong>,</p>
            <p style="font-size: 14px; line-height: 1.6;">We received a request to permanently delete your CYBER-NET account. This will erase your profile, cart, favorites and studio bookings. This cannot be undone.</p>
            <p style="font-size: 14px; line-height: 1.6;">If this was you, confirm below. If you didn\'t request this, just ignore this email and your account stays exactly as it is.</p>
            <br>
            <div style="text-align: center;">
                <a href="' . $confirmLink . '"
                   style="background-color: transparent; color: #ff3333; border: 2px solid #ff3333; padding: 12px 24px; text-decoration: none; font-weight: bold; border-radius: 4px; display: inline-block; letter-spacing: 1px;">
                   CONFIRM ACCOUNT DELETION
                </a>
            </div>
        </div>
    ';

    $emailResult = sendEmail($user['email'], $user['username'], 'Confirm Account Deletion | DMS NOOSE', $emailHtml);

    if ($emailResult['status'] !== 'success') {
        error_log('backend/request_delete_account.php: ' . $emailResult['message']);
        echo json_encode(["status" => "error", "message" => "Could not send the confirmation email. Please try again later."]);
        exit;
    }

    echo json_encode(["status" => "success", "message" => "Confirmation email sent. Check your inbox to finish deleting your account."]);
} catch (PDOException $e) {
    error_log('backend/request_delete_account.php: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "A server error occurred. Please try again."]);
}
exit;
