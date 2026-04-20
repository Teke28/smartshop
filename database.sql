CREATE DATABASE IF NOT EXISTS smartshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartshop;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 25,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY cart_user_product_unique (user_id, product_id),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    status ENUM('Pending', 'Shipped', 'Delivered') NOT NULL DEFAULT 'Pending',
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(50) NOT NULL,
    shipping_address TEXT NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    payment_reference VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO products (name, description, price, image, category, stock) VALUES
('Aurora Noise-Canceling Headphones', 'Immersive wireless headphones with 32-hour battery life, active noise canceling, and a travel-ready foldable frame.', 129.99, 'assets/images/placeholder-product.svg', 'Electronics', 18),
('Atlas Urban Backpack', 'Water-resistant commuter backpack with laptop sleeve, quick-access pockets, and ergonomic padded straps.', 74.50, 'assets/images/placeholder-product.svg', 'Fashion', 24),
('Terra Ceramic Brew Set', 'Hand-finished ceramic pour-over coffee set designed for daily rituals and countertop display.', 58.00, 'assets/images/placeholder-product.svg', 'Home', 14),
('Pulse Fitness Watch', 'Smart fitness watch with heart-rate tracking, sleep insights, and waterproof design for all-day wear.', 94.99, 'assets/images/placeholder-product.svg', 'Electronics', 31),
('Solstice Linen Chair', 'Compact accent chair with textured linen upholstery, oak legs, and a lounge-friendly silhouette.', 189.00, 'assets/images/placeholder-product.svg', 'Furniture', 9),
('Nimbus Desk Lamp', 'Minimal LED desk lamp with adjustable brightness, USB-C charging port, and warm evening mode.', 46.25, 'assets/images/placeholder-product.svg', 'Home', 28);

-- The app auto-seeds the default admin account on first run if no users exist:
-- Email: admin@smartshop.com
-- Password: Admin@123
