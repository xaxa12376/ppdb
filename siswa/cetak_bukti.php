<?php
// Filename: siswa/cetak_bukti.php

// 1. Gunakan konfigurasi yang sama dengan dashboard
require '../config/koneksi.php';

// 2. Cek Session (Pastikan session dimulai jika belum)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 3. Validasi Login (Gunakan 'user_id' sesuai dashboard.php)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'siswa') {
    echo "<script>alert('Anda harus login terlebih dahulu!'); window.location='../login.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];

// 4. Ambil Data (Gunakan PDO & Query yang sama persis dengan dashboard)
try {
    $stmt = $pdo->prepare("
        SELECT s.*, g.nama_gelombang 
        FROM students s 
        LEFT JOIN gelombang g ON s.gelombang_id = g.id 
        WHERE s.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $data = $stmt->fetch();

    // Cek apakah siswa sudah mengisi biodata (row ada di tabel students)
    if (!$data) {
        echo "<script>alert('Data siswa belum ditemukan. Silakan lengkapi Biodata Diri terlebih dahulu!'); window.location='dashboard.php?page=biodata';</script>";
        exit;
    }

} catch (PDOException $e) {
    die("Error Database: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran - <?php echo htmlspecialchars($data['nama_lengkap']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reset & Layout Dasar */
        * { box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Times, serif;
            background-color: #525659; /* Warna background gelap agar kertas terlihat kontras */
            margin: 0; padding: 20px;
        }
        .page {
            /* Ukuran F4 (Folio) dalam milimeter */
            width: 215mm;
            min-height: 330mm;
            padding: 20mm;
            margin: 0 auto;
            background: white;
            border: 1px solid #D3D3D3;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
            position: relative;
        }

        /* Kop Surat */
        .header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
            position: relative;
        }
        .header img {
            width: 80px;
            position: absolute;
            left: 0;
            top: 0;
        }
        /* Penyesuaian agar teks kop tidak tertabrak logo */
        .header-text {
            margin-left: 0; 
        }
        .header h2 { font-size: 18pt; margin: 0; text-transform: uppercase; }
        .header h3 { font-size: 14pt; margin: 5px 0; font-weight: normal; }
        .header p { font-size: 10pt; margin: 0; font-style: italic; }

        /* Judul Dokumen */
        .judul-dokumen { text-align: center; margin-bottom: 25px; }
        .judul-dokumen h3 { text-decoration: underline; margin: 0; font-size: 14pt; }
        .judul-dokumen p { margin: 5px 0; font-size: 11pt; }

        /* Tabel Data */
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 12pt; }
        .data-table td { padding: 6px 5px; vertical-align: top; }
        .label { width: 180px; font-weight: bold; }
        .sep { width: 10px; }

        /* Pas Foto */
        .photo-box {
            width: 3cm; height: 4cm;
            border: 1px solid #000;
            display: flex; align-items: center; justify-content: center;
            background-color: #eee; font-size: 10pt; text-align: center;
        }
        
        /* Tanda Tangan */
        .signature-section {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .ttd-box {
            text-align: center;
            width: 250px;
        }
        .ttd-space { height: 70px; }

        /* Tombol (Layar Saja) */
        .no-print {
            position: fixed; bottom: 30px; right: 30px; z-index: 100;
            display: flex; gap: 10px;
            background: rgba(255, 255, 255, 0.9);
            padding: 15px;
            border-radius: 50px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            border: 1px solid #ccc;
        }
        .btn {
            padding: 10px 20px; border-radius: 30px; text-decoration: none;
            color: white; font-family: sans-serif; font-weight: bold; cursor: pointer; border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            display: flex; align-items: center; gap: 8px;
            font-size: 14px;
        }
        .btn-print { background-color: #0d6efd; }
        .btn-print:hover { background-color: #0b5ed7; }
        .btn-back { background-color: #6c757d; }
        .btn-back:hover { background-color: #5c636a; }

        /* Mode Cetak */
        @media print {
            body { background: none; padding: 0; }
            .page { margin: 0; border: none; box-shadow: none; width: 100%; }
            .no-print { display: none; }
            
            /* SETTING KERTAS F4 (215mm x 330mm) */
            @page { 
                size: 215mm 330mm; 
                margin: 0; 
            }
        }
    </style>
</head>
<body>

    <!-- Tombol Navigasi (Tidak ikut tercetak) -->
    <div class="no-print">
        <a href="dashboard.php" class="btn btn-back">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
        <button onclick="window.print()" class="btn btn-print">
            <i class="fa-solid fa-print"></i> Cetak / Simpan PDF (F4)
        </button>
    </div>

    <div class="page">
        <!-- Kop Surat -->
        <div class="header">
            <!-- Ganti path logo jika perlu -->
            <img src="../assets/img/logo.png" alt="Logo" onerror="this.style.display='none'">
             <div class="header-text">
                <h2>Sistem Penerimaan Siswa Baru</h2>
                <h3>MTS NURUL HUDA SUKARAJA 2026/2027</h3>
                <p>NPSN : 10648701. Alamat : JLN. RAYA KOTABARU SUKARAJA.</p>
                <p>Desa/Kelurahan, : SUKARAJA.</p>
            </div>
        </div>

        <div class="judul-dokumen">
            <h3>FORMULIR PENDAFTARAN SISWA BARU</h3>
            <p>Jalur: <?php echo !empty($data['nama_gelombang']) ? htmlspecialchars($data['nama_gelombang']) : 'Reguler'; ?></p>
        </div>

        <!-- Tabel Data -->
        <table class="data-table">
            <tr><td colspan="3"><strong>A. DATA PRIBADI</strong></td></tr>
            <tr><td class="label">NISN</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nisn']); ?></td></tr>
            
            <!-- ADDED: NIK SISWA -->
            <tr><td class="label">NIK Siswa</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nik_siswa'] ?? '-'); ?></td></tr>
            
            <tr><td class="label">Nama Lengkap</td><td class="sep">:</td><td><?php echo strtoupper(htmlspecialchars($data['nama_lengkap'])); ?></td></tr>
            <tr><td class="label">Tempat, Tgl Lahir</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['tempat_lahir']) . ', ' . date('d-m-Y', strtotime($data['tanggal_lahir'])); ?></td></tr>
            <tr><td class="label">Jenis Kelamin</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['jenis_kelamin']); ?></td></tr>
            <tr><td class="label">Agama</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['agama']); ?></td></tr>
            <tr><td class="label">Asal Sekolah</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['asal_sekolah']); ?></td></tr>
            <tr><td class="label">Alamat</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['alamat']); ?></td></tr>
            
            <tr><td colspan="3" style="padding-top:15px;"><strong>B. DATA ORANG TUA</strong></td></tr>
            <tr><td class="label">Nama Ayah</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nama_ayah']); ?></td></tr>
            
            <!-- ADDED: NIK AYAH -->
            <tr><td class="label">NIK Ayah</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nik_ayah'] ?? '-'); ?></td></tr>
            
            <tr><td class="label">No. HP Orang Tua</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['no_hp_ayah']); ?></td></tr>
            <tr><td class="label">Nama Ibu</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nama_ibu']); ?></td></tr>
            
            <!-- ADDED: NIK IBU -->
            <tr><td class="label">NIK Ibu</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nik_ibu'] ?? '-'); ?></td></tr>
        </table>

        <!-- Tanda Tangan & Foto -->
        <div class="signature-section">
            <div class="photo-area">
                <p style="margin-bottom:5px; text-align:center;">Foto Siswa</p>
                <!-- Cek Dokumen Foto (Opsional, jika ada fitur upload foto profil) -->
                <div class="photo-box">
                    FOTO<br>3 x 4
                </div>
            </div>

            <div class="ttd-box">
                <p>Sukaraja, <?php echo date('d F Y'); ?></p>
                <p>Calon Peserta Didik,</p>
                <div class="ttd-space"></div>
                <p style="border-bottom: 1px solid #000; display: inline-block; min-width: 150px;">
                    <b><?php echo strtoupper(htmlspecialchars($data['nama_lengkap'])); ?></b>
                </p>
            </div>
        </div>

        <div style="margin-top: 50px; border: 2px dashed #333; padding: 10px; font-size: 10pt; background: #fafafa;">
            <strong>Catatan Penting:</strong> Tunjukkan berkas ini pada saat melakukan daftar ulang di sekolah.
        </div>
    </div>
    </div>

    <script>
        // Opsional: print otomatis saat dibuka
        // window.print();
    </script>
</body>
</html>