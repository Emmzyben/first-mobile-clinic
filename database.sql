-- First Mobile Clinic Inventory Management System
-- Database Schema

-- Create database
CREATE DATABASE IF NOT EXISTS firstmobileclinic_inventory;
USE firstmobileclinic_inventory;

-- Categories Table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Products Table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    category_id INT NOT NULL,
    material VARCHAR(100),
    description TEXT,
    image VARCHAR(255),
    status ENUM('available','coming_soon','discontinued') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_category (category_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Product Variants (Sizes & Stock)
CREATE TABLE product_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size_label VARCHAR(100) NOT NULL,
    extra_spec VARCHAR(100),
    stock INT DEFAULT 0,
    min_stock_level INT DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_stock (stock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin Users Table
CREATE TABLE admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin','admin','manager') DEFAULT 'admin',
    status ENUM('active','inactive') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Stock History Table (for tracking stock changes)
CREATE TABLE stock_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    variant_id INT NOT NULL,
    admin_id INT NOT NULL,
    previous_stock INT NOT NULL,
    new_stock INT NOT NULL,
    change_amount INT NOT NULL,
    action_type ENUM('add','remove','adjust') NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE RESTRICT,
    INDEX idx_variant (variant_id),
    INDEX idx_admin (admin_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default categories
INSERT INTO categories (name, description) VALUES
('Arthroplasty', 'Total Hip Replacement Systems - Acetabular shells, liners, femoral heads and stems'),
('Spine', 'Spinal fixation systems and stabilization components'),
('Trauma', 'Orthopedic trauma solutions for fracture management'),
('Consumables', 'Essential orthopedic surgical consumables');

-- Insert default super admin (password: admin123)
-- Password hash for 'admin123' using PHP password_hash()
INSERT INTO admin_users (username, password, email, full_name, role, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@firstmobileclinic.com', 'System Administrator', 'super_admin', 'active');

-- Sample Products
INSERT INTO products (name, category_id, material, description, status) VALUES
('Uncemented Acetabular Shell', 1, 'Titanium', 'High-quality titanium acetabular shell for total hip arthroplasty', 'available'),
('Femoral Head', 1, 'COCR', 'Cobalt-chrome femoral head component', 'available'),
('Femoral Stem', 1, 'Titanium Alloy', 'Uncemented femoral stem with proximal coating', 'available');

-- Sample Product Variants
INSERT INTO product_variants (product_id, size_label, stock) VALUES
-- Acetabular Shell sizes
(1, '44mm', 12),
(1, '46mm', 8),
(1, '48mm', 0),
(1, '50mm', 5),
(1, '52mm', 15),
-- Femoral Head sizes
(2, '28mm', 20),
(2, '32mm +0', 15),
(2, '32mm +4', 10),
(2, '36mm', 8),
-- Femoral Stem sizes
(3, 'Size 1', 6),
(3, 'Size 2', 10),
(3, 'Size 3', 12),
(3, 'Size 4', 7);
