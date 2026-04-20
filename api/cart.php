<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (!is_post()) {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

if (!is_logged_in()) {
    json_response([
        'success' => false,
        'message' => 'Please log in to add items to your cart.',
        'redirect' => url('login.php'),
    ], 401);
}

verify_csrf();

$userId = (int) current_user()['id'];
$action = (string) ($_POST['action'] ?? '');
$productId = (int) ($_POST['product_id'] ?? 0);
$quantity = (int) ($_POST['quantity'] ?? 1);

try {
    if ($action === 'add') {
        $snapshot = add_to_cart($userId, $productId, $quantity);
        $message = 'Product added to your cart.';
    } elseif ($action === 'update') {
        $snapshot = update_cart_quantity($userId, $productId, $quantity);
        $message = 'Cart quantity updated.';
    } elseif ($action === 'remove') {
        $snapshot = remove_from_cart($userId, $productId);
        $message = 'Item removed from your cart.';
    } else {
        json_response(['success' => false, 'message' => 'Unknown cart action.'], 422);
    }

    $itemTotal = null;
    foreach ($snapshot['items'] as $item) {
        if ((int) $item['product_id'] === $productId) {
            $itemTotal = (float) $item['line_total'];
            break;
        }
    }

    json_response([
        'success' => true,
        'message' => $message,
        'count' => $snapshot['count'],
        'subtotal' => $snapshot['subtotal'],
        'subtotal_formatted' => format_currency((float) $snapshot['subtotal']),
        'item_total_formatted' => $itemTotal !== null ? format_currency($itemTotal) : null,
    ]);
} catch (Throwable $throwable) {
    json_response([
        'success' => false,
        'message' => $throwable->getMessage(),
    ], 422);
}
