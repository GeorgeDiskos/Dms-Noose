CREATE DATABASE IF NOT EXISTS dms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE dms_db;


CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, 
    role VARCHAR(20) DEFAULT 'user' 
);


CREATE TABLE tracks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    album_name VARCHAR(100) DEFAULT NULL, 
    audio_preview VARCHAR(255) NOT NULL,  
    cover_image VARCHAR(255) NOT NULL,   
    is_demo TINYINT(1) DEFAULT 0        
);


CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    type VARCHAR(20) NOT NULL,          
    image_url VARCHAR(255) NOT NULL,   
    secure_file_path VARCHAR(255) DEFAULT NULL
);


CREATE TABLE studio_bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    duration_minutes INT NOT NULL,       
    status VARCHAR(20) DEFAULT 'pending', 
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);


CREATE TABLE favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    track_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (track_id) REFERENCES tracks(id) ON DELETE CASCADE
);

ALTER TABLE users 
ADD COLUMN token VARCHAR(64) DEFAULT NULL,
ADD COLUMN is_active TINYINT(1) DEFAULT 0;





