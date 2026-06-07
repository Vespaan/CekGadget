<?php
session_start();
require_once 'config.php';

// Proteksi halaman: Jika belum masuk, arahkan ke auth.php dengan redirect kembali kemari
if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php?redirect=sell.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_submit = false;
$error_msg = '';
$submission_details = [];

// Tangani submit formulir pengajuan penjualan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gadget_name = trim($_POST['gadget_name'] ?? '');
    $series = trim($_POST['series'] ?? '');
    $storage = trim($_POST['storage'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $condition_status = trim($_POST['condition_status'] ?? '');
    
    // Kelola checklist aksesoris
    $accessories_arr = $_POST['accessories'] ?? [];
    $accessories = count($accessories_arr) > 0 ? implode(', ', $accessories_arr) : 'Tidak Ada';
    
    $expected_price = intval($_POST['expected_price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    
    // Kelola Upload Foto
    $photo_name = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['photo']['tmp_name'];
        $original_name = $_FILES['photo']['name'];
        $file_size = $_FILES['photo']['size'];
        $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($file_ext, $allowed_exts)) {
            if ($file_size <= 5 * 1024 * 1024) { // Maksimal 5MB
                // Buat direktori unggah jika belum ada
                $upload_dir = 'assets/images/uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Beri nama unik file foto
                $photo_name = 'sell_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                $dest_path = $upload_dir . $photo_name;
                
                if (!move_uploaded_file($file_tmp, $dest_path)) {
                    $photo_name = null;
                    $error_msg = 'Gagal menyimpan berkas gambar ke server.';
                }
            } else {
                $error_msg = 'Ukuran gambar melebihi batas maksimal 5MB.';
            }
        } else {
            $error_msg = 'Format gambar tidak diizinkan. Gunakan JPG, PNG, atau WebP.';
        }
    }

    if (empty($gadget_name) || empty($series) || empty($storage) || empty($color) || empty($condition_status)) {
        $error_msg = 'Semua kolom spesifikasi utama gadget wajib diisi!';
    }

    if (empty($error_msg)) {
        try {
            // Simpan ke database gadget_submissions
            $insert_stmt = $pdo->prepare("INSERT INTO gadget_submissions (user_id, gadget_name, series, storage, color, condition_status, accessories, expected_price, description, photo) VALUES (:user_id, :gadget_name, :series, :storage, :color, :condition_status, :accessories, :expected_price, :description, :photo)");
            
            $insert_stmt->execute([
                'user_id' => $user_id,
                'gadget_name' => $gadget_name,
                'series' => $series,
                'storage' => $storage,
                'color' => $color,
                'condition_status' => $condition_status,
                'accessories' => $accessories,
                'expected_price' => $expected_price,
                'description' => $description,
                'photo' => $photo_name
            ]);
            
            $submission_id = $pdo->lastInsertId();
            $success_submit = true;
            
            // Simpan rincian pengajuan untuk modal sukses
            $submission_details = [
                'code' => 'CG-SELL-' . (10000 + $submission_id),
                'name' => $gadget_name . ' (' . $storage . ', ' . $color . ')',
                'condition' => $condition_status,
                'accessories' => $accessories,
                'expected_price' => 'Rp ' . number_format($expected_price, 0, ',', '.')
            ];
            
        } catch (PDOException $e) {
            $error_msg = 'Kesalahan database saat menyimpan pengajuan: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Jual Gadgetmu - CekGadget</title>
    <!-- Base Styles and Specialized Styles -->
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="assets/css/sell.css" />
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body class="payment-page">
    <!-- Glowing background blurs -->
    <div class="sell-glow-1"></div>
    <div class="sell-glow-2"></div>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <i class="fa-solid fa-mobile-screen"></i> CekGadget
            </a>
            <ul class="nav-links">
                <li><a href="index.php#home">Home</a></li>
                <li><a href="index.php#features">Mengapa Kami</a></li>
                <li><a href="showcase.php">Beli Gadget</a></li>
                <li><a href="sell.php" class="active">Jual Gadgetmu</a></li>
            </ul>
            <div class="user-profile-menu">
                <span class="user-name"><i class="fa-solid fa-circle-user"></i> <?= htmlspecialchars($_SESSION['user_name']) ?></span>
                <a href="logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="container sell-container" style="margin-top: 20px;">
        
        <!-- Back Link -->
        <a href="index.php" class="back-to-shop" style="margin-bottom: 25px; display: inline-block;">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
        </a>

        <!-- Page Header -->
        <header class="sell-header">
            <h1>Jual Gadgetmu & Terima Uang Tunai</h1>
            <p>Jual iPhone bekas atau barumu dengan penawaran harga terbaik. Isi data spesifikasi di bawah, periksa taksiran instan kami, dan kirimkan pengajuanmu sekarang!</p>
        </header>

        <!-- Alerts -->
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger" style="margin-bottom: 30px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239,68,68,0.2); padding: 15px; border-radius: 12px; color: #fca5a5; display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= htmlspecialchars($error_msg) ?></div>
            </div>
        <?php endif; ?>

        <!-- Two Column Grid -->
        <div class="sell-grid">
            
            <!-- Left Column: Specification Form -->
            <div class="sell-main-form">
                
                <form action="sell.php" method="POST" enctype="multipart/form-data" id="sellGadgetForm">
                    
                    <!-- Section 1: Gadget Specifications -->
                    <div class="sell-card glass" style="margin-bottom: 25px;">
                        <h2><i class="fa-solid fa-mobile-screen-button"></i> Spesifikasi Gadget</h2>
                        <p class="card-subtitle">Silakan masukkan rincian spesifikasi iPhone yang ingin Anda jual.</p>

                        <div class="form-row">
                            <!-- Series Dropdown -->
                            <div class="form-group">
                                <label for="seriesSelect">Seri iPhone</label>
                                <select name="series" id="seriesSelect" class="form-input" required onchange="updateModels()">
                                    <option value="" disabled selected>Pilih Seri iPhone</option>
                                    <option value="iPhone 16 Series">iPhone 16 Series</option>
                                    <option value="iPhone 15 Series">iPhone 15 Series</option>
                                    <option value="iPhone 14 Series">iPhone 14 Series</option>
                                    <option value="iPhone 13 Series">iPhone 13 Series</option>
                                </select>
                            </div>

                            <!-- Model Dropdown -->
                            <div class="form-group">
                                <label for="modelSelect">Model iPhone</label>
                                <select name="gadget_name" id="modelSelect" class="form-input" required onchange="calculateLivePrice()">
                                    <option value="" disabled selected>Pilih Seri Terlebih Dahulu</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <!-- Storage -->
                            <div class="form-group">
                                <label for="storageSelect">Kapasitas Penyimpanan</label>
                                <select name="storage" id="storageSelect" class="form-input" required onchange="calculateLivePrice()">
                                    <option value="128GB">128 GB</option>
                                    <option value="256GB" selected>256 GB</option>
                                    <option value="512GB">512 GB</option>
                                    <option value="1TB">1 TB</option>
                                </select>
                            </div>

                            <!-- Color -->
                            <div class="form-group">
                                <label for="colorInput">Warna Gadget</label>
                                <input type="text" name="color" id="colorInput" class="form-input" placeholder="Contoh: Space Gray, Deep Purple" required />
                            </div>
                        </div>

                        <!-- Condition -->
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="conditionSelect">Kondisi Fisik Gadget</label>
                            <select name="condition_status" id="conditionSelect" class="form-input" required onchange="calculateLivePrice()">
                                <option value="Baru (BNIB)">Baru (BNIB - Box Tersegel & Utuh)</option>
                                <option value="Bekas (Like New)" selected>Bekas (Like New - Mulus Tanpa Goresan)</option>
                                <option value="Bekas (Mulus 99%)">Bekas (Mulus 99% - Goresan Halus Tak Terlihat)</option>
                                <option value="Bekas (Mulus 95%)">Bekas (Mulus 95% - Lecet Pemakaian Sangat Minim)</option>
                                <option value="Bekas (Lecet Pemakaian)">Bekas (Lecet Pemakaian Wajar / Ada Dent Kecil)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Section 2: Accessories & Photo -->
                    <div class="sell-card glass" style="margin-bottom: 25px;">
                        <h2><i class="fa-solid fa-box-open"></i> Kelengkapan & Foto</h2>
                        <p class="card-subtitle">Pilih aksesoris bawaan yang masih ada dan unggah foto fisik aslinya.</p>

                        <!-- Accessories Checkboxes -->
                        <div class="form-group" style="margin-bottom: 30px;">
                            <label style="margin-bottom: 12px; display: block;">Kelengkapan Aksesoris (Bisa Pilih Lebih dari Satu)</label>
                            <div class="accessories-grid">
                                <label class="accessory-checkbox-card" id="lbl-box">
                                    <input type="checkbox" name="accessories[]" value="Box Original" checked onchange="toggleAccessory('box')" />
                                    <span>Box / Dus</span>
                                </label>
                                <label class="accessory-checkbox-card" id="lbl-charger">
                                    <input type="checkbox" name="accessories[]" value="Adaptor Charger" checked onchange="toggleAccessory('charger')" />
                                    <span>Charger</span>
                                </label>
                                <label class="accessory-checkbox-card" id="lbl-cable">
                                    <input type="checkbox" name="accessories[]" value="Kabel Data" checked onchange="toggleAccessory('cable')" />
                                    <span>Kabel Data</span>
                                </label>
                                <label class="accessory-checkbox-card" id="lbl-handsfree">
                                    <input type="checkbox" name="accessories[]" value="Earphone Original" onchange="toggleAccessory('handsfree')" />
                                    <span>Earphone</span>
                                </label>
                            </div>
                        </div>

                        <!-- Image File Upload Dropzone -->
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Foto Fisik Gadget (Maks. 5MB, format JPG/PNG/WebP)</label>
                            <div class="photo-upload-container">
                                <div class="photo-preview-box" id="imagePreviewBox">
                                    <div class="upload-placeholder" id="uploadPlaceholder">
                                        <i class="fa-solid fa-camera"></i>
                                        <span style="font-size: 0.8rem;">Pratinjau Foto</span>
                                    </div>
                                    <img src="#" alt="Pratinjau Unggahan" id="previewImg" style="display: none;" />
                                </div>
                                <div class="photo-upload-btn-wrapper">
                                    <label for="photoFile" class="file-input-label">
                                        <i class="fa-solid fa-cloud-arrow-up"></i> Pilih Foto Fisik
                                    </label>
                                    <input type="file" name="photo" id="photoFile" accept="image/*" style="display: none;" onchange="previewImage(this)" required />
                                    <p>Unggah foto bagian depan dan belakang layar menyala agar mempercepat tim verifikasi CekGadget menilai kecocokan harga.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Expected Pricing & Remarks -->
                    <div class="sell-card glass">
                        <h2><i class="fa-solid fa-comments"></i> Informasi Tambahan</h2>
                        <p class="card-subtitle">Tentukan harga harapan Anda dan masukkan deskripsi kondisi detailnya.</p>

                        <!-- Expected Price Input -->
                        <div class="form-group">
                            <label for="priceInput">Harga Harapan Anda (Rupiah)</label>
                            <div style="position: relative; width: 100%;">
                                <span style="position: absolute; left: 18px; top: 50%; transform: translateY(-50%); font-weight: 700; color: var(--primary-color);">Rp</span>
                                <input type="number" name="expected_price" id="priceInput" class="form-input" placeholder="Masukkan angka saja, contoh: 14500000" style="padding-left: 45px;" required />
                            </div>
                        </div>

                        <!-- Description Details -->
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="descTextarea">Deskripsi Tambahan / Catatan Kondisi Gadget</label>
                            <textarea name="description" id="descTextarea" class="form-input" placeholder="Tuliskan jika ada lecet di pojok tertentu, kesehatan baterai (Battery Health) saat ini, garansi iBox aktif atau internasional, dan rincian lainnya..."></textarea>
                        </div>
                    </div>

                </form>
            </div>

            <!-- Right Column: Interactive Appraiser Sidebar -->
            <aside class="order-summary-card valuation-card glass">
                <h2><i class="fa-solid fa-calculator"></i> Penaksir Harga</h2>
                <p class="card-subtitle" style="margin-bottom: 15px;">Taksiran kecocokan harga berdasarkan algoritma penilai CekGadget.</p>

                <!-- Glow Appraiser Display -->
                <div class="valuation-box" id="valuationBox">
                    <span class="title"><i class="fa-solid fa-circle-nodes"></i> Estimasi Taksiran Kami</span>
                    <span class="price-range" id="priceRangeText">Rp 0 - Rp 0</span>
                    <p class="info" id="valuationModelText">Silakan lengkapi spesifikasi gadget di sebelah kiri.</p>
                </div>

                <!-- Specs summary breakdown -->
                <div class="pricing-breakdown" style="border-top: none; padding-top: 0; margin-bottom: 25px;">
                    <div class="val-row">
                        <span class="label">Seri Pilihan:</span>
                        <span class="value" id="sum-series">-</span>
                    </div>
                    <div class="val-row">
                        <span class="label">Model:</span>
                        <span class="value" id="sum-model">-</span>
                    </div>
                    <div class="val-row">
                        <span class="label">Penyimpanan:</span>
                        <span class="value" id="sum-storage">-</span>
                    </div>
                    <div class="val-row">
                        <span class="label">Kondisi Fisik:</span>
                        <span class="value" id="sum-condition">-</span>
                    </div>
                </div>

                <!-- Guarantee Seal -->
                <div class="guaranteed-box" style="margin-bottom: 25px;">
                    <i class="fa-solid fa-shield-halved" style="color: var(--primary-color);"></i>
                    <p>Taksiran harga bersifat estimasi. Keputusan harga akhir yang sah diberikan setelah tim teknisi ahli kami melakukan inspeksi fisik gadget secara langsung.</p>
                </div>

                <!-- Submit Button triggers the form submission -->
                <button type="button" onclick="submitForm()" class="btn btn-primary submit-sell-btn">
                    <i class="fa-solid fa-handshake"></i> Ajukan Penjualan
                </button>
            </aside>

        </div>
    </main>

    <!-- Success Modal Dialog Popup -->
    <div class="payment-modal <?= $success_submit ? 'active' : '' ?>" id="successSellModal">
        <div class="modal-content glass" style="max-width: 500px;">
            <div class="modal-icon-wrapper" style="background: rgba(16, 185, 129, 0.1); border-color: rgba(16, 185, 129, 0.3); color: #10b981;">
                <i class="fa-solid fa-check"></i>
            </div>
            <h2>Pengajuan Penjualan Berhasil!</h2>
            <p>Pengajuan jual gadget Anda telah diterima secara resmi oleh tim CekGadget. Tim kami akan segera meninjau detail fisik gadget Anda dalam waktu 1x24 jam.</p>
            
            <div class="modal-details">
                <div class="modal-details-row">
                    <span>ID Pengajuan:</span>
                    <span class="val" style="color: var(--primary-color); font-weight: 700;"><?= htmlspecialchars($submission_details['code'] ?? '') ?></span>
                </div>
                <div class="modal-details-row">
                    <span>Gadget:</span>
                    <span class="val"><?= htmlspecialchars($submission_details['name'] ?? '') ?></span>
                </div>
                <div class="modal-details-row">
                    <span>Kondisi Fisik:</span>
                    <span class="val"><?= htmlspecialchars($submission_details['condition'] ?? '') ?></span>
                </div>
                <div class="modal-details-row">
                    <span>Aksesoris Bawaan:</span>
                    <span class="val" style="font-size: 0.82rem;"><?= htmlspecialchars($submission_details['accessories'] ?? '') ?></span>
                </div>
                <div class="modal-details-row">
                    <span>Harga Harapan:</span>
                    <span class="val" style="color: #10b981; font-weight: 700;"><?= htmlspecialchars($submission_details['expected_price'] ?? '') ?></span>
                </div>
            </div>

            <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 25px; line-height: 1.4;">
                <i class="fa-solid fa-circle-info" style="color: var(--primary-color); margin-right: 5px;"></i> Instruksi selanjutnya mengenai asuransi pengiriman gadget / COD ke cabang terdekat telah kami kirimkan ke email akun Anda.
            </p>

            <a href="index.php" class="btn btn-primary modal-btn" style="width: 100%;">
                <i class="fa-solid fa-circle-check"></i> Selesai & Kembali ke Beranda
            </a>
        </div>
    </div>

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

    <!-- JavaScript Actions & Live Valuation Appraiser -->
    <script>
        // Data Model iPhone dan Harga Dasarnya
        const iphoneData = {
            'iPhone 16 Series': [
                { name: 'iPhone 16 Pro Max', basePrice: 18000000 },
                { name: 'iPhone 16 Pro', basePrice: 15000000 },
                { name: 'iPhone 16 Plus', basePrice: 13000000 },
                { name: 'iPhone 16', basePrice: 11500000 }
            ],
            'iPhone 15 Series': [
                { name: 'iPhone 15 Pro Max', basePrice: 15500000 },
                { name: 'iPhone 15 Pro', basePrice: 13000000 },
                { name: 'iPhone 15 Plus', basePrice: 11000000 },
                { name: 'iPhone 15', basePrice: 9500000 }
            ],
            'iPhone 14 Series': [
                { name: 'iPhone 14 Pro Max', basePrice: 12500000 },
                { name: 'iPhone 14 Pro', basePrice: 11000000 },
                { name: 'iPhone 14 Plus', basePrice: 9000000 },
                { name: 'iPhone 14', basePrice: 8000000 }
            ],
            'iPhone 13 Series': [
                { name: 'iPhone 13 Pro Max', basePrice: 9500000 },
                { name: 'iPhone 13 Pro', basePrice: 8500000 },
                { name: 'iPhone 13', basePrice: 6800000 }
            ]
        };

        // Update Pilihan Model Berdasarkan Seri yang Dipilih
        function updateModels() {
            const seriesSelect = document.getElementById('seriesSelect');
            const modelSelect = document.getElementById('modelSelect');
            const selectedSeries = seriesSelect.value;
            
            // Bersihkan model sebelumnya
            modelSelect.innerHTML = '<option value="" disabled selected>Pilih Model iPhone</option>';
            
            if (iphoneData[selectedSeries]) {
                iphoneData[selectedSeries].forEach(model => {
                    const option = document.createElement('option');
                    option.value = model.name;
                    option.text = model.name;
                    option.dataset.price = model.basePrice;
                    modelSelect.appendChild(option);
                });
                
                // Set model pertama terpilih secara otomatis untuk mempermudah user
                modelSelect.selectedIndex = 1;
            }
            
            calculateLivePrice();
        }

        // Hitung Taksiran Harga Live
        function calculateLivePrice() {
            const seriesSelect = document.getElementById('seriesSelect');
            const modelSelect = document.getElementById('modelSelect');
            const storageSelect = document.getElementById('storageSelect');
            const conditionSelect = document.getElementById('conditionSelect');
            
            // Elemen Display
            const priceRangeText = document.getElementById('priceRangeText');
            const valuationModelText = document.getElementById('valuationModelText');
            const sumSeries = document.getElementById('sum-series');
            const sumModel = document.getElementById('sum-model');
            const sumStorage = document.getElementById('sum-storage');
            const sumCondition = document.getElementById('sum-condition');
            
            // Jalankan validasi pilihan
            if (!seriesSelect.value || !modelSelect.value) {
                priceRangeText.innerText = 'Rp 0';
                valuationModelText.innerText = 'Silakan pilih seri dan model gadget terlebih dahulu.';
                return;
            }

            // Ambil data harga dasar model
            const selectedOption = modelSelect.options[modelSelect.selectedIndex];
            const basePrice = parseInt(selectedOption.dataset.price || 0);
            
            // Pengali Kapasitas Storage
            let storageMultiplier = 1.0;
            switch (storageSelect.value) {
                case '128GB': storageMultiplier = 1.0; break;
                case '256GB': storageMultiplier = 1.10; break;
                case '512GB': storageMultiplier = 1.25; break;
                case '1TB': storageMultiplier = 1.40; break;
            }

            // Pengali Kondisi Fisik
            let conditionMultiplier = 1.0;
            switch (conditionSelect.value) {
                case 'Baru (BNIB)': conditionMultiplier = 1.20; break;
                case 'Bekas (Like New)': conditionMultiplier = 1.0; break;
                case 'Bekas (Mulus 99%)': conditionMultiplier = 0.95; break;
                case 'Bekas (Mulus 95%)': conditionMultiplier = 0.88; break;
                case 'Bekas (Lecet Pemakaian)': conditionMultiplier = 0.75; break;
            }

            // Hitung Estimasi Rentang Harga
            const rawCalculated = basePrice * storageMultiplier * conditionMultiplier;
            const minEstimate = Math.floor(rawCalculated * 0.92 / 1000) * 1000;
            const maxEstimate = Math.ceil(rawCalculated * 1.05 / 1000) * 1000;

            // Format Rupiah
            const formattedMin = 'Rp ' + minEstimate.toLocaleString('id-ID');
            const formattedMax = 'Rp ' + maxEstimate.toLocaleString('id-ID');

            // Update Tampilan Box
            priceRangeText.innerText = formattedMin + ' - ' + formattedMax;
            valuationModelText.innerText = 'Estimasi taksiran untuk ' + modelSelect.value + ' ' + storageSelect.value + ' dalam kondisi ' + conditionSelect.value.split(' ')[0] + '.';

            // Update Panel Rincian Ringkasan
            sumSeries.innerText = seriesSelect.value;
            sumModel.innerText = modelSelect.value;
            sumStorage.innerText = storageSelect.value;
            sumCondition.innerText = conditionSelect.value;

            // Set harga taksiran tengah-tengah ke input harga harapan user jika kosong
            const priceInput = document.getElementById('priceInput');
            if (priceInput.value === '') {
                priceInput.placeholder = 'Rekomendasi: ' + Math.round((minEstimate + maxEstimate) / 2);
            }
        }

        // Toggle selected styling kelas untuk aksesoris checkbox
        function toggleAccessory(name) {
            const card = document.getElementById('lbl-' + name);
            if (card) {
                card.classList.toggle('selected');
            }
        }

        // Atur Visual Status Awal Seleksi Aksesoris
        document.querySelectorAll('.accessory-checkbox-card input[type="checkbox"]').forEach(chk => {
            const label = chk.closest('.accessory-checkbox-card');
            if (chk.checked && label) {
                label.classList.add('selected');
            }
        });

        // Pratinjau Foto Asli secara Instan
        function previewImage(input) {
            const previewBox = document.getElementById('imagePreviewBox');
            const previewImg = document.getElementById('previewImg');
            const placeholder = document.getElementById('uploadPlaceholder');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                    placeholder.style.display = 'none';
                    previewBox.classList.add('has-image');
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Submit Form Validation
        function submitForm() {
            const form = document.getElementById('sellGadgetForm');
            const photoFile = document.getElementById('photoFile');
            
            // Cek validasi default browser html5
            if (form.checkValidity()) {
                form.submit();
            } else {
                // Minta browser menyoroti input kosong
                form.reportValidity();
            }
        }
    </script>
</body>

</html>
