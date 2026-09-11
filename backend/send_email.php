<?php
// ----------------------------------------------------------------
// Central transactional-email helper. Every endpoint that needs to send
// an email (order confirmation, password reset, account activation, ...)
// requires this file and calls sendEmail() -- no endpoint should touch
// PHPMailer or SMTP credentials directly any more.
//
// PHPMailer is vendored manually under backend/PHPMailer/ (Exception.php,
// PHPMailer.php, SMTP.php) rather than pulled in via Composer -- that's
// how it already shipped in this repo, so this file follows the same
// convention instead of introducing a second install method. If you'd
// rather manage it with Composer: run `composer require phpmailer/phpmailer`
// from the project root, delete backend/PHPMailer/, and replace the three
// requires below with a single `require __DIR__ . '/../vendor/autoload.php';`
// -- nothing else in this file changes.
//
// SMTP provider is whatever's configured in $smtpConfig, in
// backend/config/config.php (gitignored; config.example.php has the
// template) -- currently Mailtrap sandbox for local dev/testing. Drop in
// a different host/port/username/password there (Brevo, SendGrid, your
// production relay, ...) to switch providers; nothing in this file needs
// to change.
// ----------------------------------------------------------------
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Pulls in $conn (DB) and $smtpConfig (SMTP credentials) -- $smtpConfig
// lives in backend/config/config.php, which is gitignored, so real
// credentials never end up in version control. See config.example.php
// for the template. require_once is safe to call again even if the
// caller already required config.php themselves.
require_once __DIR__ . '/config/config.php';

/**
 * Sends one HTML transactional email over SMTP via PHPMailer.
 *
 * Always returns an array shaped like ['status' => 'success'|'error', 'message' => string]
 * -- it never throws -- so a caller that's a JSON API endpoint can just
 * json_encode() the result straight into its HTTP response.
 *
 * @param string $toEmail  Recipient email address.
 * @param string $toName   Recipient display name.
 * @param string $subject  Email subject line.
 * @param string $bodyHTML HTML email body (isHTML(true) is set for you).
 */
function sendEmail(string $toEmail, string $toName, string $subject, string $bodyHTML): array
{
    global $smtpConfig;

    if (empty($smtpConfig) || empty($smtpConfig['host']) || empty($smtpConfig['username'])) {
        error_log('sendEmail: $smtpConfig is missing or incomplete -- check backend/config/config.php');
        return ['status' => 'error', 'message' => 'Email service is not configured.'];
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $smtpConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpConfig['username'];
        $mail->Password   = $smtpConfig['password'];
        $mail->SMTPSecure = (($smtpConfig['encryption'] ?? 'tls') === 'ssl')
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtpConfig['port'];
        $mail->CharSet    = PHPMailer::CHARSET_UTF8; // correct UTF-8 charset, so Greek/accented content renders right

        $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name'] ?? '');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyHTML;
        $mail->AltBody  = trim(strip_tags($bodyHTML)); // plain-text fallback for clients that don't render HTML

        $mail->send();
        return ['status' => 'success', 'message' => 'Email sent'];
    } catch (Exception $e) {
        // $mail->ErrorInfo is PHPMailer's own detail message (SMTP-level
        // failure, bad recipient, auth failure, etc) -- logged for the
        // server, and also handed back so the caller can decide how much
        // of it is safe to surface to the frontend.
        error_log('sendEmail: ' . $mail->ErrorInfo);
        return ['status' => 'error', 'message' => $mail->ErrorInfo];
    }
}
