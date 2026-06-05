-- =============================================
-- Order Management System - Database Setup
-- Import this file into phpMyAdmin
-- =============================================

CREATE DATABASE IF NOT EXISTS shopphp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shopphp;

-- =============================================
-- TABLE: users
-- =============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABLE: categories
-- =============================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABLE: products
-- =============================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    description TEXT,
    image VARCHAR(255) DEFAULT 'default.jpg',
    category_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- TABLE: orders
-- =============================================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'shipping', 'completed', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT,
    phone VARCHAR(20),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- TABLE: order_details
-- =============================================
CREATE TABLE order_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- SAMPLE DATA
-- =============================================

-- Admin account (password: admin123)
-- User account (password: user123)
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@shop.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Nguyen Van A', 'user@shop.com', '$2y$10$TKh8H1.PfbuNgHx7fwGxpuRHWkzWaFGtUa29TUYJj8xXz3Hxi3Cci', 'user');

-- Categories
INSERT INTO categories (name) VALUES
('Điện thoại'),
('Laptop'),
('Phụ kiện'),
('Máy tính bảng'),
('Đồng hồ thông minh');

-- Products
INSERT INTO products (name, price, quantity, description, image, category_id) VALUES
('iPhone 15 Pro Max', 29990000, 50, 'iPhone 15 Pro Max 256GB - Chip A17 Pro, camera 48MP, màn hình 6.7 inch Super Retina XDR', 'iphone15.jpg', 1),
('Samsung Galaxy S24 Ultra', 26990000, 30, 'Samsung Galaxy S24 Ultra - S Pen tích hợp, camera 200MP, màn hình Dynamic AMOLED 2X', 's24ultra.jpg', 1),
('MacBook Air M3', 27990000, 20, 'MacBook Air 13 inch chip M3, RAM 8GB, SSD 256GB, thời lượng pin 18 giờ', 'macbook_air.jpg', 2),
('Dell XPS 15', 32990000, 15, 'Dell XPS 15 Intel Core i7, RAM 16GB, SSD 512GB, màn hình OLED 3.5K', 'dell_xps.jpg', 2),
('AirPods Pro 2', 5990000, 100, 'AirPods Pro thế hệ 2 - Chống ồn chủ động, âm thanh Spatial Audio, chip H2', 'airpods_pro.jpg', 3),
('iPad Air M2', 16990000, 40, 'iPad Air M2 11 inch, WiFi 128GB, màn hình Liquid Retina, hỗ trợ Apple Pencil Pro', 'ipad_air.jpg', 4),
('Apple Watch Series 9', 9990000, 60, 'Apple Watch Series 9 GPS 41mm, chip S9, tính năng sức khỏe toàn diện', 'watch_s9.jpg', 5),
('Cáp sạc USB-C 2m', 290000, 200, 'Cáp sạc USB-C to USB-C 2m, hỗ trợ sạc nhanh 100W, data transfer 10Gbps', 'usb_c_cable.jpg', 3);
