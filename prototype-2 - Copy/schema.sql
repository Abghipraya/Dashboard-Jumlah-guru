-- SQL schema for prototype-2
CREATE DATABASE IF NOT EXISTS prototype2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE prototype2;

CREATE TABLE IF NOT EXISTS kabupaten (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS subcategory (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL
);

-- users table for simple authentication
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','viewer') NOT NULL DEFAULT 'viewer',
  banned_until DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- audit logs for security/usage tracking
CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  event_type VARCHAR(100) NOT NULL,
  target_table VARCHAR(100) NULL,
  target_id INT NULL,
  message TEXT NULL,
  details JSON NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id),
  INDEX (event_type),
  INDEX (created_at)
);

CREATE TABLE IF NOT EXISTS timeline (
  id INT AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(255) NOT NULL,
  ordering INT NOT NULL
);

CREATE TABLE IF NOT EXISTS values_table (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subcategory_id INT NOT NULL,
  timeline_id INT NOT NULL,
  kabupaten_id INT NOT NULL,
  value INT NOT NULL,
  UNIQUE KEY unique_record (subcategory_id, timeline_id, kabupaten_id),
  FOREIGN KEY (subcategory_id) REFERENCES subcategory(id) ON DELETE CASCADE,
  FOREIGN KEY (timeline_id) REFERENCES timeline(id) ON DELETE CASCADE,
  FOREIGN KEY (kabupaten_id) REFERENCES kabupaten(id) ON DELETE CASCADE
);
