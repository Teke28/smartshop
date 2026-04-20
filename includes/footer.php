<?php
declare(strict_types=1);
?>
        </main>

        <footer class="site-footer">
            <div class="container footer-grid">
                <div>
                    <p class="footer-title">SmartShop</p>
                    <p class="footer-copy">A modern and responsive eCommerce starter with storefront, checkout, and admin workflows.</p>
                </div>
                <div>
                    <p class="footer-title">Explore</p>
                    <a href="<?= e(url('index.php#catalog')); ?>">Browse products</a>
                    <a href="<?= e(url('cart.php')); ?>">Cart</a>
                    <a href="<?= e(url('checkout.php')); ?>">Checkout</a>
                </div>
                <div>
                    <p class="footer-title">Admin Demo</p>
                    <span class="footer-copy">Email: example@smartshop.com</span>
                    <span class="footer-copy">Password: example@123</span>
                </div>
            </div>
        </footer>
    </div>

    <div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="true"></div>
    <script src="<?= e(url('assets/js/app.js')); ?>"></script>
</body>
</html>
