<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_login();

$orders = fetch_orders((int) current_user()['id']);
$pageTitle = 'Order History';
require_once __DIR__ . '/includes/header.php';
?>
<div class="section-head">
    <div>
        <h1 class="section-title">Order history</h1>
        <p class="section-copy">Customers can review previous orders, delivery status, and the products included in each purchase.</p>
    </div>
</div>

<?php if ($orders === []): ?>
    <div class="content-card empty-state">
        <strong>No orders yet.</strong>
        <p class="muted">Once you place a checkout order, it will appear here with its current fulfillment status.</p>
        <a class="btn btn-primary" href="<?= e(url('index.php#catalog')); ?>">Explore products</a>
    </div>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $order): ?>
            <article class="order-card">
                <div class="order-card-header">
                    <div>
                        <div class="status-row">
                            <span class="status <?= e(status_class((string) $order['status'])); ?>"><?= e($order['status']); ?></span>
                            <span class="tag"><?= e((string) $order['payment_method']); ?></span>
                        </div>
                        <h3>Order #<?= (int) $order['id']; ?></h3>
                        <div class="order-meta">
                            <span class="muted"><?= e(date('M d, Y h:i A', strtotime((string) $order['created_at']))); ?></span>
                            <span class="muted">Reference: <?= e($order['payment_reference']); ?></span>
                        </div>
                    </div>

                    <strong class="price"><?= e(format_currency((float) $order['total_price'])); ?></strong>
                </div>

                <ul class="order-items">
                    <?php foreach ($order['items'] as $item): ?>
                        <li>
                            <span><?= e($item['name']); ?> x <?= (int) $item['quantity']; ?></span>
                            <span><?= e(format_currency(((float) $item['price']) * (int) $item['quantity'])); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p class="muted">Ship to: <?= e($order['shipping_address']); ?></p>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
