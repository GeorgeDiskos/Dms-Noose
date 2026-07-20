<?php
session_start();

// Clear session variables
$_SESSION = [];

// Destroy the session cookie
if (session_id() != "") {
    setcookie(session_name(), '', time() - 2592000, '/');
}
session_destroy();

// Redirect to the logout confirmation page
header("Location: ../logout.html");
exit;
?>
