<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_admin();

if (is_post()) {
    verify_csrf();

    $orderId = (int) ($_POST['order_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? 'Pending');

    if (in_array($status, allowed_order_statuses(), true)) {
        $statement = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $statement->execute([$status, $orderId]);
        flash('success', 'Order status updated.');
    } else {
        flash('error', 'Invalid order status supplied.');
    }

    redirect('admin/orders.php');
}

$orders = fetch_orders();
$pageTitle = 'Manage Orders';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="admin-tabs">
    <a href="<?= e(url('admin/dashboard.php')); ?>">Dashboard</a>
    <a href="<?= e(url('admin/products.php')); ?>">Products</a>
    <a class="active" href="<?= e(url('admin/orders.php')); ?>">Orders</a>
    <a href="<?= e(url('admin/users.php')); ?>">Users</a>
</div>

<div class="section-head">
    <div>
        <h1 class="section-title">Order management</h1>
        <p class="section-copy">Review incoming orders, inspect purchased items, and update delivery progress.</p>
    </div>
</div>

<?php if ($orders === []): ?>
    <div class="content-card empty-state">
        <strong>No orders yet.</strong>
        <p class="muted">As soon as a customer completes checkout, the order will appear here for processing.</p>
    </div>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $order): ?>
            <article class="order-card">
                <div class="order-card-header">
                    <div>
                        <div class="status-row">
                            <span class="status <?= e(status_class((string) $order['status'])); ?>"><?= e($order['status']); ?></span>
                            <span class="tag"><?= e($order['payment_method']); ?></span>
                        </div>
                        <h3>Order #<?= (int) $order['id']; ?></h3>
                        <div class="order-meta">
                            <span class="muted"><?= e($order['user_name']); ?> (<?= e($order['user_email']); ?>)</span>
                            <span class="muted"><?= e(date('M d, Y h:i A', strtotime((string) $order['created_at']))); ?></span>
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
                <p class="muted">Payment reference: <?= e($order['payment_reference']); ?></p>

                <form method="post" action="<?= e(url('admin/orders.php')); ?>" class="inline-actions">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="order_id" value="<?= (int) $order['id']; ?>">
                    <div class="field">
                        <label for="status-<?= (int) $order['id']; ?>">Status</label>
                        <select id="status-<?= (int) $order['id']; ?>" name="status">
                            <?php foreach (allowed_order_statuses() as $status): ?>
                                <option value="<?= e($status); ?>" <?= $status === $order['status'] ? 'selected' : ''; ?>><?= e($status); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-primary btn-small" type="submit">Update status</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
