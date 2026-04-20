<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$products = fetch_products([
    'search' => $search,
    'category' => $category,
]);
$featured = fetch_products(['limit' => 3]);
$categoryOptions = categories();
$productCount = (int) db()->query('SELECT COUNT(*) FROM products')->fetchColumn();
$orderCount = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$userCount = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();

$pageTitle = 'Modern eCommerce';
require_once __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-grid">
        <div class="hero-copy">
            <span class="pill">Responsive storefront + admin suite</span>
            <h1>Build a store people actually enjoy using.</h1>
            <p>SmartShop gives customers a polished way to browse, search, buy, and track orders while admins manage inventory, users, and fulfillment from one clean dashboard.</p>

            <div class="hero-actions">
                <a class="btn btn-secondary" href="#catalog">Shop the catalog</a>
                <a class="btn btn-outline" href="<?= e(url('admin/dashboard.php')); ?>">Open admin view</a>
            </div>

            <div class="hero-metrics">
                <div class="metric-card">
                    <strong><?= e((string) $productCount); ?>+</strong>
                    <span>Products ready to showcase</span>
                </div>
                <div class="metric-card">
                    <strong><?= e((string) $userCount); ?></strong>
                    <span>Registered users on the platform</span>
                </div>
                <div class="metric-card">
                    <strong><?= e((string) $orderCount); ?></strong>
                    <span>Orders processed through checkout</span>
                </div>
            </div>
        </div>

        <aside class="glass-card hero-panel">
            <span class="pill">Highlights</span>
            <h3 class="card-title">What ships in this starter</h3>
            <p class="section-copy">Secure authentication, product search and filtering, AJAX cart actions, simulated payments, order history, and a complete admin control room.</p>

            <div class="mini-grid">
                <div class="metric-card">
                    <strong>Secure</strong>
                    <span>Password hashing, CSRF protection, prepared statements, and escaped output.</span>
                </div>
                <div class="metric-card">
                    <strong>Scalable</strong>
                    <span>Shared helpers, clean file structure, and database-backed cart and order flows.</span>
                </div>
            </div>
        </aside>
    </div>
</section>

<section id="catalog">
    <div class="section-head">
        <div>
            <h2 class="section-title">Browse the catalog</h2>
            <p class="section-copy">Use the live search box, filter by category, and add items to the cart without leaving the page.</p>
        </div>
    </div>

    <div class="filters-card">
        <form class="filters-form" method="get" action="<?= e(url('index.php')); ?>">
            <div class="field search-shell">
                <label for="product-search">Search products</label>
                <input
                    id="product-search"
                    type="search"
                    name="q"
                    value="<?= e($search); ?>"
                    placeholder="Search by name, description, or category"
                    autocomplete="off"
                    data-live-search
                >
                <div class="search-suggestions" data-search-results></div>
            </div>

            <div class="field">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categoryOptions as $option): ?>
                        <option value="<?= e($option); ?>" <?= $category === $option ? 'selected' : ''; ?>><?= e($option); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn btn-primary" type="submit">Apply filters</button>
        </form>
    </div>

    <?php if ($products === []): ?>
        <div class="content-card empty-state">
            <strong>No products matched your search.</strong>
            <p class="muted">Try a different keyword or clear the category filter to see everything in the catalog.</p>
        </div>
    <?php else: ?>
        <div class="catalog-grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <a class="product-media" href="<?= e(url('product.php?id=' . (int) $product['id'])); ?>">
                        <img src="<?= e(url((string) ($product['image'] ?: 'assets/images/placeholder-product.svg'))); ?>" alt="<?= e($product['name']); ?>">
                    </a>

                    <div class="product-body">
                        <div class="product-top">
                            <div>
                                <div class="product-meta">
                                    <span class="tag"><?= e($product['category']); ?></span>
                                </div>
                                <h3><a href="<?= e(url('product.php?id=' . (int) $product['id'])); ?>"><?= e($product['name']); ?></a></h3>
                            </div>
                            <span class="price"><?= e(format_currency((float) $product['price'])); ?></span>
                        </div>

                        <p class="product-copy"><?= e(excerpt((string) $product['description'], 120)); ?></p>

                        <div class="product-actions">
                            <form method="post" action="<?= e(url('cart.php')); ?>" data-cart-form>
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id']; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button class="btn btn-primary" type="submit">Add to cart</button>
                            </form>
                            <a class="btn btn-outline" href="<?= e(url('product.php?id=' . (int) $product['id'])); ?>">View details</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="page-content">
    <div class="section-head">
        <div>
            <h2 class="section-title">Featured picks</h2>
            <p class="section-copy">A few starter products are seeded automatically so the storefront feels alive on first launch.</p>
        </div>
    </div>

    <div class="catalog-grid">
        <?php foreach ($featured as $product): ?>
            <article class="product-card">
                <a class="product-media" href="<?= e(url('product.php?id=' . (int) $product['id'])); ?>">
                    <img src="<?= e(url((string) ($product['image'] ?: 'assets/images/placeholder-product.svg'))); ?>" alt="<?= e($product['name']); ?>">
                </a>
                <div class="product-body">
                    <div class="product-top">
                        <div>
                            <span class="tag"><?= e($product['category']); ?></span>
                            <h3><?= e($product['name']); ?></h3>
                        </div>
                        <span class="price"><?= e(format_currency((float) $product['price'])); ?></span>
                    </div>
                    <p class="product-copy"><?= e(excerpt((string) $product['description'], 105)); ?></p>
                    <div class="inline-actions">
                        <a class="btn btn-outline" href="<?= e(url('product.php?id=' . (int) $product['id'])); ?>">See more</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
