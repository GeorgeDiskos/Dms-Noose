<?php
// Example usage of sendEmail() (backend/send_email.php). Hit this
// endpoint directly (GET/POST) to send a one-off test email and see the
// JSON response shape any frontend fetch() call gets back.
header('Content-Type: application/json');
require_once __DIR__ . '/send_email.php';

$to      = $_POST['to'] ?? $_GET['to'] ?? 'test-user@example.com';
$subject = 'Activation Required | DMS NOOSE';
$html    = '
    <div style="background-color: #03001e; color: #ffffff; padding: 30px; font-family: sans-serif; border-radius: 8px; max-width: 500px;">
        <h1 style="color: #c088f1;">Welcome to the Terminal</h1>
        <p style="color: #16dbf8;">Your account has been created.</p>
        <p>Click the link below to activate your access:</p>
        <a href="http://localhost/Dms-Noose/verify.php?token=12345"
           style="background: #c088f1; color: #000; padding: 10px 20px; text-decoration: none; font-weight: bold; border-radius: 4px; display: inline-block;">
           ACTIVATE ACCOUNT
        </a>
    </div>
';

$result = sendEmail($to, 'New User', $subject, $html);

echo json_encode($result);
