-- Doctor Appointment System (DAS) - Production Single-Database Schema
-- Compatible with Aiven Managed MySQL 8 (InnoDB required, sql_require_primary_key=ON)
-- No CREATE DATABASE / USE statements: runs directly against the active database (e.g., Aiven defaultdb).

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ---------------------------------------------------------------------------
-- 1. hospitals (created before emergency_requests due to foreign key)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hospitals` (
  `hospital_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `specialty` VARCHAR(100) DEFAULT NULL,
  `contact` VARCHAR(20) DEFAULT NULL,
  `rating` DECIMAL(2,1) DEFAULT NULL,
  `emergency_services` TINYINT(1) DEFAULT NULL,
  `profile_image` VARCHAR(512) NOT NULL DEFAULT '',
  PRIMARY KEY (`hospital_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. admins (hospital admins + system admins)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `adminID` INT NOT NULL AUTO_INCREMENT,
  `adminName` VARCHAR(100) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `hospital_id` INT DEFAULT NULL,
  `role` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`adminID`),
  UNIQUE KEY `uq_admins_email` (`email`),
  KEY `idx_admins_hospital_id` (`hospital_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. doctors
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `doctors` (
  `doctor_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `job_type` VARCHAR(100) NOT NULL,
  `credential` TEXT NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL,
  `consultation_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `profile` TEXT NOT NULL,
  `profile_image` VARCHAR(512) NOT NULL DEFAULT '',
  `experience` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`doctor_id`),
  KEY `idx_doctors_email` (`email`),
  KEY `idx_doctors_job_type` (`job_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. doctor_hospital (doctor availability schedules across hospitals)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `doctor_hospital` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `doctor_id` INT NOT NULL,
  `hospital_id` INT NOT NULL,
  `available_day` ENUM('MON','TUE','WED','THU','FRI','SAT','SUN') NOT NULL,
  `available_time` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_doctor_hospital_doctor_id` (`doctor_id`),
  KEY `idx_doctor_hospital_hospital_id` (`hospital_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5. users (patient accounts - intentionally empty on clean production launch)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `userID` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `otp` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(50) NOT NULL DEFAULT 'unverified',
  `date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `profile_image` VARCHAR(512) DEFAULT NULL,
  PRIMARY KEY (`userID`),
  KEY `idx_users_email` (`email`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6. booking (active patient bookings - intentionally empty on clean launch)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `booking` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `doctor_id` INT DEFAULT NULL,
  `hospital_id` INT DEFAULT NULL,
  `useremail` VARCHAR(255) NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_start_time` VARCHAR(10) NOT NULL,
  `appointment_end_time` VARCHAR(10) NOT NULL,
  `patient_name` VARCHAR(255) DEFAULT NULL,
  `symptoms` TEXT,
  `token_number` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_booking_doctor_id` (`doctor_id`),
  KEY `idx_booking_hospital_id` (`hospital_id`),
  KEY `idx_booking_useremail` (`useremail`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 7. patients (patient appointment history - intentionally empty on clean launch)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `patients` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `doctor_id` INT DEFAULT NULL,
  `hospital_id` INT DEFAULT NULL,
  `useremail` VARCHAR(255) NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_start_time` VARCHAR(10) NOT NULL,
  `appointment_end_time` VARCHAR(10) NOT NULL,
  `patient_name` VARCHAR(255) DEFAULT NULL,
  `symptoms` TEXT,
  PRIMARY KEY (`id`),
  KEY `idx_patients_doctor_id` (`doctor_id`),
  KEY `idx_patients_hospital_id` (`hospital_id`),
  KEY `idx_patients_useremail` (`useremail`(191)),
  FULLTEXT KEY `ft_patients_symptoms` (`symptoms`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 8. emergency_requests (intentionally empty on clean production launch)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `emergency_requests` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `patient_name` VARCHAR(100) NOT NULL,
  `symptoms` TEXT NOT NULL,
  `division` VARCHAR(100) DEFAULT NULL,
  `township` VARCHAR(100) DEFAULT NULL,
  `street` VARCHAR(100) DEFAULT NULL,
  `latitude` DECIMAL(10,8) DEFAULT NULL,
  `longitude` DECIMAL(11,8) DEFAULT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `hospital_id` INT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_emergency_requests_hospital_id` (`hospital_id`),
  CONSTRAINT `emergency_requests_ibfk_1`
    FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`hospital_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 9. messages (live chat messages - unified inside the same single database)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) DEFAULT NULL,
  `message` TEXT,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
