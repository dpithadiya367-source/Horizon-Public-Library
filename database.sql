-- Horizon Public Library database schema. Import this file using phpMyAdmin.
CREATE DATABASE IF NOT EXISTS horizon_library
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE horizon_library;

CREATE TABLE IF NOT EXISTS members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    reset_token_hash CHAR(64) DEFAULT NULL,
    reset_expires_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_members_reset (reset_token_hash)
) ENGINE=InnoDB;
