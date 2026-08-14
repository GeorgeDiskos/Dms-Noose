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



?>
