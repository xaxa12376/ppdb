<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPDB Online - MTs Nurul Huda Sukaraja</title>
    <!-- FontAwesome & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Reset & Base */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background-color: #f8f9fa; color: #333; line-height: 1.6; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; }
        ul { list-style: none; }
        html { scroll-behavior: smooth; }

        /* Navbar Fixed */
        .navbar {
            background: rgba(255, 255, 255, 0.95); /* Transparan */
            padding: 0 5%;
            height: 80px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            transition: 0.3s;
            backdrop-filter: blur(10px);
        }

        .nav-brand { 
            display: flex; align-items: center; gap: 12px; 
            font-weight: 800; font-size: 1.4rem; color: #0f5132; 
        }
        .nav-brand img { height: 50px; width: auto; object-fit: contain; }

        .nav-links { display: flex; gap: 35px; align-items: center; }
        .nav-links a.link-text { 
            font-weight: 600; color: #555; transition: 0.3s; font-size: 1rem; position: relative; 
        }
        .nav-links a.link-text:hover { color: #198754; }
        .nav-links a.link-text::after {
            content: ''; position: absolute; width: 0; height: 2px; bottom: -5px; left: 0; 
            background-color: #198754; transition: 0.3s;
        }
        .nav-links a.link-text:hover::after { width: 100%; }

        .btn-login {
            background: linear-gradient(135deg, #198754, #0f5132); 
            color: white !important; 
            padding: 10px 25px; 
            border-radius: 50px; 
            font-weight: 600;
            transition: 0.3s;
            box-shadow: 0 4px 10px rgba(25, 135, 84, 0.3);
            display: flex; align-items: center; gap: 8px;
        }
        .btn-login:hover { transform: translateY(-3px); box-shadow: 0 6px 15px rgba(25, 135, 84, 0.4); }

        /* Hero Section */
        .hero {
            height: 100vh;
            background: linear-gradient(rgba(15, 81, 50, 0.85), rgba(25, 135, 84, 0.7)), url('assets/img/school_bg.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed; /* Parallax effect */
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding: 80px 20px 0; /* Tambah padding-top agar tidak ketutup navbar */
            position: relative;
        }
        
        /* Shape Divider */
        .custom-shape-divider-bottom-1689234857 {
            position: absolute; bottom: 0; left: 0; width: 100%; overflow: hidden; line-height: 0; transform: rotate(180deg);
        }
        .custom-shape-divider-bottom-1689234857 svg {
            position: relative; display: block; width: calc(138% + 1.3px); height: 80px;
        }
        .custom-shape-divider-bottom-1689234857 .shape-fill { fill: #FFFFFF; }

        .hero-content { max-width: 900px; animation: fadeIn Up 1s ease-out; position: relative; z-index: 10; }
        .hero-logo { width: 130px; margin-bottom: 25px; filter: drop-shadow(0 0 15px rgba(255,255,255,0.4)); animation: float 6s ease-in-out infinite; }
        
        .hero-content h1 { 
            font-size: 4rem; font-weight: 800; margin-bottom: 15px; 
            text-shadow: 2px 2px 10px rgba(0,0,0,0.3); line-height: 1.1; 
            letter-spacing: -1px;
        }
        .hero-content p { font-size: 1.3rem; margin-bottom: 40px; color: #e9ecef; font-weight: 300; max-width: 700px; margin-left: auto; margin-right: auto; }
        
        .btn-cta {
            padding: 16px 40px; background: #ffc107; color: #0f5132; font-weight: 800; 
            border-radius: 50px; font-size: 1.1rem; transition: 0.3s; 
            display: inline-flex; align-items: center; gap: 10px; 
            box-shadow: 0 5px 20px rgba(255, 193, 7, 0.5); text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-cta:hover { background: #ffca2c; transform: scale(1.05) translateY(-3px); box-shadow: 0 8px 25px rgba(255, 193, 7, 0.6); }

        /* Features Section */
        .features { padding: 100px 10%; text-align: center; background: white; position: relative; }
        .section-title { font-size: 2.5rem; font-weight: 800; color: #0f5132; margin-bottom: 15px; display: inline-block; position: relative; }
        .section-title::after { content: ''; display: block; width: 60px; height: 5px; background: #ffc107; margin: 15px auto 0; border-radius: 5px; }
        .section-desc { color: #666; margin-bottom: 70px; font-size: 1.1rem; max-width: 600px; margin-left: auto; margin-right: auto; }
        
        .feature-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 40px; }
        .feature-card { 
            padding: 50px 30px; border-radius: 20px; background: #fff; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.08); transition: 0.4s; 
            border: 1px solid transparent; position: relative; overflow: hidden;
        }
        .feature-card::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 5px; 
            background: linear-gradient(90deg, #198754, #ffc107); transition: 0.4s;
        }
        .feature-card:hover { transform: translateY(-15px); border-color: #f0f0f0; box-shadow: 0 20px 50px rgba(25, 135, 84, 0.15); }
        .feature-icon { 
            width: 90px; height: 90px; line-height: 90px; border-radius: 50%; 
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9); color: #198754; 
            font-size: 2.5rem; margin: 0 auto 30px; transition: 0.4s; 
            box-shadow: 0 5px 15px rgba(25, 135, 84, 0.1);
        }
        .feature-card:hover .feature-icon { background: linear-gradient(135deg, #198754, #0f5132); color: white; transform: rotateY(180deg); }
        .feature-card h3 { margin-bottom: 15px; color: #333; font-size: 1.4rem; font-weight: 700; }

        /* Alur Pendaftaran */
        .alur { padding: 100px 10%; background: #f0fdf4; position: relative; overflow: hidden; }
        
        /* Decorative Blob */
        .blob { position: absolute; width: 500px; height: 500px; background: rgba(25, 135, 84, 0.05); border-radius: 50%; z-index: 0; filter: blur(50px); }
        .blob-1 { top: -100px; left: -100px; }
        .blob-2 { bottom: -100px; right: -100px; }

        .timeline { position: relative; max-width: 900px; margin: 0 auto; z-index: 10; }
        .timeline::before { 
            content: ''; position: absolute; left: 34px; top: 0; bottom: 0; width: 3px; 
            background: #d1e7dd; border-radius: 3px;
        }
        
        .timeline-item { display: flex; gap: 40px; margin-bottom: 50px; position: relative; }
        .timeline-number { 
            width: 70px; height: 70px; background: white; color: #198754; 
            border-radius: 50%; display: flex; align-items: center; justify-content: center; 
            font-weight: 800; font-size: 1.8rem; flex-shrink: 0; z-index: 2; 
            border: 4px solid #198754; box-shadow: 0 0 0 5px #f0fdf4; 
            transition: 0.3s;
        }
        .timeline-item:hover .timeline-number { background: #198754; color: white; border-color: white; transform: scale(1.1); }
        
        .timeline-content { 
            background: white; padding: 30px; border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.05); flex: 1; 
            border-left: 5px solid #ffc107; transition: 0.3s;
        }
        .timeline-item:hover .timeline-content { transform: translateX(10px); }
        .timeline-content h4 { color: #0f5132; margin-bottom: 10px; font-size: 1.3rem; font-weight: 700; }

        /* Footer */
        footer { background: #111827; color: #9ca3af; padding: 80px 10% 30px; position: relative; overflow: hidden; }
        .footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 60px; margin-bottom: 60px; position: relative; z-index: 10; }
        .footer-logo { display: flex; align-items: center; gap: 15px; color: white; font-weight: 800; font-size: 1.6rem; margin-bottom: 25px; }
        .footer-logo img { height: 50px; }
        .footer-links li { margin-bottom: 15px; }
        .footer-links a { transition: 0.3s; font-size: 1rem; display: flex; align-items: center; gap: 10px; }
        .footer-links a:hover { color: #38bdf8; padding-left: 5px; }
        .copyright { text-align: center; border-top: 1px solid #1f2937; padding-top: 30px; font-size: 0.9rem; position: relative; z-index: 10; }

        /* Animations */
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-15px); } }

        /* Responsive Mobile */
        @media (max-width: 768px) {
            .navbar { padding: 0 20px; height: 70px; }
            .nav-brand { font-size: 1.1rem; }
            .nav-brand img { height: 35px; }
            .nav-links { display: none; } /* Hide menu on mobile for now */
            
            .hero { padding-top: 70px; }
            .hero-content h1 { font-size: 2.2rem; margin-bottom: 20px; }
            .hero-content p { font-size: 1rem; margin-bottom: 30px; }
            .hero-logo { width: 100px; }
            
            .features, .alur { padding: 60px 20px; }
            .section-title { font-size: 1.8rem; }
            
            .timeline::before { left: 29px; }
            .timeline-number { width: 60px; height: 60px; font-size: 1.5rem; }
            .timeline-item { gap: 20px; }
            .timeline-content { padding: 20px; }
            
            .footer-grid { gap: 40px; }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-brand">
            <img src="assets/img/logo.png" alt="Logo" onerror="this.style.display='none'">
            <span>MTs Nurul Huda</span>
        </div>
        <div class="nav-links">
            <a href="#beranda" class="link-text">Beranda</a>
            <a href="#fitur" class="link-text">Keunggulan</a>
            <a href="#alur" class="link-text">Alur Daftar</a>
            <a href="login.php" class="btn-login"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="beranda">
        <div class="hero-content">
            <img src="assets/img/logo.png" alt="Logo Sekolah" class="hero-logo" onerror="this.style.display='none'">
            <h1>SPMB ONLINE</h1>
            <p>Sistem Penerimaan Siswa Baru MTs Nurul Huda Sukaraja<br>Mewujudkan Generasi Cerdas, Berakhlak Mulia, dan Berprestasi</p>
            <a href="register.php" class="btn-cta">Daftar Sekarang <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        
        <!-- Gelombang Divider -->
        <div class="custom-shape-divider-bottom-1689234857">
            <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" class="shape-fill"></path>
            </svg>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="fitur">
        <h2 class="section-title">Keunggulan Kami</h2>
        <p class="section-desc">Fasilitas dan program unggulan untuk menunjang prestasi siswa.</p>
        
        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-book-quran"></i></div>
                <h3>Tahfidz Al-Qur'an</h3>
                <p>Program hafalan intensif dengan target minimal juz 30 dan juz 1.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-laptop-code"></i></div>
                <h3>Digital Learning</h3>
                <p>Pembelajaran modern berbasis teknologi informasi dan komputer.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-hands-holding-child"></i></div>
                <h3>Karakter Islami</h3>
                <p>Pembinaan akhlak mulia dan pembiasaan ibadah harian.</p>
            </div>
        </div>
    </section>

    <!-- Alur Pendaftaran -->
    <section class="alur" id="alur">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
        
        <div style="text-align: center; margin-bottom: 60px; position: relative; z-index: 10;">
            <h2 class="section-title">Alur Pendaftaran</h2>
            <p class="section-desc">Ikuti langkah mudah berikut untuk menjadi bagian dari kami.</p>
        </div>
        
        <div class="timeline">
            <div class="timeline-item">
                <div class="timeline-number">1</div>
                <div class="timeline-content">
                    <h4>Buat Akun</h4>
                    <p>Klik tombol "Daftar Sekarang", isi nama, username, dan password untuk membuat akun pendaftaran.</p>
                </div>
            </div>
            <div class="timeline-item">
                <div class="timeline-number">2</div>
                <div class="timeline-content">
                    <h4>Isi Biodata</h4>
                    <p>Login ke dashboard siswa, lengkapi biodata diri, data orang tua, dan alamat lengkap.</p>
                </div>
            </div>
            <div class="timeline-item">
                <div class="timeline-number">3</div>
                <div class="timeline-content">
                    <h4>Upload Berkas</h4>
                    <p>Unggah scan dokumen persyaratan seperti Kartu Keluarga, Akta Kelahiran, dan Ijazah/SKL.</p>
                </div>
            </div>
            <div class="timeline-item">
                <div class="timeline-number">4</div>
                <div class="timeline-content">
                    <h4>Verifikasi & Daftar Ulang</h4>
                    <p>Tunggu verifikasi admin. Jika diterima, lakukan daftar ulang di sekolah.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-grid">
            <div>
                <div class="footer-logo">
                    <img src="assets/img/logo.png" alt="Logo">
                    <span>MTs Nurul Huda</span>
                </div>
                <p style="opacity: 0.8; line-height: 1.8;">Mewujudkan madrasah hebat bermartabat dengan layanan pendidikan berkualitas, berkarakter islami, dan unggul dalam prestasi.</p>
            </div>
            <div>
                <h4 style="color:white; margin-bottom:25px; border-bottom: 2px solid #198754; display: inline-block; padding-bottom: 10px;">Tautan Cepat</h4>
                <ul class="footer-links">
                    <li><a href="#beranda"><i class="fa-solid fa-angle-right"></i> Beranda</a></li>
                    <li><a href="#fitur"><i class="fa-solid fa-angle-right"></i> Keunggulan</a></li>
                    <li><a href="login.php"><i class="fa-solid fa-angle-right"></i> Login Siswa</a></li>
                    <li><a href="register.php"><i class="fa-solid fa-angle-right"></i> Daftar Baru</a></li>
                </ul>
            </div>
            <div>
                <h4 style="color:white; margin-bottom:25px; border-bottom: 2px solid #198754; display: inline-block; padding-bottom: 10px;">Hubungi Kami</h4>
                <ul class="footer-links">
                    <li><i class="fa-solid fa-location-dot" style="color:#198754;"></i> Sukaraja, Buay Madang, OKU Timur</li>
                    <li><i class="fa-solid fa-phone" style="color:#198754;"></i> 0812-3456-7890</li>
                    <li><i class="fa-solid fa-envelope" style="color:#198754;"></i> ppdb@mtsnurulhuda.sch.id</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            &copy; <?= date('Y') ?> MTs Nurul Huda Sukaraja. Developed for Education.
        </div>
    </footer>

</body>
</html>