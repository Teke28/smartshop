<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$productId = (int) ($_GET['id'] ?? 0);
$product = find_product($productId);

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="content-card empty-state">
        <strong>The product you requested could not be found.</strong>
        <p class="muted">It may have been removed or the link is no longer valid.</p>
        <a class="btn btn-primary" href="<?= e(url('index.php')); ?>">Return to catalog</a>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$relatedProducts = array_values(array_filter(
    fetch_products(['category' => $product['category']]),
    static fn (array $item): bool => (int) $item['id'] !== (int) $product['id']
));
$relatedProducts = array_slice($relatedProducts, 0, 3);

$pageTitle = (string) $product['name'];
require_once __DIR__ . '/includes/header.php';
?>
<section class="product-layout">
    <div class="content-card">
        <div class="product-media">
            <img src="<?= e(url((string) ($product['image'] ?: 'assets/images/placeholder-product.svg'))); ?>" alt="<?= e($product['name']); ?>">
        </div>
    </div>

    <aside class="detail-panel detail-copy">
        <span class="tag"><?= e($product['category']); ?></span>
        <h1><?= e($product['name']); ?></h1>
        <p><?= e((string) $product['description']); ?></p>
        <p class="price"><?= e(format_currency((float) $product['price'])); ?></p>

        <div class="detail-stats">
            <div>
                <strong><?= e((string) $product['stock']); ?> in stock</strong>
                <span class="muted">Inventory is visible to admins and reflected in the product editor.</span>
            </div>
            <div>
                <strong>Secure checkout</strong>
                <span class="muted">Passwords are hashed and every form is protected against CSRF.</span>
            </div>
            <div>
                <strong>Responsive UI</strong>
                <span class="muted">The layout adapts cleanly across desktop, tablet, and mobile screens.</span>
            </div>
        </div>

        <div class="product-actions">
            <form method="post" action="<?= e(url('cart.php')); ?>" data-cart-form>
                <?= csrf_field(); ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int) $product['id']; ?>">
                <input type="hidden" name="quantity" value="1">
                <button class="btn btn-primary" type="submit">Add to cart</button>
            </form>
            <a class="btn btn-outline" href="<?= e(url('checkout.php')); ?>">Go to checkout</a>
        </div>
    </aside>
</section>

<section>
    <div class="section-head">
        <div>
            <h2 class="section-title">You may also like</h2>
            <p class="section-copy">Related products from the same category keep the shopping flow moving.</p>
        </div>
    </div>

    <?php if ($relatedProducts === []): ?>
        <div class="content-card empty-state">
            <strong>No related products yet.</strong>
            <p class="muted">Add more items in this category from the admin dashboard to populate this section.</p>
        </div>
    <?php else: ?>
        <div class="catalog-grid">
            <?php foreach ($relatedProducts as $related): ?>
                <article class="product-card">
                    <a class="product-media" href="<?= e(url('product.php?id=' . (int) $related['id'])); ?>">
                        <img src="<?= e(url((string) ($related['image'] ?: 'assets/images/placeholder-product.svg'))); ?>" alt="<?= e($related['name']); ?>">
                    </a>
                    <div class="product-body">
                        <div class="product-top">
                            <div>
                                <span class="tag"><?= e($related['category']); ?></span>
                                <h3><?= e($related['name']); ?></h3>
                            </div>
                            <span class="price"><?= e(format_currency((float) $related['price'])); ?></span>
                        </div>
                        <p class="product-copy"><?= e(excerpt((string) $related['description'])); ?></p>
                        <a class="btn btn-outline" href="<?= e(url('product.php?id=' . (int) $related['id'])); ?>">Open product</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
