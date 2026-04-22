-- ================================================
-- Run this in phpMyAdmin (school_db database)
-- ================================================

CREATE DATABASE IF NOT EXISTS school_db;
USE school_db;

-- ------------------------------------------------
-- STUDENTS TABLE (for signup & login)
-- Login: student_number ONLY
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_number VARCHAR(20) NOT NULL UNIQUE,
    fname VARCHAR(100) NOT NULL,
    lname VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    course VARCHAR(100),
    year_level VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------
-- ADMIN TABLE (separate for security)
-- Login: username + password
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------
-- DEFAULT ADMIN ACCOUNT
-- Username: admin
-- Password: admin123
-- ------------------------------------------------
INSERT INTO admin (username, password) VALUES
('admin', '$2y$10$wH9VYxC1Qx7pQ9XWk0n5.uZyQYJ8Zl0z0y8YFQZc8KzqP3YkqvH6G');