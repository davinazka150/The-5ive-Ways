CREATE DATABASE IF NOT EXISTS the5iveways_db;
USE the5iveways_db;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    way ENUM('everyday', 'street', 'work', 'move', 'night') NOT NULL,
    price INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    image VARCHAR(255) DEFAULT '',
    description TEXT
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(30) DEFAULT '',
    birth DATE DEFAULT NULL,
    address TEXT,
    city VARCHAR(100) DEFAULT '',
    zip VARCHAR(10) DEFAULT '',
    photo VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) NOT NULL UNIQUE,
    user_id INT DEFAULT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    total INT NOT NULL,
    points_earned INT DEFAULT 0,
    status ENUM('Paid', 'Processing', 'Shipped', 'Completed') DEFAULT 'Paid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    size VARCHAR(10) NOT NULL,
    qty INT NOT NULL,
    price INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed 10 produk awal
INSERT INTO products (name, way, price, type, image, description) VALUES
('Boxy Tee', 'everyday', 249000, 'tee', '', 'Heavyweight cotton tee with a relaxed boxy fit for daily wear.'),
('Relaxed Chino', 'everyday', 399000, 'pants', '', 'Easy-moving cotton twill chinos built for everyday comfort.'),
('Wide Cargo', 'street', 459000, 'pants', '', 'Loose-cut utility cargo pants with deep side pockets.'),
('Nylon Coach Jacket', 'street', 589000, 'jacket', '', 'Water-resistant nylon coach jacket with snap buttons.'),
('Oxford Shirt', 'work', 379000, 'shirt', '', 'Crisp button-down oxford shirt tailored for the office.'),
('Pleated Trouser', 'work', 449000, 'pants', '', 'Sharp pleated trousers with a clean drape.'),
('Track Jacket', 'move', 529000, 'jacket', '', 'Lightweight zip-up track jacket that keeps up with your pace.'),
('Run Shorts', 'move', 229000, 'shorts', '', 'Breathable quick-dry shorts for training or lounging.'),
('Satin Overshirt', 'night', 499000, 'shirt', '', 'Structured satin overshirt designed for after-dark layering.'),
('Slip Skirt', 'night', 349000, 'skirt', '', 'Bias-cut satin slip skirt with a subtle sheen.');