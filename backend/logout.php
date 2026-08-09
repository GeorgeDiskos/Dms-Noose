<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/csrf.php';

// POST + CSRF only, same convention as every other state-changing
// endpoint in backend/ (see create_booking.php etc.) -- the client
// (scripts/home.js's handleLogout()) is the only caller now, so a plain
// GET link to this file no longer does anything.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit;
}
if (!csrf_verify()) {
    echo json_encode(["success" => false, "message" => "Invalid or missing security token. Please refresh the page and try again."]);
    exit;
}

// Καθαρισμός όλων των μεταβλητών session
$_SESSION = array();

// Διαγραφή του (HttpOnly, βλ. .htaccess) session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Καταστροφή του session σε επίπεδο server
session_destroy();

echo json_encode(["success" => true, "message" => "Logged out."]);
exit;
?>
