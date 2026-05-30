<?php
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbname = 'cafeflow_db';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database created or checked successfully.\n";
    
    // Connect to database
    $pdo->exec("USE `$dbname`");
    
    // Drop tables if exist in correct order (child tables first)
    $pdo->exec("DROP TABLE IF EXISTS `audit_logs`");
    $pdo->exec("DROP TABLE IF EXISTS `order_items`");
    $pdo->exec("DROP TABLE IF EXISTS `orders`");
    $pdo->exec("DROP TABLE IF EXISTS `products`");
    $pdo->exec("DROP TABLE IF EXISTS `users`");
    
    echo "Existing tables dropped.\n";
    
    // 1. Users Table
    $pdo->exec("CREATE TABLE `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "Table 'users' created.\n";
    
    // 2. Products Table
    $pdo->exec("CREATE TABLE `products` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `category` VARCHAR(50) NOT NULL,
        `price` DECIMAL(10, 2) NOT NULL,
        `is_available` BOOLEAN DEFAULT TRUE,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "Table 'products' created.\n";
    
    // 3. Orders Table
    $pdo->exec("CREATE TABLE `orders` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `total_price` DECIMAL(10, 2) NOT NULL,
        `status` ENUM('pending', 'preparing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "Table 'orders' created.\n";
    
    // 4. Order Items Table
    $pdo->exec("CREATE TABLE `order_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `order_id` INT NOT NULL,
        `product_id` INT NOT NULL,
        `quantity` INT NOT NULL,
        `price_at_order` DECIMAL(10, 2) NOT NULL,
        FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "Table 'order_items' created.\n";
    
    // 5. Audit Logs Table
    $pdo->exec("CREATE TABLE `audit_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `action` VARCHAR(100) NOT NULL,
        `details` TEXT NOT NULL,
        `ip_address` VARCHAR(45) NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "Table 'audit_logs' created.\n";
    
    // --- SEEDING DATA ---
    
    // Seed Users (Passwords: admin123, customer123)
    $adminPasswordHash = password_hash('admin123', PASSWORD_DEFAULT);
    $customerPasswordHash = password_hash('customer123', PASSWORD_DEFAULT);
    
    $userStmt = $pdo->prepare("INSERT INTO `users` (`username`, `password`, `role`) VALUES (:username, :password, :role)");
    $userStmt->execute(['username' => 'admin', 'password' => $adminPasswordHash, 'role' => 'admin']);
    $userStmt->execute(['username' => 'customer', 'password' => $customerPasswordHash, 'role' => 'customer']);
    echo "Default users seeded (admin/admin123 and customer/customer123).\n";
    
    // Seed Products
    $products = [
        ['Espresso', 'Kahveler', 70.00],
        ['Latte', 'Kahveler', 85.00],
        ['Flat White', 'Kahveler', 90.00],
        ['San Sebastian Cheesecake', 'Tatlılar', 130.00],
        ['Tiramisu', 'Tatlılar', 120.00],
        ['Kruvasan', 'Yiyecekler', 75.00],
        ['Avokadolu Tost', 'Yiyecekler', 140.00]
    ];
    
    $prodStmt = $pdo->prepare("INSERT INTO `products` (`name`, `category`, `price`) VALUES (:name, :category, :price)");
    foreach ($products as $p) {
        $prodStmt->execute(['name' => $p[0], 'category' => $p[1], 'price' => $p[2]]);
    }
    echo "Initial products seeded successfully.\n";
    
} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage() . "\n");
}
?>
