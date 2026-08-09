<?php
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/session_guard.php';

// Runs before anything below reads $_SESSION -- if the session has been
// idle too long, or has simply existed too long since login, this wipes
// it and destroys it server-side right now. The isset() check just below
// then sees a clean, logged-out $_SESSION exactly like it would for
// anyone who was never logged in at all. This is what actually stops the
// "closed and reopened the browser, still logged in" symptom -- the
// browser's session-restore behavior can keep sending the cookie for as
// long as it wants, but the SESSION it points at stops being valid on its
// own schedule regardless.
session_is_expired_and_destroy();

// Every page fetches this endpoint on load (see scripts/home.js) to learn
// the logged-in state -- so it's also the one place guaranteed to run on
// EVERY page (plain .html included) where a per-session CSRF token can be
// minted and handed to the client. home.js drops it into a <meta
// name="csrf-token"> tag so the same auto-attach fetch() wrapper that
// already serves the admin pages (which render their own server-side
// meta tag) also covers logout and any other POST from a plain page.
$csrfToken = csrf_token();

// Ελέγχουμε αν υπάρχει session
if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    $role = strtolower($_SESSION['role'] ?? 'user');
    $email = '';

    require_once __DIR__ . '/config/config.php';
    try {
        $stmt = $conn->prepare("SELECT email FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $email = $stmt->fetchColumn() ?: '';
    } catch (PDOException $e) {
        $email = '';
    }

    echo json_encode([
        "logged_in" => true,
        "username" => $_SESSION['username'],
        "user_id" => $_SESSION['user_id'],
        "role" => $role,
        "email" => $email,
        "csrf_token" => $csrfToken
    ]);
} else {
    echo json_encode([
        "logged_in" => false,
        "csrf_token" => $csrfToken
    ]);
}
exit;
?>
