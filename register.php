<?php
// Filename: register.php
require 'config/koneksi.php';

// --- LOGIC 1: CEK GELOMBANG AKTIF ---
$stmtGel = $pdo->query("SELECT * FROM gelombang WHERE status = 'Aktif' AND CURDATE() BETWEEN tanggal_buka AND tanggal_tutup LIMIT 1");
$gelombangAktif = $stmtGel->fetch();
$pendaftaranBuka = ($gelombangAktif) ? true : false;

// --- LOGIC 2: PROSES REGISTER ---
if (isset($_POST['register'])) {
    if (!$pendaftaranBuka) {
        echo "<script>alert('Maaf, pendaftaran sedang ditutup.'); window.location='register.php';</script>";
        exit;
    }

    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi Konfirmasi Password (PHP Side)
    if ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak sesuai!";
    } else {
        // Hash Password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (nama, username, email, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nama, $username, $email, $passwordHash]);
            
            // Redirect ke login.php dengan parameter sukses
            header("Location: login.php?registered=1"); 
            exit;
        } catch (PDOException $e) {
            // Cek apakah error karena duplikat username/email
            if ($e->getCode() == 23000) {
                $error = "Username atau Email sudah terdaftar! Gunakan yang lain.";
            } else {
                $error = "Terjadi kesalahan sistem: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - PPDB MTs Nurul Huda</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 20px; }
        .register-card { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 450px; text-align: center; }
        .logo-img { width: 90px; margin-bottom: 15px; }
        .form-group { text-align: left; margin-bottom: 15px; }
        .form-control { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; font-size: 14px; }
        .btn { width: 100%; padding: 12px; font-size: 16px; margin-top: 10px; cursor: pointer; border: none; border-radius: 5px; transition: background 0.3s; }
        .btn-primary { background-color: #006400; color: white; }
        .btn-primary:hover { background-color: #004d00; }
        .alert-closed { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb; margin-bottom: 20px; font-size: 0.9rem; }
        .gelombang-info { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px; font-size: 14px; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 14px; }
        .input-group { position: relative; }
        .toggle-pwd { position: absolute; right: 10px; top: 12px; cursor: pointer; color: #666; z-index: 2; }
    </style>
    <script>
        // Fungsi Validasi Hanya Huruf (Nama)
        function onlyLetters(input) {
            input.value = input.value.replace(/[^a-zA-Z\s]/g, '');
        }

        // Fungsi Validasi Password Sama
        function validatePassword() {
            var pass = document.getElementById("password").value;
            var confirm = document.getElementById("confirm_password").value;
            var msg = document.getElementById("msg");

            if (pass != confirm) {
                msg.style.display = "block";
                alert("Konfirmasi password tidak sesuai! Silakan cek kembali.");
                return false; // Mencegah form submit
            }
            msg.style.display = "none";
            return true;
        }

        // Fungsi Show/Hide Password
        function togglePwd(id, icon) {
            var input = document.getElementById(id);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                input.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }
    </script>
</head>
<body>
    <div class="register-card">
        <img src="assets/img/logo.png" alt="Logo Sekolah" class="logo-img" onerror="this.style.display='none'">
        <h2 style="color: #006400; margin-top:0; margin-bottom: 5px;">Buat Akun Baru</h2>
        <p style="color: #666; margin-top:0; margin-bottom: 20px;">PPDB MTs Nurul Huda</p>

        <!-- LOGIKA TAMPILAN FORM -->
        <?php if(!$pendaftaranBuka): ?>
            
            <div class="alert-closed">
                <strong><i class="fa-solid fa-circle-xmark"></i> Pendaftaran Ditutup</strong><br>
                Saat ini tidak ada gelombang pendaftaran yang aktif. Silakan hubungi panitia.
            </div>

        <?php else: ?>
            
            <div class="gelombang-info">
                <i class="fa-solid fa-calendar-check"></i> Gelombang Aktif: <strong><?= htmlspecialchars($gelombangAktif['nama_gelombang']) ?></strong><br>
                <small>Buka hingga: <?= date('d F Y', strtotime($gelombangAktif['tanggal_tutup'])) ?></small>
            </div>

            <?php if(isset($error)) echo "<div class='alert-error'>$error</div>"; ?>
            
            <!-- Tambahkan onsubmit untuk validasi JS -->
            <form method="POST" action="register.php" onsubmit="return validatePassword()">
                <div class="form-group">
                    <label>Nama Lengkap Siswa (Huruf Saja)</label>
                    <!-- Validasi Huruf -->
                    <input type="text" name="nama" class="form-control" required placeholder="Contoh: Ahmad Rizki" oninput="onlyLetters(this)">
                </div>
                <div class="form-group">
                    <label>Username (untuk login)</label>
                    <input type="text" name="username" class="form-control" required placeholder="rizki123">
                </div>
                <div class="form-group">
                    <label>Email Aktif</label>
                    <input type="email" name="email" class="form-control" required placeholder="email@contoh.com">
                </div>
                
                <!-- PASSWORD -->
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control" required placeholder="Buat password">
                        <i class="fa-solid fa-eye toggle-pwd" onclick="togglePwd('password', this)"></i>
                    </div>
                </div>

                <!-- KONFIRMASI PASSWORD -->
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <div class="input-group">
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required placeholder="Ulangi password">
                        <i class="fa-solid fa-eye toggle-pwd" onclick="togglePwd('confirm_password', this)"></i>
                    </div>
                    <small id="msg" style="color:red; display:none;">Password tidak sama!</small>
                </div>

                <button type="submit" name="register" class="btn btn-primary">Daftar Sekarang</button>
            </form>

        <?php endif; ?>

        <hr style="margin: 20px 0; border: 0; border-top: 1px solid #eee;">
        
        <p style="margin-bottom: 10px; font-size: 14px;">
            Sudah punya akun? <a href="login.php" style="color: #006400; font-weight: bold; text-decoration:underline;">Login disini</a>
        </p>
        
        <a href="index.php" style="font-size: 13px; color: #666; text-decoration: none;">&larr; Kembali ke Beranda</a>
    </div>
</body>
</html>