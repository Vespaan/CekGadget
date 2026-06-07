<?php
session_start();
$products = [
    [
        'name' => 'iPhone 14 Pro Max - 256GB',
        'condition' => 'Kondisi: Bekas (Mulus 99%)',
        'price' => 'Rp 17.500.000',
        'image' => 'https://images.unsplash.com/photo-1592899677974-c46414c75f0a?auto=format&fit=crop&w=600&q=80',
        'badge' => 'Hot'
    ],
    [
        'name' => 'iPhone 15 Pro Max - 512GB',
        'condition' => 'Kondisi: Baru (BNIB)',
        'price' => 'Rp 19.999.000',
        'image' => 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?auto=format&fit=crop&w=600&q=80',
        'badge' => null
    ],
    [
        'name' => 'iPhone 16 Pro Max - 256GB',
        'condition' => 'Kondisi: Bekas (Like New)',
        'price' => 'Rp 20.000.000',
        'image' => 'https://images.unsplash.com/photo-1533228100845-08145b01de14?auto=format&fit=crop&w=600&q=80',
        'badge' => null
    ]
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>CekGadget - Jual Beli Smartphone Premium</title>
    <link rel="stylesheet" href="assets/css/style.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&amp;display=swap"
        rel="stylesheet" />
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body>
    <nav class="navbar">
        <div class="container nav-container">
            <a href="#" class="logo">
                <i class="fa-solid fa-mobile-screen"></i> CekGadget
            </a>
            <ul class="nav-links">
                <li><a href="index.php#home">Home</a></li>
                <li><a href="index.php#features">Mengapa Kami</a></li>
                <li><a href="showcase.php">Beli Gadget</a></li>
                <li><a href="sell.php">Jual Gadgetmu</a></li>
            </ul>
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-profile-menu">
                    <div class="dropdown">
                        <button class="btn btn-outline btn-sm dropdown-toggle" onclick="toggleDropdown()">
                            <i class="fa-solid fa-circle-user"></i> <?= htmlspecialchars($_SESSION['user_name']) ?> <i class="fa-solid fa-chevron-down" style="font-size: 0.75rem; margin-left: 5px;"></i>
                        </button>
                        <div id="userDropdown" class="dropdown-menu glass">
                            <a href="settings.php"><i class="fa-solid fa-user-gear"></i> Pengaturan</a>
                            <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="auth.php" class="btn btn-primary">Masuk / Daftar</a>
            <?php endif; ?>
        </div>
    </nav>

    <header id="home" class="hero">
        <div class="container hero-container">
            <div class="hero-content reveal">
                <h1>Temukan Smartphone Impianmu Sekarang.</h1>
                <p>Platform jual beli gadget paling aman, cepat, dan terpercaya. Upgrade gaya hidup digitalmu bersama
                    CekGadget.</p>
                <div class="hero-buttons">
                    <a href="showcase.php" class="btn btn-primary btn-lg">Beli Sekarang <i
                            class="fa-solid fa-arrow-right"></i></a>
                    <a href="sell.php" class="btn btn-outline btn-lg">Jual Gadgetmu</a>
                </div>
                <div class="stats">
                    <div class="stat-item">
                        <h3>10K+</h3>
                        <p>Pengguna Aktif</p>
                    </div>
                    <div class="stat-item">
                        <h3>5K+</h3>
                        <p>Transaksi Sukses</p>
                    </div>
                    <div class="stat-item">
                        <h3>99%</h3>
                        <p>Rating Positif</p>
                    </div>
                </div>
            </div>
            <div class="hero-image reveal">
                <!-- Glowing background effect -->
                <div class="glow-circle"></div>
                <img src="assets/images/hero.png" alt="Premium Smartphone" class="floating">
            </div>
        </div>
    </header>

    <section id="features" class="features">
        <div class="container">
            <div class="section-title reveal">
                <h2>Mengapa Memilih Kami?</h2>
                <p>Kami memberikan pengalaman terbaik dalam bertransaksi gadget.</p>
            </div>
            <div class="feature-grid">
                <div class="feature-card reveal glass">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h3>Transaksi Aman</h3>
                    <p>Sistem pembayaran rekber dan garansi uang kembali jika barang tidak sesuai.</p>
                </div>
                <div class="feature-card reveal glass">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-bolt"></i>
                    </div>
                    <h3>Pengiriman Cepat</h3>
                    <p>Barang dikirim di hari yang sama dengan asuransi pengiriman terpercaya.</p>
                </div>
                <div class="feature-card reveal glass">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <h3>Kualitas Terjamin</h3>
                    <p>Semua produk telah melewati tahap Quality Control (QC) yang ketat oleh ahlinya.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="products" class="products">
        <div class="container">
            <div class="section-title reveal">
                <h2>Produk Unggulan</h2>
                <p>Pilihan smartphone terbaik dengan harga bersaing.</p>
            </div>
            <div class="product-grid">
                <?php foreach ($products as $key => $product): ?>
                <div class="product-card reveal glass">
                    <div class="product-image">
                        <?php if (!empty($product['badge'])): ?>
                            <div class="badge"><?= htmlspecialchars($product['badge']) ?></div>
                        <?php endif; ?>
                        <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                    </div>
                    <div class="product-info">
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p class="condition"><?= htmlspecialchars($product['condition']) ?></p>
                        <div class="price-row">
                            <span class="price"><?= htmlspecialchars($product['price']) ?></span>
                            <a href="payment.php?product=<?= $key ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-cart-shopping"></i></a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4 reveal">
                <a href="showcase.php" class="btn btn-outline">Lihat Semua Produk</a>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <a href="#" class="logo">
                        <i class="fa-solid fa-mobile-screen"></i> CekGadget.id
                    </a>
                    <p>Platform terpercaya untuk jual beli gadget impian Anda. Temukan penawaran terbaik setiap harinya.
                    </p>
                </div>
                <div class="footer-col">
                    <h4>Tautan Cepat</h4>
                    <ul>
                        <li><a href="index.php#home">Home</a></li>
                        <li><a href="showcase.php">Beli Gadget</a></li>
                        <li><a href="sell.php">Jual Gadget</a></li>
                        <li><a href="showcase.php?filter=Promo">Promo</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Hubungi Kami</h4>
                    <ul>
                        <li><i class="fa-solid fa-envelope"></i> CekGadget.id</li>
                        <li><i class="fa-solid fa-phone"></i> +62 812 3456 7890</li>
                        <li><i class="fa-solid fa-location-dot"></i> Yogyakarta, Indonesia</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 CekGadget.id. All rights reserved.</p>
            </div>
        </div>
    </footer/>
    
    <script>
        function toggleDropdown() {
            document.getElementById("userDropdown").classList.toggle("show");
        }

        // Close the dropdown if the user clicks outside of it
        window.onclick = function(event) {
            if (!event.target.matches('.dropdown-toggle') && !event.target.closest('.dropdown-toggle')) {
                var dropdowns = document.getElementsByClassName("dropdown-menu");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }
    </script>
</body>

</html>
