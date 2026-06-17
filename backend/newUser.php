<?php 
    header('Content-Type: application/json');
    require_once 'config/config.php';

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($email) || empty($password)){
            echo json_encode(["status" => "error","message" => "Empty input not allowed"]);
        }

        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        $query = "INSERT INTO users(username,email,password) values(:username,:email,:password);";

        

        try{
            $stmt = $conn->prepare($query);

            $stmt->bindParam(':username',$username);
            $stmt->bindParam(':password',$hased_password);
            $stmt->bindParam(':email',$email);

            $final = $stmt->execute();

            echo json_encode(["status" => "success", "message" => "User created"]);

        }catch(PDOException $e){
            if($e->getCode() == 23000){
                echo json_encode(["status" => "error","message" => "Username already exists"]);
            }else{
                echo json_encode(["status" => "error","message" => "database error"]);
            }
        }

        exit;
    }

?>