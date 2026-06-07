<?php
session_start();
require_once 'config.php';

// Ambil parameter filter dari URL
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$series_filter = isset($_GET['series']) ? trim($_GET['series']) : '';
$condition_filter = isset($_GET['condition']) ? trim($_GET['condition']) : '';
$sort_order = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';

// Bangun query dasar
$query = "SELECT * FROM products WHERE 1=1";
$params = [];

// Tambahkan filter pencarian jika diisi
if ($search !== '') {
    $query .= " AND (name LIKE :search OR color LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

// Tambahkan filter seri jika dipilih
if ($series_filter !== '') {
    $query .= " AND series = :series";
    $params['series'] = $series_filter;
}

// Tambahkan filter kondisi jika dipilih
if ($condition_filter !== '') {
    if ($condition_filter === 'Baru') {
        $query .= " AND condition_status LIKE 'Baru%'";
    } elseif ($condition_filter === 'Bekas') {
        $query .= " AND condition_status LIKE 'Bekas%'";
    }
}

// Tambahkan pengurutan
if ($sort_order === 'price_asc') {
    $query .= " ORDER BY price_numeric ASC";
} elseif ($sort_order === 'price_desc') {
    $query .= " ORDER BY price_numeric DESC";
} else {
    $query .= " ORDER BY id DESC"; // Default: Terbaru
}

// Eksekusi query produk
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Gagal memuat produk: " . $e->getMessage());
}

// Ambil data opsi seri unik untuk panel filter
try {
    $series_stmt = $pdo->query("SELECT DISTINCT series FROM products ORDER BY series DESC");
    $all_series = $series_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $all_series = ['iPhone 16 Series', 'iPhone 15 Series', 'iPhone 14 Series', 'iPhone 13 Series'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Etalase iPhone Premium - CekGadget</title>
    <!-- Base Styles and Specialized Styles -->
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="assets/css/showcase.css" />
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body class="showcase-page">
    <!-- Glowing background effects -->
    <div class="showcase-glow-1"></div>
    <div class="showcase-glow-2"></div>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <i class="fa-solid fa-mobile-screen"></i> CekGadget
            </a>
            <ul class="nav-links">
                <li><a href="index.php#home">Home</a></li>
                <li><a href="index.php#features">Mengapa Kami</a></li>
                <li><a href="showcase.php" class="active">Beli Gadget</a></li>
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
                <a href="auth.php?redirect=showcase.php" class="btn btn-primary">Masuk / Daftar</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="container showcase-container">

        <!-- Showcase Header -->
        <header class="showcase-header">
            <h1>Etalase iPhone Premium</h1>
            <p>Jelajahi koleksi iPhone terbaik kami yang telah lolos uji kualitas (QC) ketat. Beli sekarang dengan garansi penuh CekGadget.</p>
        </header>

        <!-- Dynamic Layout: Filter Panel + Catalog Grid -->
        <div class="showcase-layout">
            
            <!-- Sidebar Filter Panel -->
            <aside class="filter-panel glass">
                <h3><i class="fa-solid fa-sliders"></i> Filter & Cari</h3>
                
                <form action="showcase.php" method="GET" id="filterForm">
                    
                    <!-- Search Input -->
                    <div class="filter-group">
                        <h4>Pencarian</h4>
                        <div class="search-wrapper">
                            <input type="text" name="q" class="search-input" placeholder="Cari model, warna..." value="<?= htmlspecialchars($search) ?>" />
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </div>
                    </div>

                    <!-- Series Filter -->
                    <div class="filter-group">
                        <h4>Seri iPhone</h4>
                        <select name="series" class="filter-select" onchange="submitFilters()">
                            <option value="">Semua Seri</option>
                            <?php foreach ($all_series as $series): ?>
                                <option value="<?= htmlspecialchars($series) ?>" <?= $series_filter === $series ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($series) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Condition Filter -->
                    <div class="filter-group">
                        <h4>Kondisi Gadget</h4>
                        <div class="filter-options">
                            <label class="filter-label-card <?= $condition_filter === '' ? 'active' : '' ?>">
                                <input type="radio" name="condition" value="" <?= $condition_filter === '' ? 'checked' : '' ?> onchange="submitFilters()" />
                                <span>Semua Kondisi</span>
                            </label>
                            <label class="filter-label-card <?= $condition_filter === 'Baru' ? 'active' : '' ?>">
                                <input type="radio" name="condition" value="Baru" <?= $condition_filter === 'Baru' ? 'checked' : '' ?> onchange="submitFilters()" />
                                <span>Baru (BNIB)</span>
                            </label>
                            <label class="filter-label-card <?= $condition_filter === 'Bekas' ? 'active' : '' ?>">
                                <input type="radio" name="condition" value="Bekas" <?= $condition_filter === 'Bekas' ? 'checked' : '' ?> onchange="submitFilters()" />
                                <span>Bekas Premium</span>
                            </label>
                        </div>
                    </div>

                    <!-- Price Sorting -->
                    <div class="filter-group">
                        <h4>Urutkan Harga</h4>
                        <select name="sort" class="filter-select" onchange="submitFilters()">
                            <option value="newest" <?= $sort_order === 'newest' ? 'selected' : '' ?>>Rekomendasi / Terbaru</option>
                            <option value="price_asc" <?= $sort_order === 'price_asc' ? 'selected' : '' ?>>Harga: Terendah ke Tinggi</option>
                            <option value="price_desc" <?= $sort_order === 'price_desc' ? 'selected' : '' ?>>Harga: Tertinggi ke Rendah</option>
                        </select>
                    </div>

                    <!-- Action buttons -->
                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-check"></i> Terapkan</button>
                        <?php if ($search !== '' || $series_filter !== '' || $condition_filter !== '' || $sort_order !== 'newest'): ?>
                            <a href="showcase.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-rotate-left"></i> Reset Filter</a>
                        <?php endif; ?>
                    </div>

                </form>
            </aside>

            <!-- Catalog Section -->
            <section class="catalog-section">
                
                <!-- Catalog Stats Bar -->
                <div class="catalog-stats-bar glass">
                    <p>Menampilkan <span class="highlight"><?= count($products) ?></span> pilihan iPhone terbaik</p>
                    <?php if ($search !== '' || $series_filter !== '' || $condition_filter !== ''): ?>
                        <p style="font-size: 0.85rem;">
                            Filter aktif: 
                            <?php if ($search !== '') echo '"' . htmlspecialchars($search) . '" '; ?>
                            <?php if ($series_filter !== '') echo htmlspecialchars($series_filter) . ' '; ?>
                            <?php if ($condition_filter !== '') echo htmlspecialchars($condition_filter) . ' '; ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Showcase Grid -->
                <?php if (count($products) > 0): ?>
                    <div class="showcase-grid">
                        <?php foreach ($products as $product): ?>
                            <div class="product-card showcase-card glass reveal">
                                <div class="product-image">
                                    <?php if (!empty($product['badge'])): ?>
                                        <div class="badge" style="background: linear-gradient(135deg, #ef4444, #b91c1c);"><?= htmlspecialchars($product['badge']) ?></div>
                                    <?php endif; ?>
                                    <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy" />
                                </div>
                                <div class="product-info">
                                    <div>
                                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                                        
                                        <!-- Meta Tags (Storage, Color, Condition) -->
                                        <div class="card-meta-tags">
                                            <span class="meta-tag <?= strpos($product['condition_status'], 'Baru') === 0 ? 'tag-new' : 'tag-used' ?>">
                                                <?= htmlspecialchars($product['condition_status']) ?>
                                            </span>
                                            <span class="meta-tag tag-storage">
                                                <i class="fa-solid fa-hard-drive" style="font-size: 0.75rem; margin-right: 3px;"></i> <?= htmlspecialchars($product['storage']) ?>
                                            </span>
                                            <span class="meta-tag tag-color">
                                                <i class="fa-solid fa-palette" style="font-size: 0.75rem; margin-right: 3px;"></i> <?= htmlspecialchars($product['color']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="price-row" style="margin-top: 15px;">
                                        <span class="price"><?= htmlspecialchars($product['price']) ?></span>
                                        <a href="payment.php?product=<?= $product['id'] ?>" class="btn btn-primary btn-sm">
                                            Beli Sekarang <i class="fa-solid fa-arrow-right" style="margin-left: 5px; font-size: 0.8rem;"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="empty-state glass">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        <h3>Produk Tidak Ditemukan</h3>
                        <p>Maaf, kami tidak dapat menemukan iPhone yang sesuai dengan kriteria filter atau kata kunci pencarian Anda.</p>
                        <a href="showcase.php" class="btn btn-primary"><i class="fa-solid fa-rotate-left"></i> Bersihkan Filter</a>
                    </div>
                <?php endif; ?>

            </section>

        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <a href="index.php" class="logo">
                        <i class="fa-solid fa-mobile-screen"></i> CekGadget.id
                    </a>
                    <p>Platform terpercaya untuk jual beli gadget impian Anda. Temukan penawaran terbaik setiap harinya.</p>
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
    </footer>

    <!-- JavaScript Actions -->
    <script>
        function toggleDropdown() {
            document.getElementById("userDropdown").classList.toggle("show");
        }

        function submitFilters() {
            document.getElementById("filterForm").submit();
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
