<?php 
    header('Content-Type: application/json');
    require_once 'config/config.php';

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

        // 3. Προετοιμασία δεδομένων εγγραφής
        $token = bin2hex(random_bytes(32)); // Παραγωγή του Verification Token
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $is_active = 0; // Ο χρήστης ξεκινάει ως ανενεργός μέχρι να επιβεβαιώσει το mail

        // 4. Εισαγωγή στη βάση δεδομένων
        $query = "INSERT INTO users(username, email, password, token, is_active) VALUES (:username, :email, :password, :token, :is_active);";
        $stmt = $conn->prepare($query);

        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);

        $stmt->execute();

        // 5. ΕΠΙΤΥΧΙΑ ΕΓΓΡΑΦΗΣ (Χωρίς αποστολή email ακόμα)
        echo json_encode([
            "status" => "success", 
            "message" => "User registered successfully in the database!"
        ]);

    } catch(PDOException $e) {
        echo json_encode([
            "status" => "error", 
            "message" => "SQL Error: " . $e->getMessage()
        ]);
    }
    exit;
?>