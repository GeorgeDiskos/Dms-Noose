<?php 
    header('Content-Type: application/json');
    require_once 'config/config.php';

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if(empty($username) || empty($password)){
            echo json_encode(["status" => "error", "message" => "Empty fields not allowed"]);
            exit;
        }

        $query = "SELECT * FROM users WHERE username = :username LIMIT 1;";

        try{
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':username',$username);
            $stmt->execute();

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if($user && password_verify($password,$user['password'])){
                echo json_encode([
                    "status" => "success", 
                    "message" => "Login successful",
                    "user" => [
                        "id" => $user['id'],
                        "username" => $user['username'],
                        "email" => $user['email']]]);
            }else{
                echo json_encode(["status" => "error", "message" => "Invalid username or password"]);
            }
        }catch(PDOException $e){
            echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
        }
        exit;
    }


?>