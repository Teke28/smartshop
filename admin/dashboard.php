<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_admin();

$stats = [
    'products' => (int) db()->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'users' => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'orders' => (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'revenue' => (float) db()->query('SELECT COALESCE(SUM(total_price), 0) FROM orders')->fetchColumn(),
    'pending' => (int) db()->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn(),
];
$recentOrders = array_slice(fetch_orders(), 0, 6);
$recentUsers = db()->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 6')->fetchAll();
$categoryMix = db()->query('SELECT category, COUNT(*) AS total FROM products GROUP BY category ORDER BY total DESC LIMIT 5')->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="admin-tabs">
    <a class="active" href="<?= e(url('admin/dashboard.php')); ?>">Dashboard</a>
    <a href="<?= e(url('admin/products.php')); ?>">Products</a>
    <a href="<?= e(url('admin/orders.php')); ?>">Orders</a>
    <a href="<?= e(url('admin/users.php')); ?>">Users</a>
</div>

<div class="section-head">
    <div>
        <h1 class="section-title">Admin dashboard</h1>
        <p class="section-copy">Track the health of the store, check fulfillment activity, and jump into the core management screens.</p>
    </div>
</div>

<div class="stats-grid">
    <article class="stat-card">
        <span>Products</span>
        <strong><?= e((string) $stats['products']); ?></strong>
        <p class="muted">Catalog entries available for shoppers.</p>
    </article>
    <article class="stat-card">
        <span>Users</span>
        <strong><?= e((string) $stats['users']); ?></strong>
        <p class="muted">Registered customers plus admins.</p>
    </article>
    <article class="stat-card">
        <span>Orders</span>
        <strong><?= e((string) $stats['orders']); ?></strong>
        <p class="muted">Completed checkout records stored in MySQL.</p>
    </article>
    <article class="stat-card">
        <span>Revenue</span>
        <strong><?= e(format_currency($stats['revenue'])); ?></strong>
        <p class="muted">Simulated order value captured so far.</p>
    </article>
    <article class="stat-card">
        <span>Pending shipments</span>
        <strong><?= e((string) $stats['pending']); ?></strong>
        <p class="muted">Orders waiting on a status update.</p>
    </article>
</div>

<div class="dashboard-grid">
    <section class="admin-shell">
        <h2>Recent orders</h2>
        <p class="helper-text">Use this snapshot to spot new purchases before moving into the full orders view.</p>

        <?php if ($recentOrders === []): ?>
            <p class="muted">No orders have been placed yet.</p>
        <?php else: ?>
            <div class="order-list">
                <?php foreach ($recentOrders as $order): ?>
                    <article class="order-card">
                        <div class="order-card-header">
                            <div>
                                <span class="status <?= e(status_class((string) $order['status'])); ?>"><?= e($order['status']); ?></span>
                                <h3>Order #<?= (int) $order['id']; ?></h3>
                                <div class="order-meta">
                                    <span class="muted"><?= e($order['user_name']); ?></span>
                                    <span class="muted"><?= e(date('M d, Y h:i A', strtotime((string) $order['created_at']))); ?></span>
                                </div>
                            </div>
                            <strong class="price"><?= e(format_currency((float) $order['total_price'])); ?></strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-shell">
        <h2>Store insights</h2>
        <p class="helper-text">A lightweight analytics view gives admins quick context without needing external tooling.</p>

        <div class="insights-grid">
            <article class="insight-card">
                <h3 class="card-title">Top categories</h3>
                <?php if ($categoryMix === []): ?>
                    <p class="muted">Add products to start seeing category trends.</p>
                <?php else: ?>
                    <ul class="order-items">
                        <?php foreach ($categoryMix as $category): ?>
                            <li>
                                <span><?= e($category['category']); ?></span>
                                <span><?= (int) $category['total']; ?> items</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>

            <article class="insight-card">
                <h3 class="card-title">Newest users</h3>
                <?php if ($recentUsers === []): ?>
                    <p class="muted">No registered users yet.</p>
                <?php else: ?>
                    <ul class="order-items">
                        <?php foreach ($recentUsers as $user): ?>
                            <li>
                                <span><?= e($user['name']); ?></span>
                                <span><?= e($user['role']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
