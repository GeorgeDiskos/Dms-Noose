<?php
// Bounds how long a login stays valid SERVER-SIDE, independent of
// whatever the browser's own cookie jar / "continue where you left off"
// session-restore feature does on its end. PHPSESSID is already a true
// session cookie (no Expires/Max-Age -- see session.cookie_lifetime 0 in
// .htaccess), but a browser configured to restore its previous session on
// startup keeps that cookie (and the server session it points at) alive
// across what looks, to the user, like "closing and reopening the
// browser." That's the browser's own behavior, not something a cookie
// flag can override -- so instead of trying to fight it client-side, this
// puts a hard ceiling on the SESSION ITSELF: it stops being valid after
// either limit below, no matter what the browser does with the cookie.
//
// Two independent limits, either one ends the session:
//   - Idle timeout: no authenticated request seen in this many seconds.
//   - Absolute lifetime: hard cap since the moment of login, even if the
//     user was continuously active the whole time.
define('SESSION_IDLE_TIMEOUT_SECONDS', 30 * 60);          // 30 minutes
define('SESSION_ABSOLUTE_LIFETIME_SECONDS', 8 * 60 * 60);  // 8 hours

// Call this right after session_start(), before reading any $_SESSION
// auth fields, on every page/endpoint that gates on login state
// (check_session.php, the admin .php pages' own role checks, ...).
//
// If the session has expired, wipes $_SESSION, clears the cookie, and
// destroys the session server-side -- same cleanup logout.php does --
// then returns true. Whatever called this should treat $_SESSION as
// logged-out from this point on (it already is). If the session is still
// within both limits, stamps last_activity forward and returns false.
//
// A no-op (returns false) when nothing is logged in -- there's nothing to
// expire for a guest.
function session_is_expired_and_destroy() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    $now = time();
    // Sessions created before this guard existed won't have these fields
    // yet -- treat that first request after the upgrade as "just active"
    // rather than expiring everyone immediately.
    $loginTime = $_SESSION['login_time'] ?? $now;
    $lastActivity = $_SESSION['last_activity'] ?? $now;

    $idleExpired = ($now - $lastActivity) > SESSION_IDLE_TIMEOUT_SECONDS;
    $absoluteExpired = ($now - $loginTime) > SESSION_ABSOLUTE_LIFETIME_SECONDS;

    if ($idleExpired || $absoluteExpired) {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
        return true;
    }

    $_SESSION['last_activity'] = $now;
    return false;
}

// Centralized guard for backend CRUD/API endpoints (create_booking.php,
// create_beat.php, delete_*.php, update_*.php, ...) -- the same idea as
// the page-level checks above, but for the endpoints that actually touch
// the database. Without this, an admin page could correctly refuse to
// RENDER for an expired session while the fetch()-based actions on that
// already-loaded page would still succeed server-side, since each of
// those endpoints only used to check the raw (never re-validated)
// $_SESSION state on its own.
//
// Call as the FIRST line after session_start() in any such endpoint:
//   require_valid_session();          // just needs to be logged in
//   require_valid_session('admin');   // needs the admin role specifically
//
// Runs session_is_expired_and_destroy() first, so a session that only
// just now crossed the idle/absolute limit is caught here too, not only
// on the next page load. On success, returns quietly and execution
// continues normally. On failure (not logged in, session just expired,
// or logged in as the wrong role), sends 401 + a JSON error body in the
// same {success/status, message} shape these endpoints already use
// elsewhere, and exits immediately -- nothing after this line runs.
function require_valid_session($requiredRole = null) {
    session_is_expired_and_destroy();

    $isValid = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && isset($_SESSION['user_id']);

    if ($isValid && $requiredRole !== null) {
        $isValid = strtolower($_SESSION['role'] ?? '') === strtolower($requiredRole);
    }

    if (!$isValid) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(["status" => "error", "message" => "Unauthorized / Session Expired"]);
        exit;
    }
}
