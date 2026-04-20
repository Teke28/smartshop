<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$query = trim((string) ($_GET['q'] ?? ''));

if (strlen($query) < 2) {
    json_response(['products' => []]);
}

$products = fetch_products([
    'search' => $query,
    'limit' => 6,
]);

$payload = array_map(
    static fn (array $product): array => [
        'id' => (int) $product['id'],
        'name' => (string) $product['name'],
        'category' => (string) $product['category'],
        'price' => format_currency((float) $product['price']),
        'url' => url('product.php?id=' . (int) $product['id']),
    ],
    $products
);

json_response(['products' => $payload]);
