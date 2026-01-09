<?php
// Filename: admin/cetak_semua.php

require '../config/koneksi.php';

// FIX: Cek status sesi sebelum memulai (Mencegah error "Ignoring session_start")
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Cek Login Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Akses ditolak.");
}

try {
    // Ambil SEMUA data siswa, urutkan berdasarkan Nama
    $stmt = $pdo->query("
        SELECT s.*, g.nama_gelombang 
        FROM students s 
        LEFT JOIN gelombang g ON s.gelombang_id = g.id 
        ORDER BY s.nama_lengkap ASC
    ");
    $allData = $stmt->fetchAll();

    if (!$allData) {
        die("Belum ada data siswa.");
    }

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Semua Formulir (F4)</title>
    <style>
        /* Reset & Layout Dasar */
        * { box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Times, serif;
            background-color: #ccc; /* Background abu-abu di layar agar kertas terlihat */
            margin: 0;
            padding: 20px;
        }
        
        .page {
            /* Ukuran F4: 215mm x 330mm */
            width: 215mm;
            min-height: 330mm;
            padding: 20mm;
            margin: 0 auto 20px auto; /* Jarak antar halaman di layar */
            background: white;
            border: 1px solid #D3D3D3;
            position: relative;
        }

        /* Elemen Kop Surat & Header */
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
        .header-text { margin-left: 0; }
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

        /* Tanda Tangan & Foto */
        .photo-box {
            width: 3cm; height: 4cm;
            border: 1px solid #000;
            display: flex; align-items: center; justify-content: center;
            background-color: #eee; font-size: 10pt; text-align: center;
        }
        .signature-section {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .ttd-box { text-align: center; width: 250px; }
        .ttd-space { height: 70px; }
        
        /* Tombol Cetak (Hanya tampil di layar) */
        .no-print {
            position: fixed; top: 20px; right: 20px; z-index: 100;
            display: flex; gap: 10px;
        }
        .btn {
            padding: 10px 20px; border-radius: 5px; color: white;
            font-weight: bold; cursor: pointer; border: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
        }
        .btn-print { background-color: #007bff; }
        
        /* Pengaturan Cetak / Print Mode */
        @media print {
            body { background: none; padding: 0; }
            
            .page {
                margin: 0; border: none; width: 100%;
                page-break-after: always; /* Paksa halaman baru setelah setiap siswa */
            }
            /* Jangan page-break setelah halaman terakhir */
            .page:last-child { page-break-after: auto; }
            
            .no-print { display: none; }
            
            /* SETTING PRINTER KE UKURAN F4 */
            @page { size: 215mm 330mm; margin: 0; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" class="btn btn-print">CETAK SEMUA (<?= count($allData) ?> Data - F4)</button>
    </div>

    <?php foreach ($allData as $data): ?>
    <div class="page">
        <!-- KOP SURAT -->
        <div class="header">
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

        <table class="data-table">
            <tr><td colspan="3"><strong>A. DATA PRIBADI</strong></td></tr>
            <tr><td class="label">NISN</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nisn']); ?></td></tr>
            <tr><td class="label">NIK Siswa</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nik_siswa'] ?? '-'); ?></td></tr>
            <tr><td class="label">Nama Lengkap</td><td class="sep">:</td><td><?php echo strtoupper(htmlspecialchars($data['nama_lengkap'])); ?></td></tr>
            <tr><td class="label">Tempat, Tgl Lahir</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['tempat_lahir']) . ', ' . date('d-m-Y', strtotime($data['tanggal_lahir'])); ?></td></tr>
            <tr><td class="label">Jenis Kelamin</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['jenis_kelamin']); ?></td></tr>
            <tr><td class="label">Agama</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['agama']); ?></td></tr>
            <tr><td class="label">Asal Sekolah</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['asal_sekolah']); ?></td></tr>
            <tr><td class="label">Alamat</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['alamat']); ?></td></tr>
            
            <tr><td colspan="3" style="padding-top:15px;"><strong>B. DATA ORANG TUA</strong></td></tr>
            <tr><td class="label">Nama Ayah</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nama_ayah']); ?></td></tr>
            <tr><td class="label">NIK Ayah</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nik_ayah'] ?? '-'); ?></td></tr>
            <tr><td class="label">No. HP Orang Tua</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['no_hp_ayah']); ?></td></tr>
            <tr><td class="label">Nama Ibu</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nama_ibu']); ?></td></tr>
            <tr><td class="label">NIK Ibu</td><td class="sep">:</td><td><?php echo htmlspecialchars($data['nik_ibu'] ?? '-'); ?></td></tr>
        </table>

        <div class="signature-section">
            <div class="photo-area">
                <p style="margin-bottom:5px; text-align:center;">Foto Siswa</p>
                <div class="photo-box">FOTO<br>3 x 4</div>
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
    <?php endforeach; ?>

</body>
</html>