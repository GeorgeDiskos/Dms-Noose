<?php 
    header('Content-Type: application/json');
    require_once 'config/config.php';

    // Φορτώνουμε τον Composer Autoloader
    require __DIR__ . '/vendor/autoload.php';

    // Εισαγωγή των κλάσεων του Mailtrap SDK
    use Mailtrap\Helper\ResponseHelper;
    use Mailtrap\MailtrapClient;
    use Mailtrap\Mime\MailtrapEmail;
    use Symfony\Component\Mime\Address;

    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true);

    $username = $data['username'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if (empty($username) || empty($email) || empty($password)){
        echo json_encode(["status" => "error", "message" => "Empty input not allowed"]);
        exit;
    }

    try {
        // --- (Εδώ παραμένουν οι έλεγχοι DB & το INSERT σου όπως πριν) ---
        $token = bin2hex(random_bytes(32)); 
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $is_active = 0;

        $query = "INSERT INTO users(username, email, password, token, is_active) VALUES (:username, :email, :password, :token, :is_active);";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':username' => $username,
            ':password' => $hashed_password,
            ':email' => $email,
            ':token' => $token,
            ':is_active' => $is_active
        ]);
        // -------------------------------------------------------------

        // 5. ΑΠΟΣΤΟΛΗ ΜΕΣΩ MAILTRAP SDK (API)
        // Τραβάμε το token ασφαλώς από το περιβάλλον (.env)
        $apiKey = getenv('MAILTRAP_API_TOKEN') ?: $_ENV['MAILTRAP_API_TOKEN'] ?? '';
        
        $mailtrap = MailtrapClient::initSendingEmails(apiKey: $apiKey);

        // Δημιουργία του Cyberpunk Email
        $verification_link = "http://localhost/Ums-Noose/verify.php?token=" . $token;
        $htmlBody = "
            <div style='background: #050505; color: #fff; padding: 20px; font-family: sans-serif; border: 1px solid #16dbf8;'>
                <h1 style='color: #16dbf8;'>Welcome to the Network, $username!</h1>
                <p>Your account has been staged. Click the link below to activate your access:</p>
                <br>
                <a href='$verification_link' style='padding: 12px 24px; background: #16dbf8; color: #000; text-decoration: none; font-weight: bold; border-radius: 4px;'>ACTIVATE ACCESS</a>
            </div>
        ";

        $emailMessage = (new MailtrapEmail())
            ->from(new Address('no-reply@yourdomain.com', 'Cyberpunk DMS')) // 👈 Αντικατάσταση με το δικό σου verified domain
            ->to(new Address($email, $username))                           // Δυναμικά στον νέο χρήστη
            ->subject('Verify your Cyberpunk Account')
            ->html($htmlBody)                                              // HTML Μορφή
            ->category('User Registration')
        ;

        // Αποστολή
        $response = $mailtrap->send($emailMessage);
        $responseData = ResponseHelper::toArray($response);

        echo json_encode([
            "status" => "success", 
            "message" => "Account created! Please check your email."
        ]);

    } catch (\Exception $e) {
        echo json_encode([
            "status" => "error", 
            "message" => "Process failed: " . $e->getMessage()
        ]);
    }
    exit;
?>