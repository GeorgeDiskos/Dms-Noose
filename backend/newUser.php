<?php 
    header('Content-Type: application/json');
    require_once 'config/config.php';

        $jsonInput = file_get_contents('php://input');
        $data = json_decode($jsonInput, true);

        $username = $data['username'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        if (empty($username) || empty($email) || empty($password)){
            echo json_encode(["status" => "error","message" => "Empty input not allowed"]);
            exit;
        }

        
        

        try{
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->bindParam(":username", $username);
            $stmt->execute();
            
            if ($stmt->fetch()) {
                echo json_encode(["status" => "error", "message" => "Username already exists."]);
                exit;
            }
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if ($stmt->fetch()) {
                echo json_encode(["status" => "error", "message" => "Email already exists."]);
                exit;
            }
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $query = "INSERT INTO users(username,email,password) values(:username,:email,:password);";
            $stmt = $conn->prepare($query);

            $stmt->bindParam(':username',$username);
            $stmt->bindParam(':password',$hashed_password);
            $stmt->bindParam(':email',$email);

            $final = $stmt->execute();

            echo json_encode(["status" => "success", "message" => "User created"]);

        }catch(PDOException $e){
            echo json_encode([
                "status" => "error", 
                "message" => "SQL Error: " . $e->getMessage(),
                "code" => $e->getCode()
    ]);
        }
        exit;
?>