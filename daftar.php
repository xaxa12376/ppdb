<?php
// Filename: daftar.php

// 1. Aktifkan Error Reporting (Agar tidak blank page jika ada error)
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'config/koneksi.php';

$error = '';
$success = '';

// 2. Proses Saat Tombol Daftar Ditekan
if (isset($_POST['register'])) {
    // FIX: Gunakan ?? '' untuk mencegah error jika input tidak terkirim/kosong
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? ''); 
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $role = 'siswa'; // Default role pendaftar

    // Validasi Input Kosong
    if (empty($nama) || empty($username) || empty($email) || empty($password)) {
        $error = "Semua kolom wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        try {
            // 3. Cek apakah username atau email sudah ada
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->rowCount() > 0) {
                $error = "Username atau Email sudah terdaftar! Silakan gunakan yang lain.";
            } else {
                // 4. Insert ke tabel users (Tambahkan kolom email)
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (nama, username, email, password, role) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute([$nama, $username, $email, $hashed_password, $role])) {
                    // Redirect ke login dengan pesan sukses
                    header("Location: login.php?registered=1");
                    exit;
                } else {
                    $error = "Terjadi kesalahan saat menyimpan data.";
                }
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Siswa Baru - PPDB</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            background: linear-gradient(rgba(15, 81, 50, 0.85), rgba(25, 135, 84, 0.7)), url('assets/img/school_bg.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen py-10 px-4">

    <div class="glass-effect p-8 rounded-xl shadow-2xl w-full max-w-lg border-t-4 border-green-600">
        <div class="text-center mb-6">
            <h2 class="text-3xl font-bold text-green-800 mb-2">Formulir Akun Siswa</h2>
            <p class="text-gray-600 text-sm">Buat akun untuk mengakses Dashboard PPDB & Mengisi Biodata</p>
        </div>

        <!-- Tampilkan Error Jika Ada -->
        <?php if($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm flex items-start">
                <i class="fas fa-exclamation-circle mr-2 mt-1"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- Nama Lengkap -->
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Nama Lengkap Calon Siswa</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="fas fa-id-card"></i>
                    </span>
                    <input class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" 
                           type="text" name="nama" placeholder="Sesuai Ijazah / Akta" required value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>">
                </div>
            </div>

            <!-- Username -->
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Username (untuk Login)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="fas fa-user"></i>
                    </span>
                    <input class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" 
                           type="text" name="username" placeholder="Contoh: ahmad2024" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>
                <p class="text-xs text-gray-500 mt-1">* Gunakan huruf dan angka tanpa spasi.</p>
            </div>

            <!-- Email (BARU DITAMBAHKAN) -->
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Alamat Email</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <input class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" 
                           type="email" name="email" placeholder="contoh@email.com" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>
            </div>

            <!-- Password Row -->
            <div class="flex flex-col md:flex-row gap-4 mb-6">
                <div class="w-full">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" 
                               type="password" name="password" placeholder="******" required>
                    </div>
                </div>
                <div class="w-full">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Ulangi Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <i class="fas fa-check-double"></i>
                        </span>
                        <input class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" 
                               type="password" name="confirm_password" placeholder="******" required>
                    </div>
                </div>
            </div>

            <!-- Tombol Daftar -->
            <button class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg shadow-lg transform transition hover:-translate-y-1 focus:outline-none focus:ring-2 focus:ring-green-500 flex justify-center items-center gap-2" 
                    type="submit" name="register">
                <i class="fas fa-user-plus"></i> Buat Akun Pendaftaran
            </button>

            <!-- Link Login -->
            <div class="mt-6 text-center pt-4 border-t border-gray-200">
                <p class="text-gray-600 text-sm">Sudah punya akun?</p>
                <a class="inline-block font-bold text-green-700 hover:text-green-900 mt-1" href="login.php">
                    <i class="fas fa-sign-in-alt mr-1"></i> Login Disini
                </a>
            </div>
        </form>
    </div>

</body>
</html>