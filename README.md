# SmartShop

SmartShop is a responsive full-stack eCommerce starter built with HTML, CSS, JavaScript, PHP, and MySQL. It includes customer browsing, authentication, AJAX cart updates, checkout, order history, and an admin dashboard for managing products, users, and order statuses.

## Features

- Customer registration, login, logout, and session-based authentication
- Password hashing with `password_hash()` and verification with `password_verify()`
- Product catalog with category filters and live search suggestions
- AJAX-powered cart updates with quantity changes and item removal
- Checkout flow with billing form and simulated payment recording
- Order history for customers
- Admin dashboard with metrics, product CRUD, user role management, and order status updates
- PDO prepared statements, escaped output, and CSRF protection
- Responsive UI with modern cards, gradients, and mobile navigation

## Quick Start

1. Place the project inside your XAMPP `htdocs` folder.
2. Start Apache and MySQL from XAMPP.
3. Visit the project in your browser, for example:
   `http://localhost/2026-04-20-we-develop-this-project-advanced-full/`
4. The app will try to create the `smartshop` database automatically using the default MySQL credentials in [`includes/db.php`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/includes/db.php).
5. If automatic database creation is not allowed, create a database manually and import [`database.sql`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/database.sql).

## Default Database Settings

- Host: `127.0.0.1`
- Port: `3306`
- Database: `smartshop`
- User: `root`
- Password: empty

You can change these in [`includes/db.php`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/includes/db.php) or by setting:

- `SMARTSHOP_DB_HOST`
- `SMARTSHOP_DB_PORT`
- `SMARTSHOP_DB_NAME`
- `SMARTSHOP_DB_USER`
- `SMARTSHOP_DB_PASS`

## Demo Admin Account

- Email: `admin@smartshop.com`
- Password: `Admin@123`

The first request seeds this account automatically if the `users` table is empty.

## Main Pages

- Storefront: [`index.php`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/index.php)
- Product detail: [`product.php`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/product.php)
- Cart: [`cart.php`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/cart.php)
- Checkout: [`checkout.php`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/checkout.php)
- User orders: [`orders.php`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/orders.php)
- Admin dashboard: [`admin/dashboard.php`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/admin/dashboard.php)

## Suggested Manual Tests

- Register a new customer account
- Log in and add multiple products to the cart
- Update cart quantities and remove items
- Complete checkout and confirm the order appears in order history
- Log in as admin and update an order from `Pending` to `Shipped` or `Delivered`
- Create, edit, and delete a product from the admin panel
- Change a user's role from `user` to `admin`

## Notes

- Uploaded product images are saved in [`assets/images/uploads`](C:/Users/Tekele/Documents/Codex/2026-04-20-we-develop-this-project-advanced-full/assets/images/uploads).
- The cart is database-backed, so it persists per logged-in user.
- Payment is simulated only; there is no live gateway integration in this version.
