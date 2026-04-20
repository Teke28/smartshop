<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';

function app_root(): string
{
    return dirname(__DIR__);
}

function root_prefix(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    foreach (['/admin', '/api', '/includes'] as $suffix) {
        if ($dir === $suffix) {
            $dir = '';
            break;
        }

        if ($dir !== '' && substr($dir, -strlen($suffix)) === $suffix) {
            $dir = substr($dir, 0, -strlen($suffix));
            break;
        }
    }

    return $dir === '/' ? '' : $dir;
}

function url(string $path = ''): string
{
    $base = root_prefix();
    $path = ltrim($path, '/');

    if ($path === '') {
        return $base !== '' ? $base : '/';
    }

    return ($base !== '' ? $base : '') . '/' . $path;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function format_currency(float $amount): string
{
    return '$' . number_format($amount, 2);
}

function excerpt(string $text, int $limit = 110): string
{
    $clean = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');

    if (strlen($clean) <= $limit) {
        return $clean;
    }

    return rtrim(substr($clean, 0, $limit - 3)) . '...';
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): void
{
    $incoming = $token
        ?? ($_POST['csrf_token'] ?? null)
        ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

    if (!is_string($incoming) || !hash_equals($_SESSION['csrf_token'] ?? '', $incoming)) {
        http_response_code(419);
        exit('Invalid CSRF token. Refresh the page and try again.');
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $stored = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return is_string($stored) ? $stored : null;
}

function current_user(): ?array
{
    static $cachedUserId = null;
    static $user = null;

    $sessionUserId = $_SESSION['user_id'] ?? null;

    if (!is_int($sessionUserId) && !ctype_digit((string) $sessionUserId)) {
        $cachedUserId = null;
        $user = null;
        return null;
    }

    $resolvedUserId = (int) $sessionUserId;

    if ($cachedUserId === $resolvedUserId) {
        return $user;
    }

    $cachedUserId = $resolvedUserId;

    $statement = db()->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ? LIMIT 1');
    $statement->execute([$resolvedUserId]);
    $result = $statement->fetch();

    if (!$result) {
        unset($_SESSION['user_id']);
        $cachedUserId = null;
        $user = null;
        return null;
    }

    $user = $result;

    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function page_title(string $title): string
{
    return $title === '' ? 'SmartShop' : $title . ' | SmartShop';
}

function categories(): array
{
    $statement = db()->query('SELECT DISTINCT category FROM products ORDER BY category ASC');
    return array_map(static fn (array $row): string => $row['category'], $statement->fetchAll());
}

function fetch_products(array $filters = []): array
{
    $sql = 'SELECT * FROM products WHERE 1=1';
    $params = [];

    $search = trim((string) ($filters['search'] ?? ''));
    if ($search !== '') {
        $sql .= ' AND (name LIKE :search OR description LIKE :search OR category LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }

    $category = trim((string) ($filters['category'] ?? ''));
    if ($category !== '') {
        $sql .= ' AND category = :category';
        $params['category'] = $category;
    }

    $sql .= ' ORDER BY created_at DESC';

    if (isset($filters['limit']) && is_numeric((string) $filters['limit'])) {
        $sql .= ' LIMIT ' . max(1, (int) $filters['limit']);
    }

    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function find_product(int $productId): ?array
{
    $statement = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $statement->execute([$productId]);
    $product = $statement->fetch();

    return $product ?: null;
}

function cart_count(?int $userId = null): int
{
    $resolvedUserId = $userId ?? (int) (current_user()['id'] ?? 0);
    if ($resolvedUserId <= 0) {
        return 0;
    }

    $statement = db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?');
    $statement->execute([$resolvedUserId]);

    return (int) $statement->fetchColumn();
}

function cart_items(?int $userId = null): array
{
    $resolvedUserId = $userId ?? (int) (current_user()['id'] ?? 0);
    if ($resolvedUserId <= 0) {
        return [];
    }

    $statement = db()->prepare(
        <<<SQL
        SELECT
            cart.id AS cart_id,
            cart.user_id,
            cart.product_id,
            cart.quantity,
            products.name,
            products.price,
            products.image,
            products.category,
            products.description,
            products.stock,
            (cart.quantity * products.price) AS line_total
        FROM cart
        INNER JOIN products ON products.id = cart.product_id
        WHERE cart.user_id = ?
        ORDER BY cart.created_at DESC
        SQL
    );
    $statement->execute([$resolvedUserId]);

    return $statement->fetchAll();
}

function cart_subtotal(?int $userId = null): float
{
    $items = cart_items($userId);
    return array_reduce(
        $items,
        static fn (float $carry, array $item): float => $carry + (float) $item['line_total'],
        0.0
    );
}

function add_to_cart(int $userId, int $productId, int $quantity = 1): array
{
    $product = find_product($productId);

    if (!$product) {
        throw new RuntimeException('Product not found.');
    }

    $quantity = max(1, $quantity);

    $statement = db()->prepare(
        'INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)'
    );
    $statement->execute([$userId, $productId, $quantity]);

    return cart_snapshot($userId);
}

function update_cart_quantity(int $userId, int $productId, int $quantity): array
{
    if ($quantity <= 0) {
        return remove_from_cart($userId, $productId);
    }

    $statement = db()->prepare('UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?');
    $statement->execute([$quantity, $userId, $productId]);

    return cart_snapshot($userId);
}

function remove_from_cart(int $userId, int $productId): array
{
    $statement = db()->prepare('DELETE FROM cart WHERE user_id = ? AND product_id = ?');
    $statement->execute([$userId, $productId]);

    return cart_snapshot($userId);
}

function cart_snapshot(int $userId): array
{
    return [
        'count' => cart_count($userId),
        'subtotal' => cart_subtotal($userId),
        'items' => cart_items($userId),
    ];
}

function allowed_order_statuses(): array
{
    return ['Pending', 'Shipped', 'Delivered'];
}

function status_class(string $status): string
{
    return 'status-' . strtolower($status);
}

function fetch_orders(?int $userId = null): array
{
    $sql = <<<SQL
        SELECT
            orders.*,
            users.name AS user_name,
            users.email AS user_email
        FROM orders
        INNER JOIN users ON users.id = orders.user_id
    SQL;
    $params = [];

    if ($userId !== null) {
        $sql .= ' WHERE orders.user_id = ?';
        $params[] = $userId;
    }

    $sql .= ' ORDER BY orders.created_at DESC';

    $statement = db()->prepare($sql);
    $statement->execute($params);
    $orders = $statement->fetchAll();

    if ($orders === []) {
        return [];
    }

    $orderIds = array_map(static fn (array $order): int => (int) $order['id'], $orders);
    $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
    $itemStatement = db()->prepare(
        <<<SQL
        SELECT
            order_items.*,
            products.name,
            products.image
        FROM order_items
        INNER JOIN products ON products.id = order_items.product_id
        WHERE order_items.order_id IN ({$placeholders})
        ORDER BY order_items.id ASC
        SQL
    );
    $itemStatement->execute($orderIds);
    $items = $itemStatement->fetchAll();

    $itemsByOrder = [];
    foreach ($items as $item) {
        $itemsByOrder[(int) $item['order_id']][] = $item;
    }

    foreach ($orders as &$order) {
        $group = $itemsByOrder[(int) $order['id']] ?? [];
        $order['items'] = $group;
        $order['item_count'] = array_reduce(
            $group,
            static fn (int $carry, array $item): int => $carry + (int) $item['quantity'],
            0
        );
    }
    unset($order);

    return $orders;
}

function place_order(int $userId, array $data): int
{
    $items = cart_items($userId);

    if ($items === []) {
        throw new RuntimeException('Your cart is empty.');
    }

    $total = cart_subtotal($userId);
    $pdo = db();
    $reference = 'SS-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));

    $pdo->beginTransaction();

    try {
        $insertOrder = $pdo->prepare(
            <<<SQL
            INSERT INTO orders (
                user_id,
                total_price,
                status,
                customer_name,
                customer_email,
                customer_phone,
                shipping_address,
                payment_method,
                payment_reference
            ) VALUES (?, ?, 'Pending', ?, ?, ?, ?, ?, ?)
            SQL
        );
        $insertOrder->execute([
            $userId,
            $total,
            trim((string) $data['customer_name']),
            trim((string) $data['customer_email']),
            trim((string) $data['customer_phone']),
            trim((string) $data['shipping_address']),
            trim((string) $data['payment_method']),
            $reference,
        ]);

        $orderId = (int) $pdo->lastInsertId();
        $insertItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');

        foreach ($items as $item) {
            $insertItem->execute([
                $orderId,
                (int) $item['product_id'],
                (int) $item['quantity'],
                (float) $item['price'],
            ]);
        }

        $clearCart = $pdo->prepare('DELETE FROM cart WHERE user_id = ?');
        $clearCart->execute([$userId]);
        $pdo->commit();

        return $orderId;
    } catch (Throwable $throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $throwable;
    }
}

function handle_product_image_upload(string $fieldName, ?string $currentImage = null): string
{
    if (!isset($_FILES[$fieldName]) || (int) $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $currentImage ?: 'assets/images/placeholder-product.svg';
    }

    if ((int) $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed. Please try again.');
    }

    if ((int) $_FILES[$fieldName]['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Images must be 2MB or smaller.');
    }

    $extension = strtolower((string) pathinfo((string) $_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

    if (!in_array($extension, $allowed, true)) {
        throw new RuntimeException('Use JPG, PNG, GIF, WEBP, or SVG images only.');
    }

    $uploadDirectory = app_root() . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDirectory)) {
        mkdir($uploadDirectory, 0775, true);
    }

    $filename = 'product-' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file((string) $_FILES[$fieldName]['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }

    return 'assets/images/uploads/' . $filename;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_PRETTY_PRINT);
    exit;
}
