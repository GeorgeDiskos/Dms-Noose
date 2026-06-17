<?php 

    $host = "localhost:3308";
    $database = "dms_db";
    $username = "root";
    $password = "";


    try{
        $conn = new PDO("mysql:host=$host;dbname=$database",$username,$password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    }catch(PDOException $e){
        die("errro".$e->getMessage());
    }



?>