<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_admin();

if (is_post()) {
    verify_csrf();

    $userId = (int) ($_POST['user_id'] ?? 0);
    $role = (string) ($_POST['role'] ?? 'user');
    $currentUser = current_user();

    if (!in_array($role, ['admin', 'user'], true)) {
        flash('error', 'Invalid role selected.');
    } elseif ($userId === (int) $currentUser['id'] && $role !== 'admin') {
        flash('error', 'You cannot remove your own admin access from this screen.');
    } else {
        $statement = db()->prepare('UPDATE users SET role = ? WHERE id = ?');
        $statement->execute([$role, $userId]);
        flash('success', 'User role updated.');
    }

    redirect('admin/users.php');
}

$users = db()->query(
    <<<SQL
    SELECT
        users.*,
        (SELECT COUNT(*) FROM orders WHERE orders.user_id = users.id) AS order_count,
        (SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE cart.user_id = users.id) AS cart_items
    FROM users
    ORDER BY users.created_at DESC
    SQL
)->fetchAll();

$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="admin-tabs">
    <a href="<?= e(url('admin/dashboard.php')); ?>">Dashboard</a>
    <a href="<?= e(url('admin/products.php')); ?>">Products</a>
    <a href="<?= e(url('admin/orders.php')); ?>">Orders</a>
    <a class="active" href="<?= e(url('admin/users.php')); ?>">Users</a>
</div>

<div class="section-head">
    <div>
        <h1 class="section-title">User management</h1>
        <p class="section-copy">Review registered accounts, see activity at a glance, and assign admin privileges when needed.</p>
    </div>
</div>

<div class="table-shell">
    <table>
        <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Orders</th>
            <th>Cart Items</th>
            <th>Joined</th>
            <th>Action</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= e($user['name']); ?></td>
                <td><?= e($user['email']); ?></td>
                <td><span class="tag"><?= e($user['role']); ?></span></td>
                <td><?= (int) $user['order_count']; ?></td>
                <td><?= (int) $user['cart_items']; ?></td>
                <td><?= e(date('M d, Y', strtotime((string) $user['created_at']))); ?></td>
                <td>
                    <form method="post" action="<?= e(url('admin/users.php')); ?>" class="inline-actions">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="user_id" value="<?= (int) $user['id']; ?>">
                        <select name="role">
                            <option value="user" <?= $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                        <button class="btn btn-outline btn-small" type="submit">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
