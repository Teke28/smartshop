# 🛒 SmartShop

SmartShop is a **responsive full-stack eCommerce web application** built using **HTML, CSS, JavaScript, PHP, and MySQL**. It simulates a real-world online shopping platform with user authentication, dynamic cart functionality, order processing, and an admin dashboard.

---

## 🚀 Features

### 👤 Customer Features

* User registration, login, and logout
* Secure authentication using sessions
* Browse products with category filtering
* Live search suggestions
* Add to cart (AJAX-based)
* Update cart quantities and remove items
* Checkout with simulated payment
* View order history

---

### 🛠️ Admin Features

* Admin dashboard with system metrics
* Product management (Create, Read, Update, Delete)
* User role management
* Order status updates (Pending → Shipped → Delivered)

---

## 🔒 Security Features

* Password hashing using `password_hash()`
* Secure login with `password_verify()`
* PDO prepared statements (SQL Injection protection)
* CSRF protection
* Escaped output (XSS prevention)

---

## 🧰 Tech Stack

* **Frontend:** HTML5, CSS3, JavaScript
* **Backend:** PHP
* **Database:** MySQL
* **Server:** WAMP / XAMPP

---

## 📁 Project Structure

* `admin/` – Admin dashboard and management tools
* `api/` – Backend API endpoints
* `assets/` – CSS, JavaScript, and images
* `includes/` – Shared PHP files (DB, auth, functions)

---

## ⚙️ Setup Instructions

1. Clone the repository:

   ```bash
   git clone https://github.com/Teke28/smartshop.git
   ```

2. Move project to your server folder:

   * WAMP → `www`
   * XAMPP → `htdocs`

3. Start Apache and MySQL

4. Open in browser:

   ```
   http://localhost/smartshop/
   ```

5. Setup database:

   * Import `database.sql` manually
     OR
   * Let the app auto-create it (if enabled in `includes/db.php`)

---

## 🗄️ Default Database Settings

* Host: `127.0.0.1`
* Port: `3306`
* Database: `smartshop`
* User: `root`
* Password: *(empty)*

---

## 👨‍💼 Demo Admin Account

* Email: `admin@smartshop.com`
* Password: `Admin@123`

---

## 📄 Main Pages

* Home → `index.php`
* Product → `product.php`
* Cart → `cart.php`
* Checkout → `checkout.php`
* Orders → `orders.php`
* Admin → `admin/dashboard.php`

---

## 🧪 Suggested Testing

* Register a new user
* Add products to cart
* Update/remove items
* Complete checkout
* Verify order history
* Login as admin and manage products/orders

---

## 📌 Notes

* Uploaded images are stored in:

  ```
  assets/images/uploads/
  ```
* Cart is database-based (persistent per user)
* Payment is simulated (no real gateway integration yet)

---

## 🚀 Future Improvements

* Real payment gateway integration
* REST API version
* React / Vue frontend
* Advanced analytics dashboard
* Performance optimization

---

## 👨‍💻 Author

**Tekele Tesfeye**
Computer Science Student | Full-Stack Developer
