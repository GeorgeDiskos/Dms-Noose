<?php 
    header('Content-Type: application/json');
    require_once __DIR__ . '/config/config.php';

    // Εισαγωγή των αρχείων του PHPMailer
    require __DIR__ . '/PHPMailer/Exception.php';
    require __DIR__ . '/PHPMailer/PHPMailer.php';
    require __DIR__ . '/PHPMailer/SMTP.php';

    use PHPMailer\PHPMailer\PHPMailer;
    // Αφαιρέσαμε το use Exception για να μην μπερδεύεται η PHP

    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true);

    $username = $data['username'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    // Έλεγχος για άδεια πεδία
    if (empty($username) || empty($email) || empty($password)){
        echo json_encode(["status" => "error", "message" => "Empty input not allowed"]);
        exit;
    }

    try {
        // 1. Έλεγχος αν υπάρχει ήδη το Username
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            echo json_encode(["status" => "error", "message" => "Username already exists."]);
            exit;
        }

        // 2. Έλεγχος αν υπάρχει ήδη το Email
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            echo json_encode(["status" => "error", "message" => "Email already exists."]);
            exit;
        }

        // ------------------------------------------------------------------
        // 🔥 ΕΝΑΡΞΗ TRANSACTION: Κλειδώνουμε τη βάση μέχρι να βεβαιωθούμε ότι έφυγε το mail
        // ------------------------------------------------------------------
        $conn->beginTransaction();

        // 3. Προετοιμασία δεδομένων εγγραφής
        $token = bin2hex(random_bytes(32)); 
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $is_active = 0; 

        // 4. Προετοιμασία Εισαγωγής
        $query = "INSERT INTO users(username, email, password, token, is_active) VALUES (:username, :email, :password, :token, :is_active);";
        $stmt = $conn->prepare($query);

        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);

        $stmt->execute(); // Εκτελείται, αλλά ΔΕΝ αποθηκεύεται μόνιμα ακόμα!

        // 5. ΠΡΟΣΠΑΘΕΙΑ ΑΠΟΣΤΟΛΗΣ EMAIL
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host       = 'sandbox.smtp.mailtrap.io';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'b7254f8cfe4e98';
        $mail->Password   = 'dec4661a367092';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 2525;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom('noose-system@cyberpunk.com', 'DMS NOOSE System');
        $mail->addAddress($email, $username); 

        $verificationLink = "http://localhost/Dms-Noose/verify.php?token=" . $token;

        $mail->isHTML(true);
        $mail->Subject = 'Activation Required | DMS NOOSE';
        $mail->Body    = '
            <div style="background-color: #03001e; color: #ffffff; padding: 30px; font-family: sans-serif; border-radius: 8px; max-width: 500px;">
                <h1 style="color: #c088f1; border-bottom: 2px solid #16dbf8; padding-bottom: 10px; font-size: 24px;">ACCESS TERMINAL v1.0</h1>
                <p style="font-size: 16px; color: #16dbf8;">Welcome to the network, <strong>' . htmlspecialchars($username) . '</strong>.</p>
                <p style="font-size: 14px; line-height: 1.6;">Your account has been successfully initialized in the database. To lift the security firewall and gain system entry, you must verify your identity.</p>
                <br>
                <div style="text-align: center;">
                    <a href="' . $verificationLink . '" 
                       style="background-color: transparent; color: #c088f1; border: 2px solid #c088f1; padding: 12px 24px; text-decoration: none; font-weight: bold; border-radius: 4px; display: inline-block; letter-spacing: 1px;">
                       ACTIVATE ACCOUNT
                    </a>
                </div>
            </div>
        ';

        $mail->send();

        // ------------------------------------------------------------------
        // ✅ ΟΛΑ ΠΗΓΑΝ ΚΑΛΑ: Οριστικοποίηση της εγγραφής στη βάση (Commit)
        // ------------------------------------------------------------------
        $conn->commit();

        echo json_encode([
            "status" => "success", 
            "message" => "Registration successful! Verification email transmitted to your terminal."
        ]);

    } catch (PDOException $e) {
        // Αν σκάσει η βάση πριν το mail
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('backend/newUser.php: ' . $e->getMessage());
        echo json_encode(["status" => "error", "message" => "A server error occurred. Please try again."]);
    } catch (\Exception $e) {
        // 🔥 ΑΝ ΣΚΑΣΕΙ ΤΟ EMAIL: Κάνουμε Rollback και ο χρήστης ΔΕΝ δημιουργείται!
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('backend/newUser.php: ' . $e->getMessage());
        echo json_encode(["status" => "error", "message" => "A server error occurred. Please try again."]);
    }
    exit;
?>