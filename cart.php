<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();
$userId = (int) $user['id'];

if (is_post()) {
    verify_csrf();

    $action = (string) ($_POST['action'] ?? '');
    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 1);

    try {
        if ($action === 'add') {
            add_to_cart($userId, $productId, $quantity);
            flash('success', 'Product added to your cart.');
        } elseif ($action === 'update') {
            update_cart_quantity($userId, $productId, $quantity);
            flash('success', 'Cart quantity updated.');
        } elseif ($action === 'remove') {
            remove_from_cart($userId, $productId);
            flash('success', 'Item removed from your cart.');
        }
    } catch (Throwable $throwable) {
        flash('error', $throwable->getMessage());
    }

    redirect('cart.php');
}

$items = cart_items($userId);
$subtotal = cart_subtotal($userId);
$pageTitle = 'Your Cart';
require_once __DIR__ . '/includes/header.php';
?>
<div class="section-head">
    <div>
        <h1 class="section-title">Your cart</h1>
        <p class="section-copy">Adjust quantities, remove products, and continue to the simulated checkout flow.</p>
    </div>
</div>

<?php if ($items === []): ?>
    <div class="content-card empty-state">
        <strong>Your cart is empty.</strong>
        <p class="muted">Browse the catalog and add products to start building your order.</p>
        <a class="btn btn-primary" href="<?= e(url('index.php#catalog')); ?>">Start shopping</a>
    </div>
<?php else: ?>
    <div class="cart-grid">
        <section class="content-card">
            <?php foreach ($items as $item): ?>
                <article class="cart-item" data-cart-row>
                    <div class="cart-thumb">
                        <img src="<?= e(url((string) ($item['image'] ?: 'assets/images/placeholder-product.svg'))); ?>" alt="<?= e($item['name']); ?>">
                    </div>

                    <div class="cart-body">
                        <div class="cart-row">
                            <div>
                                <span class="tag"><?= e($item['category']); ?></span>
                                <h3><?= e($item['name']); ?></h3>
                            </div>
                            <strong class="price" data-line-total><?= e(format_currency((float) $item['line_total'])); ?></strong>
                        </div>

                        <p class="muted"><?= e(excerpt((string) $item['description'], 130)); ?></p>

                        <div class="cart-controls">
                            <form method="post" action="<?= e(url('cart.php')); ?>" data-cart-form data-cart-page-form>
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id']; ?>">
                                <div class="field-inline">
                                    <label for="qty-<?= (int) $item['product_id']; ?>">Qty</label>
                                    <input
                                        id="qty-<?= (int) $item['product_id']; ?>"
                                        type="number"
                                        min="1"
                                        name="quantity"
                                        value="<?= (int) $item['quantity']; ?>"
                                        data-cart-quantity
                                    >
                                </div>
                            </form>

                            <form method="post" action="<?= e(url('cart.php')); ?>" data-cart-form data-cart-page-form>
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id']; ?>">
                                <button class="btn btn-outline btn-small" type="submit">Remove</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <aside class="summary-card">
            <h3>Order summary</h3>
            <ul>
                <?php foreach ($items as $item): ?>
                    <li>
                        <span><?= e($item['name']); ?> x <?= (int) $item['quantity']; ?></span>
                        <span><?= e(format_currency((float) $item['line_total'])); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="summary-total">
                <span>Subtotal</span>
                <span data-cart-subtotal><?= e(format_currency($subtotal)); ?></span>
            </div>

            <p class="muted">Taxes and delivery are omitted in this simulation so you can focus on the core order flow.</p>
            <a class="btn btn-primary" href="<?= e(url('checkout.php')); ?>">Proceed to checkout</a>
        </aside>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
