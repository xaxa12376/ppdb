<?php
// Filename: login.php
session_start(); // Pastikan session dimulai di paling atas
require 'config/koneksi.php';

$error = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(); // Data disimpan di variabel $user

        // Cek apakah user ditemukan
        if ($user) {
            // Cek Password
            if (password_verify($password, $user['password'])) {
                // Set Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['nama'] = $user['nama'] ?? $user['username']; // Pakai username jika nama kosong
                
                // LOGIKA REDIRECT (Gunakan $user, BUKAN $data)
                if ($user['role'] == 'admin') {
                    header("Location: admin/dashboard.php");
                    exit;
                } else if ($user['role'] == 'petugas') {
                    // Petugas diarahkan ke dashboard admin
                    header("Location: admin/dashboard.php"); 
                    exit;
                } else if ($user['role'] == 'siswa') {
                    header("Location: siswa/dashboard.php");
                    exit;
                } else {
                    $error = "Role tidak dikenali!";
                }
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan!";
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PPDB MTs Nurul Huda</title>
    <!-- FontAwesome & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Reset & Base */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        body {
            /* Background disamakan dengan halaman Index (Hero Section) */
            background: linear-gradient(rgba(15, 81, 50, 0.85), rgba(25, 135, 84, 0.7)), url('assets/img/school_bg.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed; /* Agar background tetap saat discroll (jika ada scroll) */
            
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow-x: hidden;
            position: relative;
            padding: 20px;
        }

        /* Watermark Background Text */
        .bg-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 10vw; 
            font-weight: 900;
            color: rgba(255, 255, 255, 0.1);
            white-space: nowrap;
            z-index: 0;
            pointer-events: none;
            user-select: none;
            text-transform: uppercase;
        }

        /* Login Card */
        .login-card {
            background: rgba(255, 255, 255, 0.95); /* Sedikit transparan agar background terlihat samar */
            padding: 50px 40px 40px 40px; 
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
            text-align: center;
            position: relative;
            z-index: 1; 
            margin-top: 60px; 
            overflow: visible !important; 
            backdrop-filter: blur(5px); /* Efek blur di belakang kartu */
        }

        /* Logo Styling Fixed */
        .logo-container {
            width: 110px;
            height: 110px;
            background: white;
            border-radius: 50%;
            /* Posisi Absolute agar 'mengambang' di atas border card */
            position: absolute; 
            top: -55px; 
            left: 50%;
            transform: translateX(-50%);
            
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border: 5px solid #198754;
            z-index: 100; 
        }
        
        .logo-img {
            width: 70px;
            height: auto;
            object-fit: contain;
        }

        h2 { 
            color: #0f5132; 
            font-weight: 700; 
            margin-top: 40px; 
            margin-bottom: 5px; 
            font-size: 1.8rem; 
        }
        
        p.subtitle { color: #6c757d; font-size: 0.9rem; margin-bottom: 30px; }

        /* Form Elements */
        .form-group { text-align: left; margin-bottom: 20px; }
        
        .form-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
            display: block;
        }

        /* Wrapper Input */
        .input-wrapper {
            position: relative;
            width: 100%;
        }

        /* Icon di Kiri */
        .input-icon-left {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
            font-size: 1.1rem;
            z-index: 2;
        }

        /* Icon di Kanan */
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            cursor: pointer;
            z-index: 3;
            padding: 5px;
        }

        .form-control {
            width: 100%;
            padding: 14px 45px 14px 45px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 0.95rem; 
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .form-control:focus {
            border-color: #198754;
            background: white;
            outline: none;
            box-shadow: 0 0 0 4px rgba(25, 135, 84, 0.1);
        }

        .form-control:focus + .input-icon-left { color: #198754; }

        /* Button */
        .btn-primary {
            width: 100%;
            padding: 15px;
            background: linear-gradient(45deg, #0f5132, #198754);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 4px 10px rgba(25, 135, 84, 0.3);
            margin-top: 10px;
        }

        .btn-primary:hover {
            background: linear-gradient(45deg, #0a3622, #146c43);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(25, 135, 84, 0.4);
        }

        /* Links */
        .links { margin-top: 25px; font-size: 0.9rem; color: #6c757d; }
        .links a { color: #198754; text-decoration: none; font-weight: 600; }
        .links a:hover { text-decoration: underline; }

        /* Alert */
        .alert {
            padding: 12px;
            background: #f8d7da;
            color: #842029;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            border: 1px solid #f5c2c7;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Responsive Text */
        @media (max-width: 768px) {
            .bg-text { 
                font-size: 15vw; 
                white-space: normal; 
                line-height: 1.2; 
                text-align: center;
                opacity: 0.05; 
            }
            .login-card {
                padding: 50px 20px 30px 20px;
                margin-top: 70px;
            }
            h2 { font-size: 1.5rem; margin-top: 30px; }
            .form-control { font-size: 16px; }
        }
    </style>
</head>
<body>
    <!-- Background Watermark -->
    <div class="bg-text">MTS NURUL HUDA</div>

    <div class="login-card">
        <!-- Logo (Dengan Fallback Icon jika gambar gagal load) -->
        <div class="logo-container">
            <img src="assets/img/logo.png" alt="Logo" class="logo-img" onerror="this.style.display='none'; document.getElementById('fallback-icon').style.display='block';">
            <i id="fallback-icon" class="fa-solid fa-school" style="display:none; font-size: 40px; color: #198754;"></i>
        </div>
        
        <h2>Selamat Datang</h2>
        <p class="subtitle">Login untuk mengakses PPDB</p>
        
        <?php if(!empty($error)): ?>
            <div class="alert">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['registered'])): ?>
            <div class="alert" style="background:#d1e7dd; color:#0f5132; border-color:#badbcc;">
                <i class="fa-solid fa-check-circle"></i> Pendaftaran berhasil! Silakan login.
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <!-- USERNAME -->
            <div class="form-group">
                <label>Username</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-user input-icon-left"></i>
                    <input type="text" name="username" class="form-control" placeholder="Username" required autocomplete="off">
                </div>
            </div>
            
            <!-- PASSWORD -->
            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock input-icon-left"></i>
                    
                    <!-- INPUT PASSWORD -->
                    <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Password" required>
                    
                    <!-- ICON MATA -->
                    <i class="fa-solid fa-eye toggle-password" onclick="togglePassword()" id="eyeIcon"></i>
                </div>
            </div>
            
            <button type="submit" name="login" class="btn-primary">MASUK</button>
        </form>
        
        <div class="links">
            Belum punya akun? <a href="daftar.php">Daftar disini</a><br>
            <a href="index.php" style="font-size:0.8rem; display:inline-block; margin-top:15px; color:#adb5bd; border:1px solid #dee2e6; padding:5px 15px; border-radius:20px;">&larr; Kembali ke Beranda</a>
        </div>
    </div>

    <script>
        function togglePassword() {
            var input = document.getElementById("passwordInput");
            var icon = document.getElementById("eyeIcon");
            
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
</body>
</html>