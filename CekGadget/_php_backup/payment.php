<?php
session_start();
require_once 'config.php';

// Ambil product ID dari URL parameter
$product_id = isset($_GET['product']) ? intval($_GET['product']) : 1;

// Coba ambil data produk dari database terlebih dahulu
$product = null;
try {
    $stmt_product = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt_product->execute(['id' => $product_id]);
    $db_product = $stmt_product->fetch(PDO::FETCH_ASSOC);
    if ($db_product) {
        $product = [
            'id' => $db_product['id'],
            'name' => $db_product['name'],
            'condition' => 'Kondisi: ' . $db_product['condition_status'],
            'price_numeric' => $db_product['price_numeric'],
            'price' => $db_product['price'],
            'image' => $db_product['image'],
            'badge' => $db_product['badge']
        ];
    }
} catch (PDOException $e) {
    // Abaikan kesalahan database dan gunakan fallback jika perlu
}

// Fallback jika database tidak ada atau produk tidak ditemukan
if (!$product) {
    $products = [
        [
            'id' => 0,
            'name' => 'iPhone 14 Pro Max - 256GB',
            'condition' => 'Kondisi: Bekas (Mulus 99%)',
            'price_numeric' => 17500000,
            'price' => 'Rp 17.500.000',
            'image' => 'https://images.unsplash.com/photo-1592899677974-c46414c75f0a?auto=format&fit=crop&w=600&q=80',
            'badge' => 'Hot'
        ],
        [
            'id' => 1,
            'name' => 'iPhone 15 Pro Max - 512GB',
            'condition' => 'Kondisi: Baru (BNIB)',
            'price_numeric' => 19999000,
            'price' => 'Rp 19.999.000',
            'image' => 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?auto=format&fit=crop&w=600&q=80',
            'badge' => null
        ],
        [
            'id' => 2,
            'name' => 'iPhone 16 Pro Max - 256GB',
            'condition' => 'Kondisi: Bekas (Like New)',
            'price_numeric' => 20000000,
            'price' => 'Rp 20.000.000',
            'image' => 'https://images.unsplash.com/photo-1533228100845-08145b01de14?auto=format&fit=crop&w=600&q=80',
            'badge' => null
        ]
    ];
    
    // Sesuaikan index fallback
    $fallback_id = $product_id;
    if ($fallback_id < 0 || $fallback_id >= count($products)) {
        $fallback_id = 0;
    }
    $product = $products[$fallback_id];
}

// Proteksi halaman: Jika pengguna belum masuk, arahkan ke auth.php dengan parameter redirect kembali kemari
if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php?redirect=payment.php?product=" . $product_id);
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data profil pembeli saat ini dari DB
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header("Location: logout.php");
        exit;
    }
} catch (PDOException $e) {
    die("Kesalahan database: " . $e->getMessage());
}

// Simulasi perhitungan biaya tambahan
$admin_fee = 10000;
$unique_code = rand(100, 999);
$total_payment = $product['price_numeric'] + $admin_fee + $unique_code;

// Tangani submit pemesanan / checkout simulasi
$show_success_modal = false;
$post_address = '';
$post_phone = '';
$post_method = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $post_address = trim($_POST['address'] ?? '');
    $post_phone = trim($_POST['phone'] ?? '');
    $post_method = $_POST['payment_method'] ?? 'bca';
    
    // Tampilkan popup sukses pembayaran
    $show_success_modal = true;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Pembayaran Gadget - CekGadget</title>
    <!-- CSS and Payment specialized stylesheets -->
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="assets/css/payment.css" />
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body class="payment-page">
    <!-- Glowing Lights -->
    <div class="payment-glow-1"></div>
    <div class="payment-glow-2"></div>

    <!-- Top Navigation -->
    <nav class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <i class="fa-solid fa-mobile-screen"></i> CekGadget
            </a>
            <ul class="nav-links">
                <li><a href="index.php#home">Home</a></li>
                <li><a href="index.php#features">Mengapa Kami</a></li>
                <li><a href="index.php#products">Produk</a></li>
            </ul>
            <div class="user-profile-menu">
                <span class="user-name"><i class="fa-solid fa-circle-user"></i> <?= htmlspecialchars($_SESSION['user_name']) ?></span>
                <a href="logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="container payment-container">
        
        <!-- Back Link -->
        <a href="index.php#products" class="back-to-shop">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Galeri Produk
        </a>

        <!-- Page Header -->
        <header class="payment-header">
            <h1>Pembayaran & Checkout</h1>
            <p>Selesaikan pembelian gadget premium Anda dengan aman menggunakan sistem pembayaran terenkripsi kami.</p>
        </header>

        <form action="" method="POST">
            <!-- Hidden inputs to submit checkout -->
            <input type="hidden" name="checkout" value="1" />
            
            <!-- Two Column Grid -->
            <div class="payment-grid">
                
                <!-- Left Column: Shipping Address & Payment Methods -->
                <div class="payment-main">
                    
                    <!-- Section 1: Shipping Information Form -->
                    <div class="payment-card glass">
                        <h2><i class="fa-solid fa-truck-fast"></i> Alamat & Pengiriman</h2>
                        <p class="card-subtitle">Silakan isi detail alamat lengkap untuk proses pengiriman gadget Anda.</p>

                        <div class="shipping-fields">
                            <div class="field-row">
                                <div class="shipping-input-group">
                                    <label for="buyer-name">Nama Penerima</label>
                                    <input type="text" id="buyer-name" value="<?= htmlspecialchars($user['name']) ?>" required />
                                </div>
                                <div class="shipping-input-group">
                                    <label for="buyer-phone">Nomor Telepon / WhatsApp</label>
                                    <input type="tel" name="phone" id="buyer-phone" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($post_phone) ?>" required />
                                </div>
                            </div>

                            <div class="shipping-input-group">
                                <label for="buyer-address">Alamat Lengkap Pengiriman</label>
                                <textarea name="address" id="buyer-address" placeholder="Tuliskan nama jalan, nomor rumah, RT/RW, kecamatan, kota/kabupaten, dan kode pos..." required><?= htmlspecialchars($post_address) ?></textarea>
                            </div>

                            <div class="shipping-input-group">
                                <label for="buyer-note">Catatan Pembelian (Opsional)</label>
                                <input type="text" id="buyer-note" placeholder="Contoh: Tolong bungkus bubble wrap double, dll." />
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Interactive Payment Methods -->
                    <div class="payment-card glass">
                        <h2><i class="fa-solid fa-credit-card"></i> Metode Pembayaran</h2>
                        <p class="card-subtitle">Pilih metode pembayaran aman yang paling cocok untuk Anda.</p>

                        <div class="payment-methods-grid">
                            
                            <!-- BCA VA -->
                            <label class="method-card selected" id="label-bca">
                                <input type="radio" name="payment_method" value="bca" checked onclick="selectMethod('bca')" />
                                <i class="fa-solid fa-building-columns"></i>
                                <span>BCA Virtual Account</span>
                            </label>
                            
                            <!-- Mandiri VA -->
                            <label class="method-card" id="label-mandiri">
                                <input type="radio" name="payment_method" value="mandiri" onclick="selectMethod('mandiri')" />
                                <i class="fa-solid fa-landmark"></i>
                                <span>Mandiri VA</span>
                            </label>

                            <!-- GOPAY -->
                            <label class="method-card" id="label-gopay">
                                <input type="radio" name="payment_method" value="gopay" onclick="selectMethod('gopay')" />
                                <i class="fa-solid fa-wallet"></i>
                                <span>GoPay</span>
                            </label>

                            <!-- DANA / E-Wallet -->
                            <label class="method-card" id="label-dana">
                                <input type="radio" name="payment_method" value="dana" onclick="selectMethod('dana')" />
                                <i class="fa-solid fa-mobile-retro"></i>
                                <span>DANA / OVO</span>
                            </label>

                            <!-- Credit Card -->
                            <label class="method-card" id="label-card">
                                <input type="radio" name="payment_method" value="card" onclick="selectMethod('card')" />
                                <i class="fa-solid fa-money-check-dollar"></i>
                                <span>Kartu Kredit</span>
                            </label>

                        </div>
                    </div>
                </div>

                <!-- Right Column: Order Summary & Pricing Details Sticky Card -->
                <aside class="order-summary-card glass">
                    <h2><i class="fa-solid fa-receipt"></i> Ringkasan Pesanan</h2>
                    <p class="card-subtitle">Periksa rincian pembelian smartphone Anda.</p>

                    <!-- Product Short Info -->
                    <div class="summary-product-details">
                        <div class="summary-product-img">
                            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" />
                        </div>
                        <div class="summary-product-meta">
                            <h3><?= htmlspecialchars($product['name']) ?></h3>
                            <p><?= htmlspecialchars($product['condition']) ?></p>
                        </div>
                    </div>

                    <!-- Price breakdown -->
                    <div class="pricing-breakdown">
                        <div class="pricing-row">
                            <span>Harga Barang</span>
                            <span><?= htmlspecialchars($product['price']) ?></span>
                        </div>
                        <div class="pricing-row">
                            <span>Biaya Layanan & QC</span>
                            <span>Rp <?= number_format($admin_fee, 0, ',', '.') ?></span>
                        </div>
                        <div class="pricing-row">
                            <span>Kode Unik Transfer</span>
                            <span>Rp <?= number_format($unique_code, 0, ',', '.') ?></span>
                        </div>
                        <div class="pricing-row total">
                            <span>Total Pembayaran</span>
                            <span>Rp <?= number_format($total_payment, 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <!-- Trust Seal -->
                    <div class="guaranteed-box">
                        <i class="fa-solid fa-circle-check"></i>
                        <p>Pembelian dilindungi oleh **Rekber Resmi CekGadget**. Uang hanya diteruskan ke penjual setelah Anda mengonfirmasi kondisi fisik produk sesuai.</p>
                    </div>

                    <!-- Action Button -->
                    <button type="submit" class="btn btn-primary pay-now-btn">
                        <i class="fa-solid fa-shield-halved"></i> Bayar Sekarang
                    </button>
                </aside>

            </div>
        </form>
    </main>

    <!-- Payment Success Confirmation Dialog Modal -->
    <div class="payment-modal <?= $show_success_modal ? 'active' : '' ?>" id="successModal">
        <div class="modal-content glass">
            <div class="modal-icon-wrapper">
                <i class="fa-solid fa-check"></i>
            </div>
            <h2>Pembelian Berhasil!</h2>
            <p>Terima kasih atas pesanan Anda. Kami telah membuat pesanan dan tagihan resmi untuk Anda.</p>
            
            <div class="modal-details">
                <div class="modal-details-row">
                    <span>ID Transaksi:</span>
                    <span class="val">#CG-TX-<?= rand(10000, 99999) ?></span>
                </div>
                <div class="modal-details-row">
                    <span>Produk:</span>
                    <span class="val"><?= htmlspecialchars($product['name']) ?></span>
                </div>
                <div class="modal-details-row">
                    <span>Metode Pembayaran:</span>
                    <span class="val" id="success-method-val">BCA Virtual Account</span>
                </div>
                <div class="modal-details-row">
                    <span>Nomor Rekening Tujuan:</span>
                    <span class="val" id="success-acc-val">8775-<?= rand(1000, 9999) ?>-<?= rand(1000, 9999) ?></span>
                </div>
                <div class="modal-details-row">
                    <span>Total Pembayaran:</span>
                    <span class="val" style="color: var(--primary-color); font-weight: 700;">Rp <?= number_format($total_payment, 0, ',', '.') ?></span>
                </div>
            </div>

            <a href="index.php" class="btn btn-primary modal-btn">
                <i class="fa-solid fa-circle-check"></i> Selesai & Kembali ke Toko
            </a>
        </div>
    </div>

    <!-- JavaScript Actions -->
    <script>
        // Toggle selected payment class visuals
        function selectMethod(method) {
            // Remove 'selected' class from all methods
            document.querySelectorAll('.method-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add 'selected' class to the clicked method
            const selectedCard = document.getElementById('label-' + method);
            if (selectedCard) {
                selectedCard.classList.add('selected');
            }

            // Update success details method labels in modal dynamically
            const successMethod = document.getElementById('success-method-val');
            const successAcc = document.getElementById('success-acc-val');
            if (successMethod && successAcc) {
                switch(method) {
                    case 'bca':
                        successMethod.innerText = 'BCA Virtual Account';
                        successAcc.innerText = '8775-9988-<?= rand(1000,9999) ?>';
                        break;
                    case 'mandiri':
                        successMethod.innerText = 'Mandiri Virtual Account';
                        successAcc.innerText = '7001-2244-<?= rand(1000,9999) ?>';
                        break;
                    case 'gopay':
                        successMethod.innerText = 'GoPay E-Wallet';
                        successAcc.innerText = '0812-<?= rand(1000,9999) ?>-<?= rand(1000,9999) ?>';
                        break;
                    case 'dana':
                        successMethod.innerText = 'DANA E-Wallet';
                        successAcc.innerText = '0858-<?= rand(1000,9999) ?>-<?= rand(1000,9999) ?>';
                        break;
                    case 'card':
                        successMethod.innerText = 'Credit Card (Stripe)';
                        successAcc.innerText = '**** **** **** <?= rand(1000,9999) ?>';
                        break;
                }
            }
        }
    </script>
</body>

</html>
