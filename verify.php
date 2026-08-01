<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Σύνδεση με τη βάση δεδομένων - ξεκινάμε από τον κεντρικό φάκελο και μπαίνουμε στο backend/config
require_once __DIR__ . '/backend/config/config.php';

$message = "";
$status = "";

// Ελέγχουμε αν υπάρχει το token στο URL (π.χ. verify.php?token=xyz...)
if (isset($_GET['token'])) {
    $token = $_GET['token'];

    try {
        // 1. Ψάχνουμε αν υπάρχει χρήστης με αυτό το token
        $stmt = $conn->prepare("SELECT id, is_active FROM users WHERE token = :token");
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if ((int)$user['is_active'] === 1) {
                $status = "warning";
                $message = "Your account is already activated! You can log in.";
            } else {
                // 2. Ενεργοποίηση του λογαριασμού και σβήσιμο του token για ασφάλεια
                $updateStmt = $conn->prepare("UPDATE users SET is_active = 1, token = NULL WHERE id = :id");
                $updateStmt->bindParam(':id', $user['id']);
                $updateStmt->execute();

                $status = "success";
                $message = "Account activated successfully! System access granted.";
            }
        } else {
            $status = "error";
            $message = "Invalid or expired activation token.";
        }
    } catch (PDOException $e) {
        $status = "error";
        $message = "Database Error: " . $e->getMessage();
    }
} else {
    $status = "error";
    $message = "No activation token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Verification</title>
    <link rel="stylesheet" href="./styles/homeStyle.css?v=17">
    <style>
        body {
            display: flex;
            flex-direction: column;
        }

        .content-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        /* Μικρό fix επειδή εδώ δεν έχουμε φόρμα, απλά ένα info box */
        .info-box {
            background: rgba(13, 2, 33, 0.75);
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            max-width: 450px;
            width: 100%;
        }
        .success-text { color: #16dbf8; text-shadow: 0 0 10px #16dbf8; }
        .error-text { color: #ff3333; text-shadow: 0 0 10px #ff3333; }
        .warning-text { color: #c088f1; text-shadow: 0 0 10px #c088f1; }
    </style>
</head>
<body>

    <div class="content-wrap">
        <div class="info-box" style="border: 2px solid <?php echo $status === 'error' ? '#ff3333' : '#16dbf8'; ?>; box-shadow: 0 0 25px <?php echo $status === 'error' ? '#ff3333' : '#16dbf8'; ?>;">
            <h2 class="title">Verification Terminal</h2>

            <p class="<?php echo $status; ?>-text" style="font-size: 18px; margin-bottom: 25px; font-weight: bold;">
                <?php echo $message; ?>
            </p>

            <a href="Log In.html" class="loginBtn" style="display: block; text-align: center; text-decoration: none;">Proceed to Log In</a>
        </div>
    </div>
</body>
</html>