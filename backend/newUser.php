<?php 
    header('Content-Type: application/json');
    require_once 'config/config.php';

    // Χρήση των Namespaces του PHPMailer (ΠΡΕΠΕΙ να είναι στην κορυφή του αρχείου)
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;

    require 'PHPMailer/Exception.php';
    require 'PHPMailer/PHPMailer.php';
    require 'PHPMailer/SMTP.php';

    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true);

    $username = $data['username'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if (empty($username) || empty($email) || empty($password)){
        echo json_encode(["status" => "error","message" => "Empty input not allowed"]);
        exit;
    }

    try {
        // Έλεγχος αν υπάρχει το Username
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            echo json_encode(["status" => "error", "message" => "Username already exists."]);
            exit;
        }

        // Έλεγχος αν υπάρχει το Email
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            echo json_encode(["status" => "error", "message" => "Email already exists."]);
            exit;
        }

        // Προετοιμασία δεδομένων εγγραφής
        $token = bin2hex(random_bytes(32));
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $is_active = 0; // Ορίζουμε τη μεταβλητή για το bind

        // Διορθωμένο SQL Query με όλα τα placeholders
        $query = "INSERT INTO users(username, email, password, token, is_active) VALUES (:username, :email, :password, :token, :is_active);";
        $stmt = $conn->prepare($query);

        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashed_password); // Συνδέεται με το :password του SQL
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);

        // Εκτέλεση του INSERT
        $stmt->execute();

        // =========================================================================
        //ΕΔΩ ΜΠΑΙΝΕΙ Ο PHPMAILER (Αφού ο χρήστης αποθηκεύτηκε επιτυχώς στη βάση)
        // =========================================================================
        $mail = new PHPMailer(true);

        try {
            // Ρυθμίσεις SMTP Server (π.χ. για Gmail)
            $mail->isSMTP();                                      
            $mail->Host       = 'smtp.gmail.com';                 
            $mail->SMTPAuth   = true;                             
            $mail->Username   = 'dotamods43@gmail.com';         // Το δικό σου Gmail
            $mail->Password   = 'dota2modsinstaller';       // Το 16ψήφιο App Password σου
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;   
            $mail->Port       = 587;                              

            // Παραλήπτης & Αποστολέας
            $mail->setFrom('dotamods43@gmail.com', 'Cyberpunk DMS');
            $mail->addAddress($email, $username);                 // Το email του νέου χρήστη

            // Περιεχόμενο Email (HTML)
            $mail->isHTML(true);
            $mail->Subject = 'Verify your Cyberpunk Account';
            
            $verification_link = "http://localhost/Ums-Noose/verify.php?token=" . $token;
            
            $mail->Body = "
                <div style='background: #050505; color: #fff; padding: 20px; font-family: sans-serif; border: 1px solid #16dbf8;'>
                    <h1 style='color: #16dbf8;'>Welcome to the Network, $username!</h1>
                    <p>Your account has been staged. Click the link below to activate your access:</p>
                    <br>
                    <a href='$verification_link' style='padding: 12px 24px; background: #16dbf8; color: #000; text-decoration: none; font-weight: bold; border-radius: 4px; box-shadow: 0 0 10px #16dbf8;'>ACTIVATE ACCESS</a>
                </div>
            ";

            // Αποστολή!
            $mail->send();

            // Αν όλα πάνε καλά, στέλνουμε το επιτυχές JSON στην JS
            echo json_encode([
                "status" => "success", 
                "message" => "Account created! Please check your email to verify your account."
            ]);

        } catch (Exception $mailException) {
            // Αν αποτύχει το mail, ενημερώνουμε την JS για το σφάλμα του Mailer
            echo json_encode([
                "status" => "error", 
                "message" => "User registered, but email failed to send. Mailer Error: " . $mail->ErrorInfo
            ]);
        }

    } catch(PDOException $e) {
        echo json_encode([
            "status" => "error", 
            "message" => "SQL Error: " . $e->getMessage(),
            "code" => $e->getCode()
        ]);
    }
    exit;
?>