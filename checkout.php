<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();
$userId = (int) $user['id'];
$items = cart_items($userId);

if ($items === []) {
    flash('error', 'Your cart is empty. Add products before checkout.');
    redirect('cart.php');
}

$form = [
    'customer_name' => (string) $user['name'],
    'customer_email' => (string) $user['email'],
    'customer_phone' => '',
    'shipping_address' => '',
    'payment_method' => 'Card',
];
$formError = null;

if (is_post()) {
    verify_csrf();

    $form = [
        'customer_name' => trim((string) ($_POST['customer_name'] ?? '')),
        'customer_email' => trim((string) ($_POST['customer_email'] ?? '')),
        'customer_phone' => trim((string) ($_POST['customer_phone'] ?? '')),
        'shipping_address' => trim((string) ($_POST['shipping_address'] ?? '')),
        'payment_method' => trim((string) ($_POST['payment_method'] ?? 'Card')),
    ];

    $errors = [];

    if ($form['customer_name'] === '') {
        $errors[] = 'Full name is required.';
    }

    if (!filter_var($form['customer_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if ($form['customer_phone'] === '') {
        $errors[] = 'Phone number is required.';
    }

    if ($form['shipping_address'] === '') {
        $errors[] = 'Shipping address is required.';
    }

    if (!in_array($form['payment_method'], ['Card', 'Mobile Money', 'Cash on Delivery'], true)) {
        $errors[] = 'Select a valid payment method.';
    }

    if ($errors === []) {
        try {
            $orderId = place_order($userId, $form);
            flash('success', 'Order #' . $orderId . ' placed successfully. Payment was simulated for this demo.');
            redirect('orders.php');
        } catch (Throwable $throwable) {
            $formError = $throwable->getMessage();
        }
    } else {
        $formError = implode(' ', $errors);
    }
}

$subtotal = cart_subtotal($userId);
$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>
<div class="section-head">
    <div>
        <h1 class="section-title">Checkout</h1>
        <p class="section-copy">Capture billing details, review the order summary, and place a simulated payment-backed order.</p>
    </div>
</div>

<?php if ($formError): ?>
    <div class="alert alert-error">
        <span><?= e($formError); ?></span>
    </div>
<?php endif; ?>

<div class="checkout-grid">
    <section class="form-card">
        <h2>Billing details</h2>
        <p class="helper-text">This project stores order details in MySQL while simulating payment so you can focus on the end-to-end flow.</p>

        <form method="post" action="<?= e(url('checkout.php')); ?>">
            <?= csrf_field(); ?>

            <div class="field">
                <label for="customer_name">Full name</label>
                <input id="customer_name" name="customer_name" value="<?= e($form['customer_name']); ?>" required>
            </div>

            <div class="field">
                <label for="customer_email">Email address</label>
                <input id="customer_email" type="email" name="customer_email" value="<?= e($form['customer_email']); ?>" required>
            </div>

            <div class="field">
                <label for="customer_phone">Phone number</label>
                <input id="customer_phone" name="customer_phone" value="<?= e($form['customer_phone']); ?>" required>
            </div>

            <div class="field">
                <label for="shipping_address">Shipping address</label>
                <textarea id="shipping_address" name="shipping_address" rows="5" required><?= e($form['shipping_address']); ?></textarea>
            </div>

            <div class="field">
                <label for="payment_method">Payment method</label>
                <select id="payment_method" name="payment_method">
                    <option value="Card" <?= $form['payment_method'] === 'Card' ? 'selected' : ''; ?>>Card</option>
                    <option value="Mobile Money" <?= $form['payment_method'] === 'Mobile Money' ? 'selected' : ''; ?>>Mobile Money</option>
                    <option value="Cash on Delivery" <?= $form['payment_method'] === 'Cash on Delivery' ? 'selected' : ''; ?>>Cash on Delivery</option>
                </select>
            </div>

            <button class="btn btn-primary" type="submit">Place order</button>
        </form>
    </section>

    <aside class="summary-card">
        <h3>Your order</h3>
        <ul>
            <?php foreach ($items as $item): ?>
                <li>
                    <span><?= e($item['name']); ?> x <?= (int) $item['quantity']; ?></span>
                    <span><?= e(format_currency((float) $item['line_total'])); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="summary-total">
            <span>Total</span>
            <span><?= e(format_currency($subtotal)); ?></span>
        </div>

        <p class="muted">Order status starts as Pending and can be updated by the admin dashboard to Shipped or Delivered.</p>
    </aside>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
