CREATE DATABASE IF NOT EXISTS `MindEase` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `MindEase`;

-- Fresh installation only. Back up existing tables before using this script.
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 first_name VARCHAR(80) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS activities (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(150) NOT NULL,
 description TEXT NOT NULL,
 category VARCHAR(80) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS bookings (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 session_key VARCHAR(100) NOT NULL,
 booking_date DATE NOT NULL,
 start_time TIME NOT NULL,
 kind ENUM('lunch','wellbeing','combined') NOT NULL,
 status ENUM('booked','completed','cancelled') NOT NULL DEFAULT 'booked',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_bookings_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_bookings_user_date(user_id,booking_date)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS stress_entries (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 session_key VARCHAR(100) NOT NULL,
 level TINYINT UNSIGNED NOT NULL,
 triggers VARCHAR(500),
 note TEXT,
 phase ENUM('daily','before','after') NOT NULL DEFAULT 'daily',
 booking_id INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_stress_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_stress_booking FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
 INDEX idx_stress_user_created(user_id,created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS plans (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 session_key VARCHAR(100) NOT NULL,
 activity_id INT UNSIGNED NULL,
 plan_date DATE NOT NULL,
 note VARCHAR(500) NOT NULL,
 completed TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_plans_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_plans_activity FOREIGN KEY(activity_id) REFERENCES activities(id) ON DELETE SET NULL,
 INDEX idx_plans_user_date(user_id,plan_date)
) ENGINE=InnoDB;
INSERT INTO activities(title,description,category) SELECT 'Mindful pause','Take a brief pause and notice your surroundings.','Grounding' WHERE NOT EXISTS(SELECT 1 FROM activities WHERE title='Mindful pause');
INSERT INTO activities(title,description,category) SELECT 'Gentle stretch','Move comfortably and stop if something feels uncomfortable.','Movement' WHERE NOT EXISTS(SELECT 1 FROM activities WHERE title='Gentle stretch');
