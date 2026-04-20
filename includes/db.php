<?php
declare(strict_types=1);

function smartshop_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $config = [
        'host' => getenv('SMARTSHOP_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('SMARTSHOP_DB_PORT') ?: '3306',
        'name' => getenv('SMARTSHOP_DB_NAME') ?: 'smartshop',
        'user' => getenv('SMARTSHOP_DB_USER') ?: 'root',
        'pass' => getenv('SMARTSHOP_DB_PASS') ?: '2552',
    ];

    return $config;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = smartshop_config();
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $server = new PDO(
            sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $config['host'], $config['port']),
            $config['user'],
            $config['pass'],
            $options
        );

        $dbName = str_replace('`', '``', $config['name']);
        $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    } catch (PDOException $exception) {
        // If database creation is not permitted, the next connection attempt will surface
        // a clearer error message for the current environment.
    }

    try {
        $pdo = new PDO(
            sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $config['host'],
                $config['port'],
                $config['name']
            ),
            $config['user'],
            $config['pass'],
            $options
        );
    } catch (PDOException $exception) {
        http_response_code(500);
        $message = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
        $hint = str_contains(strtolower($exception->getMessage()), 'could not find driver')
            ? '<p>Enable the <code>pdo_mysql</code> extension in PHP/XAMPP before loading the app.</p>'
            : '';
        exit(
            '<h1>Database connection failed</h1>'
            . '<p>Update the MySQL credentials in <code>includes/db.php</code> or set the SMARTSHOP_DB_* environment variables.</p>'
            . $hint
            . "<pre>{$message}</pre>"
        );
    }

    ensure_smartshop_schema($pdo);

    return $pdo;
}

function ensure_smartshop_schema(PDO $pdo): void
{
    static $initialized = false;

    if ($initialized) {
        return;
    }

    $initialized = true;

    $schema = [
        <<<SQL
        CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        <<<SQL
        CREATE TABLE IF NOT EXISTS products (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(160) NOT NULL,
            description TEXT NOT NULL,
            price DECIMAL(10, 2) NOT NULL,
            image VARCHAR(255) DEFAULT NULL,
            category VARCHAR(100) NOT NULL,
            stock INT UNSIGNED NOT NULL DEFAULT 25,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        <<<SQL
        CREATE TABLE IF NOT EXISTS cart (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY cart_user_product_unique (user_id, product_id),
            CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        <<<SQL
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
        <<<SQL
        CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            price DECIMAL(10, 2) NOT NULL,
            CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
            CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL,
    ];

    foreach ($schema as $statement) {
        $pdo->exec($statement);
    }

    seed_smartshop_data($pdo);
}

function seed_smartshop_data(PDO $pdo): void
{
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

    if ($userCount === 0) {
        $insertUser = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');
        $insertUser->execute([
            'name' => 'SmartShop Admin',
            'email' => 'admin@smartshop.test',
            'password' => password_hash('Admin@123', PASSWORD_DEFAULT),
            'role' => 'admin',
        ]);
    }

    $productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

    if ($productCount > 0) {
        return;
    }

    $products = [
        [
            'name' => 'Aurora Noise-Canceling Headphones',
            'description' => 'Immersive wireless headphones with 32-hour battery life, active noise canceling, and a travel-ready foldable frame.',
            'price' => 129.99,
            'image' => 'assets/images/placeholder-product.svg',
            'category' => 'Electronics',
            'stock' => 18,
        ],
        [
            'name' => 'Atlas Urban Backpack',
            'description' => 'Water-resistant commuter backpack with laptop sleeve, quick-access pockets, and ergonomic padded straps.',
            'price' => 74.50,
            'image' => 'assets/images/placeholder-product.svg',
            'category' => 'Fashion',
            'stock' => 24,
        ],
        [
            'name' => 'Terra Ceramic Brew Set',
            'description' => 'Hand-finished ceramic pour-over coffee set designed for daily rituals and countertop display.',
            'price' => 58.00,
            'image' => 'assets/images/placeholder-product.svg',
            'category' => 'Home',
            'stock' => 14,
        ],
        [
            'name' => 'Pulse Fitness Watch',
            'description' => 'Smart fitness watch with heart-rate tracking, sleep insights, and waterproof design for all-day wear.',
            'price' => 94.99,
            'image' => 'assets/images/placeholder-product.svg',
            'category' => 'Electronics',
            'stock' => 31,
        ],
        [
            'name' => 'Solstice Linen Chair',
            'description' => 'Compact accent chair with textured linen upholstery, oak legs, and a lounge-friendly silhouette.',
            'price' => 189.00,
            'image' => 'assets/images/placeholder-product.svg',
            'category' => 'Furniture',
            'stock' => 9,
        ],
        [
            'name' => 'Nimbus Desk Lamp',
            'description' => 'Minimal LED desk lamp with adjustable brightness, USB-C charging port, and warm evening mode.',
            'price' => 46.25,
            'image' => 'assets/images/placeholder-product.svg',
            'category' => 'Home',
            'stock' => 28,
        ],
    ];

    $insertProduct = $pdo->prepare(
        'INSERT INTO products (name, description, price, image, category, stock) VALUES (:name, :description, :price, :image, :category, :stock)'
    );

    foreach ($products as $product) {
        $insertProduct->execute($product);
    }
}
