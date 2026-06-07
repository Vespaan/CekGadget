<?php
session_start();
require_once 'config.php';

// Ambil parameter redirect jika ada
$redirect_url = trim($_GET['redirect'] ?? $_POST['redirect'] ?? 'index.php');
// Jaga-jaga untuk menghindari open redirect vulnerability, pastikan redirect lokal
if (strpos($redirect_url, 'http') === 0 || strpos($redirect_url, '//') === 0) {
    $redirect_url = 'index.php';
}

// Jika pengguna sudah masuk, arahkan ke halaman tujuan redirect atau utama
if (isset($_SESSION['user_id'])) {
    header("Location: " . $redirect_url);
    exit;
}

$error_msg = '';
$success_msg = '';
$active_tab = 'login'; // Tab aktif default

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['register'])) {
        $active_tab = 'register';
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
            $error_msg = 'Semua kolom pendaftaran wajib diisi!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'Format alamat email tidak valid!';
        } elseif (strlen($password) < 6) {
            $error_msg = 'Kata sandi minimal harus terdiri dari 6 karakter!';
        } elseif ($password !== $confirm_password) {
            $error_msg = 'Konfirmasi kata sandi tidak cocok!';
        } else {
            try {
                // Periksa apakah email sudah terdaftar
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
                $stmt->execute(['email' => $email]);
                if ($stmt->fetch()) {
                    $error_msg = 'Email tersebut sudah terdaftar. Silakan gunakan email lain atau masuk.';
                } else {
                    // Simpan pengguna baru ke database
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $insert_stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (:name, :email, :password)");
                    $insert_stmt->execute([
                        'name' => $name,
                        'email' => $email,
                        'password' => $hashed_password
                    ]);
                    $success_msg = 'Registrasi berhasil! Silakan masuk menggunakan akun baru Anda.';
                    $active_tab = 'login'; // Pindahkan tab ke login setelah sukses
                }
            } catch (PDOException $e) {
                $error_msg = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['login'])) {
        $active_tab = 'login';
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error_msg = 'Email dan kata sandi harus diisi!';
        } else {
            try {
                // Temukan pengguna berdasarkan email
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    // Berhasil login
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    
                    // Arahkan ke redirect URL
                    header("Location: " . $redirect_url);
                    exit;
                } else {
                    $error_msg = 'Email atau kata sandi Anda salah!';
                }
            } catch (PDOException $e) {
                $error_msg = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Masuk / Daftar - CekGadget</title>
    <!-- Base styles and styling for Auth -->
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="assets/css/auth.css" />
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body class="auth-page">
    <!-- Moving backgrounds glow effects -->
    <div class="auth-glow-1"></div>
    <div class="auth-glow-2"></div>

    <!-- Back button -->
    <a href="index.php" class="back-to-home">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
    </a>

    <!-- Glassmorphic Auth Card -->
    <div id="authCard" class="auth-card glass <?= $active_tab === 'register' ? 'show-register' : '' ?>">
        
        <!-- Logo -->
        <div class="auth-logo">
            <i class="fa-solid fa-mobile-screen"></i> CekGadget
        </div>

        <!-- Sliding Tabs Switch -->
        <div class="auth-tabs">
            <div id="tabLogin" class="tab-btn <?= $active_tab === 'login' ? 'active' : '' ?>">Masuk</div>
            <div id="tabRegister" class="tab-btn <?= $active_tab === 'register' ? 'active' : '' ?>">Daftar</div>
            <div class="tab-indicator"></div>
        </div>

        <!-- Alerts -->
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= htmlspecialchars($error_msg) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <div><?= htmlspecialchars($success_msg) ?></div>
            </div>
        <?php endif; ?>

        <!-- Form Slider Viewport -->
        <div class="auth-forms-slider-container" style="overflow: hidden;">
            <div class="auth-forms-slider">
                
                <!-- Login Form Section -->
                <div class="auth-form-section">
                    <form action="auth.php" method="POST" class="auth-form">
                        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect_url) ?>" />
                        <h2>Selamat Datang Kembali</h2>
                        <p class="subtitle">Silakan masuk ke akun CekGadget Anda.</p>
                        
                        <div class="input-group">
                            <input type="email" name="email" id="login-email" placeholder=" " value="<?= $active_tab === 'login' && isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required />
                            <label for="login-email">Alamat Email</label>
                        </div>
                        
                        <div class="input-group">
                            <input type="password" name="password" id="login-password" class="password-field" placeholder=" " required />
                            <label for="login-password">Kata Sandi</label>
                            <i class="fa-solid fa-eye-slash password-toggle" id="login-pass-toggle" onclick="togglePassword('login-password', 'login-pass-toggle')"></i>
                        </div>

                        <div class="form-options">
                            <label class="remember-me">
                                <input type="checkbox" name="remember" />
                                Ingat Saya
                            </label>
                            <a href="#" class="forgot-pass-link" onclick="alert('Fitur reset kata sandi sedang dalam pengembangan.')">Lupa Kata Sandi?</a>
                        </div>

                        <button type="submit" name="login" class="btn btn-primary auth-btn">
                            Masuk <i class="fa-solid fa-right-to-bracket"></i>
                        </button>
                        
                        <div class="social-divider">atau masuk dengan</div>

                        <div class="social-login-grid">
                            <button type="button" class="social-btn" onclick="alert('Fitur login Google sedang dalam pengembangan.')">
                                <i class="fa-brands fa-google" style="color: #ea4335;"></i> Google
                            </button>
                            <button type="button" class="social-btn" onclick="alert('Fitur login Apple sedang dalam pengembangan.')">
                                <i class="fa-brands fa-apple"></i> Apple
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Registration Form Section -->
                <div class="auth-form-section">
                    <form action="auth.php" method="POST" class="auth-form">
                        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect_url) ?>" />
                        <h2>Buat Akun Baru</h2>
                        <p class="subtitle">Daftarkan akun CekGadget Anda sekarang.</p>

                        <div class="input-group">
                            <input type="text" name="name" id="reg-name" placeholder=" " value="<?= $active_tab === 'register' && isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" required />
                            <label for="reg-name">Nama Lengkap</label>
                        </div>

                        <div class="input-group">
                            <input type="email" name="email" id="reg-email" placeholder=" " value="<?= $active_tab === 'register' && isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required />
                            <label for="reg-email">Alamat Email</label>
                        </div>

                        <div class="input-group">
                            <input type="password" name="password" id="reg-password" class="password-field" placeholder=" " required />
                            <label for="reg-password">Kata Sandi</label>
                            <i class="fa-solid fa-eye-slash password-toggle" id="reg-pass-toggle" onclick="togglePassword('reg-password', 'reg-pass-toggle')"></i>
                        </div>

                        <div class="input-group">
                            <input type="password" name="confirm_password" id="reg-confirm-password" class="password-field" placeholder=" " required />
                            <label for="reg-confirm-password">Konfirmasi Kata Sandi</label>
                            <i class="fa-solid fa-eye-slash password-toggle" id="reg-confirm-pass-toggle" onclick="togglePassword('reg-confirm-password', 'reg-confirm-pass-toggle')"></i>
                        </div>

                        <button type="submit" name="register" class="btn btn-primary auth-btn">
                            Daftar Sekarang <i class="fa-solid fa-user-plus"></i>
                        </button>

                        <div class="social-divider">atau daftar dengan</div>

                        <div class="social-login-grid">
                            <button type="button" class="social-btn" onclick="alert('Fitur daftar Google sedang dalam pengembangan.')">
                                <i class="fa-brands fa-google" style="color: #ea4335;"></i> Google
                            </button>
                            <button type="button" class="social-btn" onclick="alert('Fitur daftar Apple sedang dalam pengembangan.')">
                                <i class="fa-brands fa-apple"></i> Apple
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>

        <!-- Footer terms info -->
        <div class="auth-footer">
            Dengan melanjutkan, Anda menyetujui <a href="#">Syarat Layanan</a> dan <a href="#">Kebijakan Privasi</a> kami.
        </div>
    </div>

    <!-- JavaScript Actions -->
    <script>
        const authCard = document.getElementById('authCard');
        const tabLogin = document.getElementById('tabLogin');
        const tabRegister = document.getElementById('tabRegister');

        // Event listener to switch to Register form
        tabRegister.addEventListener('click', () => {
            authCard.classList.add('show-register');
            tabLogin.classList.remove('active');
            tabRegister.classList.add('active');
        });

        // Event listener to switch to Login form
        tabLogin.addEventListener('click', () => {
            authCard.classList.remove('show-register');
            tabRegister.classList.remove('active');
            tabLogin.classList.add('active');
        });

        // Password visibility toggler helper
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
