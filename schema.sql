-- Customer Loyalty Rewards System (MySQL / MariaDB, XAMPP)
CREATE DATABASE IF NOT EXISTS loyalty_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loyalty_db;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  mobile VARCHAR(15) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  points_per_box INT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Codes work only when their batch is 'dispatched'
CREATE TABLE batches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  batch_no VARCHAR(50) NOT NULL UNIQUE,
  quantity INT UNSIGNED NOT NULL,
  status ENUM('generated','dispatched','blocked') NOT NULL DEFAULT 'generated',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- Only the SHA-256 hash of each code is stored
CREATE TABLE codes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  batch_id INT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL UNIQUE,
  status ENUM('unused','redeemed','blocked') NOT NULL DEFAULT 'unused',
  redeemed_by INT UNSIGNED NULL,
  redeemed_at DATETIME NULL,
  FOREIGN KEY (batch_id) REFERENCES batches(id),
  FOREIGN KEY (redeemed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE rewards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  points_required INT UNSIGNED NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE redemptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  reward_id INT UNSIGNED NOT NULL,
  points_used INT UNSIGNED NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (reward_id) REFERENCES rewards(id)
) ENGINE=InnoDB;

-- Balance = SUM(points) for a user
CREATE TABLE points_ledger (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  points INT NOT NULL,
  type ENUM('earn','redeem','refund') NOT NULL,
  code_id INT UNSIGNED NULL UNIQUE,
  redemption_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_entry_per_type (redemption_id, type),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (code_id) REFERENCES codes(id),
  FOREIGN KEY (redemption_id) REFERENCES redemptions(id)
) ENGINE=InnoDB;

CREATE TABLE attempt_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  result ENUM('success','invalid','used','inactive') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id, created_at),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Sample data
INSERT INTO products (name, points_per_box) VALUES
  ('Small Box', 10), ('Large Box', 25);
INSERT INTO rewards (name, points_required, stock) VALUES
  ('Water Bottle', 100, 50), ('Gift Voucher Rs 200', 250, 20);
