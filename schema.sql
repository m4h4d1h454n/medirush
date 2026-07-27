-- =====================================================
-- MediRush.BD — Database Schema
-- MySQL 8.x
-- =====================================================

CREATE DATABASE IF NOT EXISTS medirush_bd
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE medirush_bd;

-- ---------------------------------------------------
-- Table: users
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'editor', 'viewer') NOT NULL DEFAULT 'viewer',
    is_locked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Table: clients
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    address TEXT,
    mobile VARCHAR(20),
    email VARCHAR(150),
    status TINYINT(1) NOT NULL DEFAULT 1, -- 1 = active, 0 = soft-deleted
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_client_name (name),
    INDEX idx_client_mobile (mobile),
    INDEX idx_client_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Table: medical_details
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS medical_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    medications TEXT,
    medicine_value DECIMAL(10,2) DEFAULT 0.00,
    payment_method VARCHAR(30) DEFAULT 'Cash',
    remarks TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_medical_client
        FOREIGN KEY (client_id) REFERENCES clients(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    INDEX idx_medical_client (client_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Default admin user
-- Username: admin
-- Password: ChangeMe@123   (CHANGE THIS IMMEDIATELY AFTER FIRST LOGIN)
-- Hash generated with PHP's password_hash() / bcrypt cost 10
-- ---------------------------------------------------
INSERT INTO users (username, password, role)
VALUES (
    'admin',
    '$2b$10$dyFP/AZMKq9hzh/MK93o9eK5YvWRor.L1NhZwH0pEVInbiEKeObWm',
    'admin'
)
ON DUPLICATE KEY UPDATE username = username;
