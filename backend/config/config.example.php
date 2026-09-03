<?php
// Template for backend/config/config.php -- copy this file to config.php
// (same folder) and fill in your real local/production values. The real
// config.php is gitignored on purpose (see ../../.gitignore) so actual
// credentials never end up in version control.

    $host = "localhost:3308";
    $database = "dms_db";
    $username = "root";
    $password = "";


    try{
        $conn = new PDO("mysql:host=$host;dbname=$database",$username,$password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    }catch(PDOException $e){
        error_log("config.php DB connection failed: " . $e->getMessage());
        die("Service temporarily unavailable. Please try again later.");
    }

    // SMTP credentials for transactional email (see backend/send_email.php).
    // Currently wired for Brevo (smtp-relay.brevo.com) -- 'password' is a
    // Brevo SMTP key (Brevo dashboard -> SMTP & API -> SMTP tab), not your
    // account password. Fill these in with your real values -- never commit
    // real values here, that's exactly why config.php itself is gitignored.
    $smtpConfig = [
        'host'       => 'smtp-relay.brevo.com',
        'port'       => 587,
        'username'   => 'your-brevo-smtp-username',
        'password'   => 'your-brevo-smtp-key',
        'encryption' => 'tls',                 // 'tls' (STARTTLS, usually port 587) or 'ssl' (implicit TLS, usually port 465)
        'from_email' => 'noose-system@cyberpunk.com',
        'from_name'  => 'DMS NOOSE System',
    ];

?>
