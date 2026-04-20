<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_admin();

$editProduct = null;
$formError = null;

if (isset($_GET['edit'])) {
    $editProduct = find_product((int) $_GET['edit']);
}

if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $productId = (int) ($_POST['product_id'] ?? 0);
            $payload = [
                'name' => trim((string) ($_POST['name'] ?? '')),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'price' => (float) ($_POST['price'] ?? 0),
                'category' => trim((string) ($_POST['category'] ?? '')),
                'stock' => max(0, (int) ($_POST['stock'] ?? 0)),
                'image' => handle_product_image_upload('image', trim((string) ($_POST['current_image'] ?? ''))),
            ];

            if ($payload['name'] === '' || $payload['description'] === '' || $payload['category'] === '') {
                throw new RuntimeException('Name, description, and category are required.');
            }

            if ($payload['price'] <= 0) {
                throw new RuntimeException('Price must be greater than zero.');
            }

            if ($productId > 0) {
                $statement = db()->prepare(
                    'UPDATE products SET name = ?, description = ?, price = ?, image = ?, category = ?, stock = ? WHERE id = ?'
                );
                $statement->execute([
                    $payload['name'],
                    $payload['description'],
                    $payload['price'],
                    $payload['image'],
                    $payload['category'],
                    $payload['stock'],
                    $productId,
                ]);
                flash('success', 'Product updated successfully.');
            } else {
                $statement = db()->prepare(
                    'INSERT INTO products (name, description, price, image, category, stock) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([
                    $payload['name'],
                    $payload['description'],
                    $payload['price'],
                    $payload['image'],
                    $payload['category'],
                    $payload['stock'],
                ]);
                flash('success', 'Product created successfully.');
            }

            redirect('admin/products.php');
        }

        if ($action === 'delete') {
            $productId = (int) ($_POST['product_id'] ?? 0);
            $statement = db()->prepare('DELETE FROM products WHERE id = ?');
            $statement->execute([$productId]);
            flash('success', 'Product deleted successfully.');
            redirect('admin/products.php');
        }
    } catch (Throwable $throwable) {
        $formError = $throwable->getMessage();
        $editProduct = [
            'id' => (int) ($_POST['product_id'] ?? 0),
            'name' => (string) ($_POST['name'] ?? ''),
            'description' => (string) ($_POST['description'] ?? ''),
            'price' => (float) ($_POST['price'] ?? 0),
            'category' => (string) ($_POST['category'] ?? ''),
            'stock' => (int) ($_POST['stock'] ?? 0),
            'image' => (string) ($_POST['current_image'] ?? 'assets/images/placeholder-product.svg'),
        ];
    }
}

$formProduct = $editProduct ?: [
    'id' => 0,
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => '',
    'stock' => 20,
    'image' => 'assets/images/placeholder-product.svg',
];
$products = fetch_products();

$pageTitle = 'Manage Products';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="admin-tabs">
    <a href="<?= e(url('admin/dashboard.php')); ?>">Dashboard</a>
    <a class="active" href="<?= e(url('admin/products.php')); ?>">Products</a>
    <a href="<?= e(url('admin/orders.php')); ?>">Orders</a>
    <a href="<?= e(url('admin/users.php')); ?>">Users</a>
</div>

<div class="section-head">
    <div>
        <h1 class="section-title">Product management</h1>
        <p class="section-copy">Create, edit, and remove catalog items. Uploaded images are stored locally in the assets folder.</p>
    </div>
</div>

<?php if ($formError): ?>
    <div class="alert alert-error">
        <span><?= e($formError); ?></span>
    </div>
<?php endif; ?>

<div class="admin-grid">
    <section class="admin-shell">
        <h2><?= (int) $formProduct['id'] > 0 ? 'Edit product' : 'Add product'; ?></h2>
        <p class="helper-text">Use the form to manage the storefront catalog.</p>

        <form method="post" action="<?= e(url('admin/products.php')); ?>" enctype="multipart/form-data">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="product_id" value="<?= (int) $formProduct['id']; ?>">
            <input type="hidden" name="current_image" value="<?= e($formProduct['image']); ?>">

            <div class="field">
                <label for="name">Product name</label>
                <input id="name" name="name" value="<?= e($formProduct['name']); ?>" required>
            </div>

            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5" required><?= e($formProduct['description']); ?></textarea>
            </div>

            <div class="field">
                <label for="price">Price</label>
                <input id="price" type="number" step="0.01" min="0.01" name="price" value="<?= e((string) $formProduct['price']); ?>" required>
            </div>

            <div class="field">
                <label for="category">Category</label>
                <input id="category" name="category" value="<?= e($formProduct['category']); ?>" required>
            </div>

            <div class="field">
                <label for="stock">Stock</label>
                <input id="stock" type="number" min="0" name="stock" value="<?= e((string) $formProduct['stock']); ?>" required>
            </div>

            <div class="field">
                <label for="image">Product image</label>
                <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.svg">
            </div>

            <button class="btn btn-primary" type="submit"><?= (int) $formProduct['id'] > 0 ? 'Update product' : 'Create product'; ?></button>
        </form>
    </section>

    <section class="admin-shell">
        <h2>Catalog list</h2>
        <p class="helper-text">All product records are stored in MySQL and shown here for quick administration.</p>

        <?php if ($products === []): ?>
            <p class="muted">No products found.</p>
        <?php else: ?>
            <div class="table-shell">
                <table>
                    <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <strong><?= e($product['name']); ?></strong><br>
                                <span class="muted"><?= e(excerpt((string) $product['description'], 70)); ?></span>
                            </td>
                            <td><?= e($product['category']); ?></td>
                            <td><?= e(format_currency((float) $product['price'])); ?></td>
                            <td><?= (int) $product['stock']; ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-outline btn-small" href="<?= e(url('admin/products.php?edit=' . (int) $product['id'])); ?>">Edit</a>
                                    <form method="post" action="<?= e(url('admin/products.php')); ?>">
                                        <?= csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?= (int) $product['id']; ?>">
                                        <button class="btn btn-ghost btn-small" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
