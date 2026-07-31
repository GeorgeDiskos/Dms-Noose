<?php
// Shared CSRF helpers. Session must already be started (session_start())
// before either function is called.

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify() {
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return !empty($_SESSION['csrf_token']) && is_string($sent) && $sent !== ''
        && hash_equals($_SESSION['csrf_token'], $sent);
}
