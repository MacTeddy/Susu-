-- SaveSmall Micro-Savings Susu System SQL Script
-- Target Database: save_small

CREATE DATABASE IF NOT EXISTS `save_small` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `save_small`;

-- --------------------------------------------------------
-- Table: agents
-- --------------------------------------------------------
DROP TABLE IF EXISTS `targets`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `agents`;

CREATE TABLE `agents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `agent_code` VARCHAR(20) UNIQUE NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'agent',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: customers
-- --------------------------------------------------------
CREATE TABLE `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `short_id` VARCHAR(10) UNIQUE NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) UNIQUE NOT NULL,
  `ghana_card` VARCHAR(50) NOT NULL,
  `picture_path` VARCHAR(255) DEFAULT 'uploads/default_avatar.svg',
  `password_hash` VARCHAR(255) NOT NULL,
  `main_balance` DECIMAL(10,2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: transactions
-- --------------------------------------------------------
CREATE TABLE `transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `agent_id` INT NULL,
  `type` ENUM('deposit','withdrawal') NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `old_balance` DECIMAL(10,2) NOT NULL,
  `new_balance` DECIMAL(10,2) NOT NULL,
  `method` VARCHAR(50) DEFAULT 'Cash/Agent',
  `status` VARCHAR(20) DEFAULT 'completed',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`agent_id`) REFERENCES `agents`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: targets
-- --------------------------------------------------------
CREATE TABLE `targets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `target_amount` DECIMAL(10,2) NOT NULL,
  `saved_amount` DECIMAL(10,2) DEFAULT 0.00,
  `is_locked` TINYINT(1) DEFAULT 0,
  `deadline` DATE NOT NULL,
  `status` VARCHAR(20) DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Sample Data Insertion
-- Password for all default accounts is: password123
-- --------------------------------------------------------

-- Admin (agent_code: ADMIN001, password: password123)
INSERT INTO `agents` (`agent_code`, `full_name`, `phone`, `area`, `password_hash`, `role`) VALUES
('ADMIN001', 'Chief Admin Kwame', '0240000001', 'Accra Central', '$2y$10$4y/aGfA9lA.eNKGzU/80uebTlnM9vJ988Y84t6fK6fN2lC3fV1y1C', 'admin'),
('AGT001', 'Kofi Mensah', '0241112233', 'Makola Market', '$2y$10$4y/aGfA9lA.eNKGzU/80uebTlnM9vJ988Y84t6fK6fN2lC3fV1y1C', 'agent'),
('AGT002', 'Ama Serwaa', '0244445566', 'Kejetia Market', '$2y$10$4y/aGfA9lA.eNKGzU/80uebTlnM9vJ988Y84t6fK6fN2lC3fV1y1C', 'agent');

-- Customers (password: password123)
INSERT INTO `customers` (`short_id`, `full_name`, `phone`, `ghana_card`, `picture_path`, `password_hash`, `main_balance`) VALUES
('0001', 'Akosua Mansa', '0551234567', 'GHA-712345678-1', 'uploads/customer_0001.svg', '$2y$10$4y/aGfA9lA.eNKGzU/80uebTlnM9vJ988Y84t6fK6fN2lC3fV1y1C', 450.00),
('0002', 'Yaw Osei', '0209876543', 'GHA-892345612-4', 'uploads/customer_0002.svg', '$2y$10$4y/aGfA9lA.eNKGzU/80uebTlnM9vJ988Y84t6fK6fN2lC3fV1y1C', 1250.50),
('0003', 'Abena Appiah', '0273334455', 'GHA-551122334-9', 'uploads/customer_0003.svg', '$2y$10$4y/aGfA9lA.eNKGzU/80uebTlnM9vJ988Y84t6fK6fN2lC3fV1y1C', 320.00);

-- Transactions
INSERT INTO `transactions` (`customer_id`, `agent_id`, `type`, `amount`, `old_balance`, `new_balance`, `method`, `status`) VALUES
(1, 2, 'deposit', 100.00, 350.00, 450.00, 'Agent Cash', 'completed'),
(2, 2, 'deposit', 500.00, 750.50, 1250.50, 'Agent Cash', 'completed'),
(2, NULL, 'deposit', 200.00, 550.50, 750.50, 'MoMo', 'completed'),
(3, 3, 'deposit', 50.00, 270.00, 320.00, 'Agent Cash', 'completed');

-- Targets
INSERT INTO `targets` (`customer_id`, `title`, `target_amount`, `saved_amount`, `is_locked`, `deadline`, `status`) VALUES
(1, 'Christmas Store Stock', 1000.00, 300.00, 1, '2026-12-20', 'active'),
(1, 'New Sewing Machine', 600.00, 150.00, 0, '2026-11-15', 'active'),
(2, 'Children School Fees', 2500.00, 1000.00, 1, '2026-09-30', 'active'),
(3, 'Shop Rent Extension', 1500.00, 200.00, 0, '2026-10-01', 'active');
