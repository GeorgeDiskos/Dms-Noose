<?php
// 1. Εισαγωγή των αρχείων του PHPMailer (χρησιμοποιούμε __DIR__ για ασφάλεια στα paths)
require __DIR__ . '/PHPMailer/Exception.php';
require __DIR__ . '/PHPMailer/PHPMailer.php';
require __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // 2. Ρυθμίσεις Διακομιστή (Server Settings) βάσει του Mailtrap
    $mail->isSMTP();                                            // Στέλνουμε μέσω SMTP
    $mail->Host       = 'sandbox.smtp.mailtrap.io';             // Ο Host του Mailtrap
    $mail->SMTPAuth   = true;                                   // Ενεργοποίηση SMTP authentication
    $mail->Username   = 'b7254f8cfe4e98';                       // Το Username σου από το Mailtrap
    $mail->Password   = 'dec4661a367092';                      // Βάλε εδώ το password που κρύβεται πίσω από τα αστεράκια
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         // TLS κρυπτογράφηση
    $mail->Port       = 2525;                                   // Μία από τις διαθέσιμες θύρες (2525, 587 κλπ)
    $mail->CharSet    = 'UTF-8';                                // Για να υποστηρίζει σωστά ελληνικά

    // 3. Αποστολέας και Παραλήπτης
    $mail->setFrom('noose-system@cyberpunk.com', 'DMS NOOSE System'); 
    $mail->addAddress('test-user@example.com', 'New User');     // Το email του χρήστη

    // 4. Περιεχόμενο του Email
    $mail->isHTML(true);                                        // Επιτρέπουμε HTML κώδικα (για links, στυλ κλπ)
    $mail->Subject = 'Activation Required | DMS NOOSE';
    
    // Εδώ χτίζουμε το cyberpunk μήνυμα
    $mail->Body    = '
        <h1 style="color: #c088f1;">Welcome to the Terminal</h1>
        <p style="color: #16dbf8;">Your account has been created.</p>
        <p>Click the link below to activate your access:</p>
        <a href="http://localhost/Dms-Noose/verify.php?token=12345" 
           style="background: #c088f1; color: #000; padding: 10px 20px; text-decoration: none; font-weight: bold; border-radius: 4px;">
           ACTIVATE ACCOUNT
        </a>
    ';

    // 5. Αποστολή!
    $mail->send();
    echo "The network transmission was successful. Email sent!";
    
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}