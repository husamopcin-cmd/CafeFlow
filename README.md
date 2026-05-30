# ☕ CafeFlow — Role-Based Cafe Ordering & Administrative Audit System

**CafeFlow** is a premium, full-stack Kafe Sipariş ve Yönetim Paneli built as a Single Page Application (SPA). 

It showcases critical architectural concepts for developer portfolios, including **RBAC (Role-Based Access Control)**, **Session-based state management**, **Atomic DB Transactions**, and a complete **Administrative Auditing & Logging System**.

---

## ✨ Core Features

*   **Role-Based Access Control (RBAC):** Restricts system operations based on roles (`customer`, `admin`, and `visitor`). Security validation checks are performed on both the client (JS navigation) and the backend (PHP session validation).
*   **Administrative Auditing (Log System):** Tracks all critical actions performed by admins (adding, modifying, or deleting products, and updating order statuses). Every action is logged in an `audit_logs` database table with the admin's user ID, details of changes, IP address, and timestamps.
*   **Atomic Database Transactions:** Uses PDO transactions (`beginTransaction`, `commit`, `rollBack`) to submit orders. This ensures that a database failure at any point prevents partial order insertions.
*   **Session-based Shopping Cart:** Keeps track of customer/visitor carts using PHP Session memory, reducing DB overhead.
*   **Premium Visual Vibe (UI/UX):** Deep, warm glassmorphic design language mimicking a high-end cyber cafe, utilizing custom layout grids, animations, slide-out drawers, and real-time toast alerts.

---

## 📂 Project Architecture

```text
├── api/
│   ├── auth.php           # Session auth handler (login, register, logout, status checks)
│   ├── menu.php           # Fetches active product listings for the customer menu
│   ├── cart.php           # Stores and manages shopping cart items inside session variables
│   ├── orders.php         # Customer checkout and admin status update handlers
│   ├── admin_products.php # Product CRUD panel API (Admin authenticated, logs actions)
│   └── admin_logs.php     # System security log logs API (Admin authenticated)
├── assets/
│   ├── css/
│   │   └── style.css      # Custom stylesheet implementing a warm glassmorphic aesthetic
│   └── js/
│       └── app.js         # Core SPA controller, AJAX state syncing, and drawer handlers
├── config/
│   └── db.php             # Core PDO connection setup
├── index.html             # Single Page Application main template
├── setup.php              # Automated database table creations and demo content seeding script
└── README.md              # Project documentation
```

---

## ⚙️ Installation & Setup

### 1. Requirements
*   PHP 8.x
*   MySQL Database Server (e.g. XAMPP, Laragon, or WampServer)

### 2. Database Setup
Ensure your local Apache and MySQL servers are running. Execute the automated setup script to check/create the database `cafeflow_db`, build the 5 tables with relationships, and seed users and menu products:
*   *Via CLI:* `php setup.php` (inside `CafeFlow` directory)
*   *Via Browser:* `http://localhost/CafeFlow/setup.php`

**Default Credentials for testing:**
*   **Admin Account:** Username: `admin`, Password: `admin123`
*   **Customer Account:** Username: `customer`, Password: `customer123`

### 3. Execution
Start a local PHP development web server in the `CafeFlow` folder:
```bash
php -S localhost:8000
```
Open your browser and navigate to `http://localhost:8000` to start testing CafeFlow.

---

## 📡 REST API Specifications

| Method | Endpoint | Access | Action |
| :--- | :--- | :--- | :--- |
| **POST** | `/api/auth.php?action=login` | Public | Initiates session login. |
| **POST** | `/api/auth.php?action=register` | Public | Registers a new customer account. |
| **GET** | `/api/auth.php?action=status` | Public | Evaluates user login status & role. |
| **GET** | `/api/menu.php` | Public | Retrieves active available product menu. |
| **GET** | `/api/cart.php` | Public | Fetches current user session cart items. |
| **POST** | `/api/orders.php` | Customer | Checks out the current cart to create a new order. |
| **GET** | `/api/orders.php` | User/Admin | Returns user's own orders (Customer) or all orders (Admin). |
| **PUT** | `/api/orders.php?id=X` | Admin | Updates order status (e.g., preparing, completed) and logs it. |
| **GET** | `/api/admin_products.php` | Admin | Retrieves all products for CRUD management. |
| **POST** | `/api/admin_products.php` | Admin | Creates a new product and registers audit log. |
| **PUT** | `/api/admin_products.php?id=X` | Admin | Edits product details and records audit log changes. |
| **DELETE** | `/api/admin_products.php?id=X` | Admin | Removes product from database and logs audit entry. |
| **GET** | `/api/admin_logs.php` | Admin | Displays complete system audit log timeline. |
