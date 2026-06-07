<?php
$host = "localhost";
$username = "root";
$password = "";
$dbname = "cekgadget_db";
$ports = [3306, 3307];
$pdo = null;
$success_port = 3306;

foreach ($ports as $port) {
    try {
        $pdo = new PDO("mysql:host=$host;port=$port", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $success_port = $port;
        break;
    } catch (PDOException $e) {
        continue;
    }
}

if (!$pdo) {
    die("Koneksi Database Gagal: Tidak dapat terhubung ke MySQL pada port 3306 maupun 3307.");
}

try {
    // 2. Buat database jika belum ada
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // 3. Hubungkan ke database yang baru dibuat / yang sudah ada
    $pdo = new PDO("mysql:host=$host;port=$success_port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 4. Buat tabel users jika belum ada
    $sql_users = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $pdo->exec($sql_users);

    // 5. Buat tabel products jika belum ada
    $sql_products = "CREATE TABLE IF NOT EXISTS `products` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `series` VARCHAR(50) NOT NULL,
        `storage` VARCHAR(20) NOT NULL,
        `color` VARCHAR(50) NOT NULL,
        `condition_status` VARCHAR(50) NOT NULL,
        `price_numeric` INT NOT NULL,
        `price` VARCHAR(50) NOT NULL,
        `image` VARCHAR(255) NOT NULL,
        `badge` VARCHAR(20) DEFAULT NULL,
        `stock` INT DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $pdo->exec($sql_products);

    // 6. Buat tabel gadget_submissions jika belum ada
    $sql_submissions = "CREATE TABLE IF NOT EXISTS `gadget_submissions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `gadget_name` VARCHAR(100) NOT NULL,
        `series` VARCHAR(50) NOT NULL,
        `storage` VARCHAR(20) NOT NULL,
        `color` VARCHAR(50) NOT NULL,
        `condition_status` VARCHAR(50) NOT NULL,
        `accessories` VARCHAR(255) NOT NULL,
        `expected_price` INT NOT NULL,
        `description` TEXT DEFAULT NULL,
        `photo` VARCHAR(255) DEFAULT NULL,
        `status` VARCHAR(50) DEFAULT 'Pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $pdo->exec($sql_submissions);

    // 7. Seed data produk jika tabel products masih kosong
    $check_stmt = $pdo->query("SELECT COUNT(*) FROM `products`");
    $count = $check_stmt->fetchColumn();
    if ($count == 0) {
        $seed_products = [
            [
                'name' => 'iPhone 16 Pro Max - 256GB',
                'series' => 'iPhone 16 Series',
                'storage' => '256GB',
                'color' => 'Desert Titanium',
                'condition_status' => 'Bekas (Like New)',
                'price_numeric' => 20000000,
                'price' => 'Rp 20.000.000',
                'image' => 'https://images.unsplash.com/photo-1533228100845-08145b01de14?auto=format&fit=crop&w=600&q=80',
                'badge' => 'New',
                'stock' => 3
            ],
            [
                'name' => 'iPhone 15 Pro Max - 512GB',
                'series' => 'iPhone 15 Series',
                'storage' => '512GB',
                'color' => 'Natural Titanium',
                'condition_status' => 'Baru (BNIB)',
                'price_numeric' => 19999000,
                'price' => 'Rp 19.999.000',
                'image' => 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?auto=format&fit=crop&w=600&q=80',
                'badge' => 'Hot',
                'stock' => 5
            ],
            [
                'name' => 'iPhone 14 Pro Max - 256GB',
                'series' => 'iPhone 14 Series',
                'storage' => '256GB',
                'color' => 'Deep Purple',
                'condition_status' => 'Bekas (Mulus 99%)',
                'price_numeric' => 17500000,
                'price' => 'Rp 17.500.000',
                'image' => 'https://images.unsplash.com/photo-1592899677974-c46414c75f0a?auto=format&fit=crop&w=600&q=80',
                'badge' => 'Hot',
                'stock' => 2
            ],
            [
                'name' => 'iPhone 15 Pro - 128GB',
                'series' => 'iPhone 15 Series',
                'storage' => '128GB',
                'color' => 'Blue Titanium',
                'condition_status' => 'Bekas (Mulus 95%)',
                'price_numeric' => 15500000,
                'price' => 'Rp 15.500.000',
                'image' => 'https://images.unsplash.com/photo-1605787020600-b9ebd5df1d07?auto=format&fit=crop&w=600&q=80',
                'badge' => 'Best Buy',
                'stock' => 4
            ],
            [
                'name' => 'iPhone 14 Plus - 128GB',
                'series' => 'iPhone 14 Series',
                'storage' => '128GB',
                'color' => 'Starlight',
                'condition_status' => 'Bekas (Mulus 97%)',
                'price_numeric' => 12800000,
                'price' => 'Rp 12.800.000',
                'image' => 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?auto=format&fit=crop&w=600&q=80',
                'badge' => null,
                'stock' => 1
            ],
            [
                'name' => 'iPhone 13 Pro Max - 256GB',
                'series' => 'iPhone 13 Series',
                'storage' => '256GB',
                'color' => 'Sierra Blue',
                'condition_status' => 'Bekas (Mulus 98%)',
                'price_numeric' => 12500000,
                'price' => 'Rp 12.500.000',
                'image' => 'https://images.unsplash.com/photo-1523206489230-c012c64b2b48?auto=format&fit=crop&w=600&q=80',
                'badge' => 'Promo',
                'stock' => 3
            ],
            [
                'name' => 'iPhone 13 - 128GB',
                'series' => 'iPhone 13 Series',
                'storage' => '128GB',
                'color' => 'Pink',
                'condition_status' => 'Bekas (Mulus 96%)',
                'price_numeric' => 9500000,
                'price' => 'Rp 9.500.000',
                'image' => 'https://images.unsplash.com/photo-1580910051074-3eb694886505?auto=format&fit=crop&w=600&q=80',
                'badge' => null,
                'stock' => 6
            ],
            [
                'name' => 'iPhone 14 - 128GB',
                'series' => 'iPhone 14 Series',
                'storage' => '128GB',
                'color' => 'Midnight',
                'condition_status' => 'Bekas (Mulus 99%)',
                'price_numeric' => 11000000,
                'price' => 'Rp 11.000.000',
                'image' => 'https://images.unsplash.com/photo-1573148195900-7845dcb9b127?auto=format&fit=crop&w=600&q=80',
                'badge' => null,
                'stock' => 2
            ]
        ];

        $insert_stmt = $pdo->prepare("INSERT INTO `products` (name, series, storage, color, condition_status, price_numeric, price, image, badge, stock) VALUES (:name, :series, :storage, :color, :condition_status, :price_numeric, :price, :image, :badge, :stock)");
        foreach ($seed_products as $p) {
            $insert_stmt->execute($p);
        }
    }

} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>
