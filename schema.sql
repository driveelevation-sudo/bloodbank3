-- schema.sql
-- AWS Cloud Blood Bank Management System (BBMS)
-- Run this file once to initialize your RDS MySQL database

CREATE DATABASE IF NOT EXISTS bloodbank;
USE bloodbank;

-- -------------------------------------------------------
-- DONORS TABLE
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS donors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    blood_type ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    date_of_birth DATE,
    address TEXT,
    last_donation DATE,
    total_donations INT DEFAULT 0,
    is_eligible TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- BLOOD INVENTORY TABLE
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS blood_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blood_type ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    units_available INT DEFAULT 0,
    units_reserved INT DEFAULT 0,
    expiry_date DATE NOT NULL,
    location VARCHAR(100),
    status ENUM('available','low','critical','expired') DEFAULT 'available',
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- HOSPITALS / REQUESTING FACILITIES TABLE
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS hospitals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    region VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- BLOOD REQUESTS TABLE
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS blood_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT,
    blood_type ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    units_requested INT NOT NULL,
    urgency ENUM('routine','urgent','emergency') DEFAULT 'routine',
    status ENUM('pending','approved','fulfilled','cancelled') DEFAULT 'pending',
    requested_by VARCHAR(100),
    notes TEXT,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fulfilled_date TIMESTAMP NULL,
    FOREIGN KEY (hospital_id) REFERENCES hospitals(id) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- DONATIONS TABLE
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT,
    blood_type ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    units_donated DECIMAL(5,2) DEFAULT 1.0,
    donation_date DATE NOT NULL,
    location VARCHAR(100),
    hemoglobin_level DECIMAL(4,1),
    notes TEXT,
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- ALERTS TABLE
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alert_type ENUM('low_stock','expiry_warning','emergency_request','system') NOT NULL,
    blood_type ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-'),
    message TEXT NOT NULL,
    severity ENUM('info','warning','critical') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- SEED: Sample Inventory Data
-- -------------------------------------------------------
INSERT INTO blood_inventory (blood_type, units_available, expiry_date, location, status) VALUES
('A+',  45, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Main Storage', 'available'),
('A-',   8, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'Main Storage', 'low'),
('B+',  30, DATE_ADD(CURDATE(), INTERVAL 28 DAY), 'Main Storage', 'available'),
('B-',   3, DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'Main Storage', 'critical'),
('AB+', 20, DATE_ADD(CURDATE(), INTERVAL 35 DAY), 'Main Storage', 'available'),
('AB-',  5, DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'Main Storage', 'low'),
('O+',  60, DATE_ADD(CURDATE(), INTERVAL 32 DAY), 'Main Storage', 'available'),
('O-',   7, DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'Main Storage', 'low');

-- -------------------------------------------------------
-- SEED: Sample Hospital
-- -------------------------------------------------------
INSERT INTO hospitals (name, contact_person, email, phone, region) VALUES
('MedStar Washington Hospital Center', 'Dr. Sarah Johnson', 'blood@medstar.net', '202-555-0101', 'DC Metro'),
('Johns Hopkins Hospital', 'Dr. Raj Patel', 'transfusion@jhu.edu', '410-555-0202', 'Baltimore'),
('Inova Fairfax Hospital', 'Nurse Kim Lee', 'bloodbank@inova.org', '703-555-0303', 'Northern VA');
