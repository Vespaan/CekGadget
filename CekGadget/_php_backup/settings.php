<?php
session_start();
require_once 'config.php';

// Proteksi halaman: pastikan pengguna sudah masuk
if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php?redirect=settings.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_profile = '';
$error_profile = '';
$success_password = '';
$error_password = '';

// Ambil data profil terbaru dari database
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // Jika user tidak ditemukan di DB (telah dihapus), hancurkan session dan logout
        header("Location: logout.php");
        exit;
    }
} catch (PDOException $e) {
    die("Kesalahan mengambil data profil: " . $e->getMessage());
}

// Tangani Pengiriman Form Update Profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($name) || empty($email)) {
        $error_profile = 'Nama lengkap dan alamat email tidak boleh kosong!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_profile = 'Format alamat email tidak valid!';
    } else {
        try {
            // Periksa apakah email sudah digunakan oleh orang lain
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
            $stmt->execute(['email' => $email, 'id' => $user_id]);
            if ($stmt->fetch()) {
                $error_profile = 'Alamat email tersebut sudah digunakan oleh pengguna lain!';
            } else {
                // Update profil di database
                $update_stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email WHERE id = :id");
                $update_stmt->execute([
                    'name' => $name,
                    'email' => $email,
                    'id' => $user_id
                ]);

                // Update session
                $_SESSION['user_name'] = $name;
                
                // Segarkan data lokal variabel user
                $user['name'] = $name;
                $user['email'] = $email;
                
                $success_profile = 'Profil Anda berhasil diperbarui!';
            }
        } catch (PDOException $e) {
            $error_profile = 'Gagal memperbarui profil: ' . $e->getMessage();
        }
    }
}

// Tangani Pengiriman Form Ganti Sandi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $error_password = 'Semua kolom kata sandi wajib diisi!';
    } elseif (strlen($new_password) < 6) {
        $error_password = 'Kata sandi baru minimal harus terdiri dari 6 karakter!';
    } elseif ($new_password !== $confirm_password) {
        $error_password = 'Konfirmasi kata sandi baru tidak cocok!';
    } else {
        // Ambil password lama (hashed) dari database
        try {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
            $stmt->execute(['id' => $user_id]);
            $current_user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($current_user && password_verify($old_password, $current_user['password'])) {
                // Password lama cocok, hash password baru
                $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update password baru di database
                $update_pw_stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
                $update_pw_stmt->execute([
                    'password' => $hashed_new_password,
                    'id' => $user_id
                ]);

                $success_password = 'Kata sandi Anda berhasil diperbarui!';
            } else {
                $error_password = 'Kata sandi saat ini salah!';
            }
        } catch (PDOException $e) {
            $error_password = 'Gagal mengganti kata sandi: ' . $e->getMessage();
        }
    }
}

// Buat inisial untuk avatar profil
$name_parts = explode(' ', $user['name']);
$initial = strtoupper(substr($name_parts[0], 0, 1));
if (count($name_parts) > 1) {
    $initial .= strtoupper(substr($name_parts[1], 0, 1));
}

// Ambil data pengajuan jual gadget dari database untuk pengguna saat ini
$user_submissions = [];
try {
    $submissions_stmt = $pdo->prepare("SELECT * FROM gadget_submissions WHERE user_id = :user_id ORDER BY id DESC");
    $submissions_stmt->execute(['user_id' => $user_id]);
    $user_submissions = $submissions_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Abaikan kesalahan dan biarkan kosong
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Pengaturan Pengguna - CekGadget</title>
    <!-- CSS style and settings stylesheet -->
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="assets/css/settings.css" />
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body class="settings-page">
    <!-- Glowing Blobs -->
    <div class="settings-glow-1"></div>
    <div class="settings-glow-2"></div>

    <!-- Navigation Header -->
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
    <main class="container settings-container">
        
        <!-- Header Title -->
        <header class="settings-header">
            <h1>Pengaturan Akun</h1>
            <p>Kelola profil pribadi, kredensial keamanan, dan preferensi akun Anda.</p>
        </header>

        <!-- Two Column Layout -->
        <div class="settings-grid">
            
            <!-- Left Column: User Profile Overview Card -->
            <aside class="settings-sidebar glass">
                <div class="profile-avatar-wrapper">
                    <div class="profile-avatar-placeholder">
                        <?= htmlspecialchars($initial) ?>
                    </div>
                </div>
                <div class="profile-meta">
                    <h3><?= htmlspecialchars($user['name']) ?></h3>
                    <p><?= htmlspecialchars($user['email']) ?></p>
                    <span class="profile-badge"><i class="fa-solid fa-shield-halved"></i> Akun Pengguna</span>
                </div>

                <div class="sidebar-menu">
                    <a href="#" class="sidebar-menu-item active">
                        <i class="fa-solid fa-circle-user"></i> Detail Profil
                    </a>
                    <a href="index.php" class="sidebar-menu-item">
                        <i class="fa-solid fa-house"></i> Kembali ke Beranda
                    </a>
                    <a href="logout.php" class="sidebar-menu-item" style="color: #fca5a5;">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar dari Akun
                    </a>
                </div>
            </aside>

            <!-- Right Column: Settings Update Forms -->
            <section class="settings-main">
                
                <!-- Card 1: Profile Information -->
                <div class="settings-card glass">
                    <h2><i class="fa-solid fa-user-gear"></i> Informasi Profil</h2>
                    <p class="card-subtitle">Ubah informasi dasar akun CekGadget Anda.</p>

                    <!-- Alert Info -->
                    <?php if (!empty($error_profile)): ?>
                        <div class="settings-alert alert-danger alert">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <div><?= htmlspecialchars($error_profile) ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($success_profile)): ?>
                        <div class="settings-alert alert-success alert">
                            <i class="fa-solid fa-circle-check"></i>
                            <div><?= htmlspecialchars($success_profile) ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="settings.php" method="POST">
                        <div class="form-row">
                            <div class="settings-input-group">
                                <label for="profile-name">Nama Lengkap</label>
                                <input type="text" name="name" id="profile-name" value="<?= htmlspecialchars($user['name']) ?>" required />
                            </div>
                            <div class="settings-input-group">
                                <label for="profile-email">Alamat Email</label>
                                <input type="email" name="email" id="profile-email" value="<?= htmlspecialchars($user['email']) ?>" required />
                            </div>
                        </div>

                        <div class="form-row" style="margin-top: 10px;">
                            <div class="settings-input-group">
                                <label>Terdaftar Sejak</label>
                                <input type="text" value="<?= date('d M Y, H:i', strtotime($user['created_at'])) ?>" readonly />
                            </div>
                            <div class="settings-input-group">
                                <label>ID Akun</label>
                                <input type="text" value="CG-USER-<?= sprintf('%04d', $user['id']) ?>" readonly />
                            </div>
                        </div>

                        <div class="settings-btn-row">
                            <button type="submit" name="update_profile" class="btn btn-primary settings-btn">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Profil
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Card 2: Security & Password Management -->
                <div class="settings-card glass">
                    <h2><i class="fa-solid fa-key"></i> Keamanan Kata Sandi</h2>
                    <p class="card-subtitle">Perbarui kata sandi Anda secara berkala agar akun tetap aman.</p>

                    <!-- Alert Info -->
                    <?php if (!empty($error_password)): ?>
                        <div class="settings-alert alert-danger alert">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <div><?= htmlspecialchars($error_password) ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($success_password)): ?>
                        <div class="settings-alert alert-success alert">
                            <i class="fa-solid fa-circle-check"></i>
                            <div><?= htmlspecialchars($success_password) ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="settings.php" method="POST">
                        <div class="settings-input-group">
                            <label for="old-password">Kata Sandi Saat Ini</label>
                            <div class="password-input-container input-group">
                                <input type="password" name="old_password" id="old-password" class="password-field" placeholder=" " required />
                                <i class="fa-solid fa-eye-slash password-toggle" id="old-pass-toggle" onclick="togglePassword('old-password', 'old-pass-toggle')"></i>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="settings-input-group">
                                <label for="new-password">Kata Sandi Baru</label>
                                <div class="password-input-container input-group">
                                    <input type="password" name="new_password" id="new-password" class="password-field" placeholder=" " required />
                                    <i class="fa-solid fa-eye-slash password-toggle" id="new-pass-toggle" onclick="togglePassword('new-password', 'new-pass-toggle')"></i>
                                </div>
                            </div>
                            <div class="settings-input-group">
                                <label for="confirm-password">Konfirmasi Kata Sandi Baru</label>
                                <div class="password-input-container input-group">
                                    <input type="password" name="confirm_password" id="confirm-password" class="password-field" placeholder=" " required />
                                    <i class="fa-solid fa-eye-slash password-toggle" id="confirm-pass-toggle" onclick="togglePassword('confirm-password', 'confirm-pass-toggle')"></i>
                                </div>
                            </div>
                        </div>

                        <div class="settings-btn-row">
                            <button type="submit" name="change_password" class="btn btn-primary settings-btn">
                                <i class="fa-solid fa-shield"></i> Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Card 3: User Trade-in Submissions List -->
                <div class="settings-card glass">
                    <h2><i class="fa-solid fa-handshake"></i> Riwayat Pengajuan Jual Gadget</h2>
                    <p class="card-subtitle">Pantau status penawaran trade-in dan gadget yang Anda ajukan untuk dijual.</p>

                    <div class="submissions-table-container">
                        <?php if (count($user_submissions) > 0): ?>
                            <table class="submissions-table">
                                <thead>
                                    <tr>
                                        <th>ID Pengajuan</th>
                                        <th>Gadget</th>
                                        <th>Harga Harapan</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($user_submissions as $sub): ?>
                                        <tr>
                                            <td style="font-weight: 700; color: var(--primary-color);">
                                                #CG-SELL-<?= 10000 + $sub['id'] ?>
                                            </td>
                                            <td>
                                                <div style="font-weight: 600;"><?= htmlspecialchars($sub['gadget_name']) ?></div>
                                                <div style="font-size: 0.85rem; color: var(--text-muted);">
                                                    <?= htmlspecialchars($sub['storage']) ?> | <?= htmlspecialchars($sub['color']) ?>
                                                </div>
                                            </td>
                                            <td style="font-weight: 600; color: #10b981;">
                                                Rp <?= number_format($sub['expected_price'], 0, ',', '.') ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $statusClass = 'status-pending';
                                                $statusText = $sub['status'];
                                                if (strtolower($sub['status']) === 'disetujui' || strtolower($sub['status']) === 'approved') {
                                                    $statusClass = 'status-approved';
                                                    $statusText = 'Disetujui';
                                                } elseif (strtolower($sub['status']) === 'ditolak' || strtolower($sub['status']) === 'rejected') {
                                                    $statusClass = 'status-rejected';
                                                    $statusText = 'Ditolak';
                                                } else {
                                                    $statusText = 'Tertunda';
                                                }
                                                ?>
                                                <span class="status-badge <?= $statusClass ?>">
                                                    <i class="fa-solid <?= $statusClass === 'status-approved' ? 'fa-circle-check' : ($statusClass === 'status-rejected' ? 'fa-circle-xmark' : 'fa-circle-minus') ?>"></i>
                                                    <?= htmlspecialchars($statusText) ?>
                                                </span>
                                            </td>
                                            <td style="font-size: 0.85rem; color: var(--text-muted);">
                                                <?= date('d M Y', strtotime($sub['created_at'])) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-submissions">
                                <i class="fa-solid fa-mobile-screen-button"></i>
                                <p style="margin-bottom: 15px;">Anda belum pernah mengajukan penjualan gadget.</p>
                                <a href="sell.php" class="btn btn-primary btn-sm" style="display: inline-block;">
                                    <i class="fa-solid fa-handshake"></i> Jual Gadget Sekarang
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </section>
        </div>
    </main>

    <!-- JavaScript Actions -->
    <script>
        // Password visibility toggler
        function togglePassword(inputId, toggleId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(toggleId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        }
    </script>
</body>

</html>
