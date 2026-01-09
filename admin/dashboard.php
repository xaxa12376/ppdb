<?php
// Filename: admin/dashboard.php

// 1. Panggil koneksi terlebih dahulu
require '../config/koneksi.php';

// 2. Konfigurasi Keamanan Sesi
if (session_status() == PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// 3. Security Headers
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");

// 4. Cek Login (MULTI ROLE: Admin & Petugas)
// Izinkan jika role admin ATAU petugas
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'petugas'])) {
    header("Location: ../login.php");
    exit;
}

$role_sekarang = $_SESSION['role']; // Simpan role untuk pengecekan logic nanti

// 5. Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Fungsi Validasi CSRF
function validateCSRF() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('<div style="color:red;padding:20px;text-align:center;"><h3>Akses Ditolak!</h3>Token keamanan tidak valid.</div>');
    }
}

function validateCSRFGet() {
    if (!isset($_GET['token']) || !hash_equals($_SESSION['csrf_token'], $_GET['token'])) {
        die('<div style="color:red;padding:20px;text-align:center;"><h3>Akses Ditolak!</h3>Token keamanan URL tidak valid.</div>');
    }
}

$page = $_GET['page'] ?? 'dashboard';

// --- PROTEKSI HALAMAN (JIKA PETUGAS MENCOBA AKSES URL TERLARANG) ---
$halaman_terlarang_petugas = ['setting_gelombang', 'manajemen_user'];
if ($role_sekarang == 'petugas' && in_array($page, $halaman_terlarang_petugas)) {
    echo "<script>alert('Akses Ditolak! Anda tidak memiliki izin mengakses halaman ini.'); window.location='?page=dashboard';</script>";
    exit;
}

// --- FUNGSI BANTUAN ---
function isRecent($filename) {
    if (empty($filename)) return false;
    if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $filename)) return false;
    if (preg_match('/_([0-9]{10})\./', $filename, $matches)) {
        if ((time() - $matches[1]) < 300) return true;
    }
    return false;
}

// [BARU] FUNGSI KIRIM NOTIFIKASI WA OTOMATIS
function sendWhatsApp($target, $message) {
    if (empty($target)) return false;
    $target = preg_replace('/[^0-9]/', '', $target);
    if (substr($target, 0, 1) == '0') {
        $target = '62' . substr($target, 1);
    }
    
    $token = "MjA2U72zTxwmrmSG8sb5"; // Token API Fonnte
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
      CURLOPT_URL => 'https://api.fonnte.com/send',
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 10, 
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_CUSTOMREQUEST => 'POST',
      CURLOPT_POSTFIELDS => array('target' => $target, 'message' => $message),
      CURLOPT_HTTPHEADER => array("Authorization: $token"),
    ));
    $response = curl_exec($curl);
    curl_close($curl);
    return $response;
}

// --- LOGIC 1: EXPORT ZIP ---
if (isset($_GET['action']) && $_GET['action'] == 'download_zip') {
    $allowed_types = ['semua', 'kk', 'akta', 'ijazah', 'kip'];
    $jenis = isset($_GET['jenis_berkas']) && in_array($_GET['jenis_berkas'], $allowed_types) ? $_GET['jenis_berkas'] : 'semua';
    
    $zip = new ZipArchive();
    $zipName = "Berkas_" . strtoupper($jenis) . "_PPDB_" . date("Y-m-d_H-i") . ".zip";
    $uploadDir = "../assets/uploads/";
    
    if (!class_exists('ZipArchive')) die("Extension ZipArchive tidak aktif.");
    $temp_file = tempnam(sys_get_temp_dir(), 'Zip');
    if ($zip->open($temp_file, ZipArchive::CREATE) !== TRUE) die("Gagal membuat ZIP");
    
    $pattern = "*"; 
    if ($jenis == 'kk') $pattern = "KK_*";
    elseif ($jenis == 'akta') $pattern = "AKTA_*";
    elseif ($jenis == 'ijazah') $pattern = "IJAZAH_*";
    elseif ($jenis == 'kip') $pattern = "KIP_*";
    
    $files = glob($uploadDir . $pattern);
    $count = 0;
    foreach ($files as $file) { 
        if (is_file($file) && realpath($file) && strpos(realpath($file), realpath($uploadDir)) === 0) {
            $zip->addFile($file, basename($file));
            $count++;
        }
    }
    $zip->close();
    
    if ($count > 0 && file_exists($temp_file)) {
        header('Content-Type: application/zip'); 
        header('Content-Disposition: attachment; filename="' . $zipName . '"'); 
        header('Content-Length: ' . filesize($temp_file)); 
        readfile($temp_file); unlink($temp_file); exit;
    } else { 
        unlink($temp_file);
        echo "<script>alert('Tidak ada file ditemukan.'); window.history.back();</script>"; exit;
    }
}

// --- LOGIC 2: RESET DATA (HANYA ADMIN) ---
if (isset($_POST['reset_ppdb_confirm'])) {
    if ($role_sekarang != 'admin') die("Akses Ditolak"); // Double protection
    validateCSRF();
    $npsn_input = $_POST['npsn_confirm'] ?? '';
    if ($npsn_input === '10648701') {
        try {
            $files = glob('../assets/uploads/*'); 
            foreach($files as $file){ if(is_file($file)) unlink($file); }
            
            $pdo->exec("DELETE FROM documents"); 
            $pdo->exec("DELETE FROM students"); 
            $pdo->exec("DELETE FROM gelombang");
            // Hapus user kecuali admin dan petugas
            $pdo->exec("DELETE FROM users WHERE role = 'siswa'");
            
            echo "<script>alert('RESET TOTAL BERHASIL!'); window.location='?page=dashboard';</script>";
        } catch (PDOException $e) {
            error_log($e->getMessage());
            echo "<script>alert('Gagal melakukan reset.'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('GAGAL RESET! Kode NPSN salah.'); window.history.back();</script>";
    }
}

// --- LOGIC 3: VERIFIKASI & HAPUS ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    // Validasi Token hanya untuk aksi sensitif (Terima/Hapus)
    if ($_GET['action'] != 'edit_user') { validateCSRFGet(); }
    
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if (!$id) die("ID Invalid");

    if ($_GET['action'] == 'terima') {
        $pdo->prepare("UPDATE students SET status_pendaftaran = 'Diterima', pesan_penolakan = NULL WHERE id = ?")->execute([$id]);
        $siswaData = $pdo->prepare("SELECT nama_lengkap, no_hp_ayah FROM students WHERE id = ?");
        $siswaData->execute([$id]);
        $row = $siswaData->fetch();
        
        if ($row && !empty($row['no_hp_ayah'])) {
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $host = $_SERVER['HTTP_HOST'];
            $base_path = dirname(dirname($_SERVER['PHP_SELF'])); 
            $base_path = rtrim($base_path, '/');
            $token_akses = md5($id . 'ppdb123');
            $linkPDF = "$protocol://$host$base_path/siswa/cetak_publik.php?id=$id&token=$token_akses";

            $pesanWA = "*PEMBERITAHUAN RESMI PPDB MTS NURUL HUDA*\n\nAssalamu'alaikum Wr. Wb.\nYth. Orang Tua/Wali,\n\nKami sampaikan bahwa putra/putri Anda:\nNama: *" . $row['nama_lengkap'] . "*\nStatus: *DITERIMA / LULUS SELEKSI*\n\nSilakan unduh Bukti Pendaftaran:\n📄 *Link:* \n" . $linkPDF . "\n\nTerima Kasih.";
            sendWhatsApp($row['no_hp_ayah'], $pesanWA);
        }
        echo "<script>alert('Siswa DITERIMA! Notifikasi dikirim.'); window.location='?page=pendaftar&view=detail&id=$id';</script>";
    
    } elseif ($_GET['action'] == 'hapus_user') {
        // Hapus User Hanya Boleh Admin
        if ($role_sekarang != 'admin') {
            echo "<script>alert('Akses Ditolak! Hanya Admin yang bisa menghapus user.'); window.location='?page=manajemen_user';</script>";
            exit;
        }

        $cekRole = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $cekRole->execute([$id]);
        $role = $cekRole->fetchColumn();
        if ($role !== 'admin') {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            echo "<script>alert('User dihapus!'); window.location='?page=manajemen_user';</script>";
        } else {
            echo "<script>alert('Admin tidak bisa dihapus!'); window.location='?page=manajemen_user';</script>";
        }
    }
}

// Logic Tolak Pendaftaran
if (isset($_POST['submit_tolak'])) {
    validateCSRF();
    $id = filter_var($_POST['student_id'], FILTER_VALIDATE_INT);
    $alasan = htmlspecialchars($_POST['kategori_penolakan'] . ($_POST['pesan_tambahan'] ? " (" . $_POST['pesan_tambahan'] . ")" : ""));
    
    $pdo->prepare("UPDATE students SET status_pendaftaran = 'Ditolak', pesan_penolakan = ? WHERE id = ?")->execute([$alasan, $id]);
    
    $siswaData = $pdo->prepare("SELECT nama_lengkap, no_hp_ayah FROM students WHERE id = ?");
    $siswaData->execute([$id]);
    $row = $siswaData->fetch();
    
    if ($row && !empty($row['no_hp_ayah'])) {
        $pesanWA = "*PEMBERITAHUAN PPDB MTS NURUL HUDA*\n\nMohon maaf, pendaftaran siswa *" . $row['nama_lengkap'] . "* berstatus *PERLU PERBAIKAN / DITOLAK*.\n\nAlasan: _" . $alasan . "_\n\nSilakan login untuk memperbaiki data.\nTerima Kasih.";
        sendWhatsApp($row['no_hp_ayah'], $pesanWA);
    }
    
    echo "<script>alert('Siswa DITOLAK! Pesan terkirim.'); window.location='?page=pendaftar&view=detail&id=$id';</script>";
}

// Logic Setting Gelombang (HANYA ADMIN)
if (isset($_POST['simpan_gelombang'])) {
    if ($role_sekarang != 'admin') die("Akses Ditolak");
    validateCSRF();
    $nama = htmlspecialchars($_POST['nama_gelombang']); $tgl_buka = $_POST['tanggal_buka']; $tgl_tutup = $_POST['tanggal_tutup']; $status = $_POST['status'];
    if ($status == 'Aktif') $pdo->query("UPDATE gelombang SET status = 'Tutup'");
    if (!empty($_POST['id_gelombang'])) {
        $pdo->prepare("UPDATE gelombang SET nama_gelombang=?, tanggal_buka=?, tanggal_tutup=?, status=? WHERE id=?")->execute([$nama, $tgl_buka, $tgl_tutup, $status, $_POST['id_gelombang']]);
    } else {
        $pdo->prepare("INSERT INTO gelombang (nama_gelombang, tanggal_buka, tanggal_tutup, status) VALUES (?, ?, ?, ?)")->execute([$nama, $tgl_buka, $tgl_tutup, $status]);
    }
    echo "<script>window.location='?page=setting_gelombang';</script>";
}

if (isset($_GET['hapus_gelombang'])) {
    if ($role_sekarang != 'admin') die("Akses Ditolak");
    validateCSRFGet();
    $pdo->prepare("DELETE FROM gelombang WHERE id=?")->execute([$_GET['hapus_gelombang']]);
    echo "<script>window.location='?page=setting_gelombang';</script>";
}

// Logic Update User (HANYA ADMIN)
if (isset($_POST['update_user'])) {
    if ($role_sekarang != 'admin') die("Akses Ditolak");
    validateCSRF();
    $user_id = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);
    $new_username = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['username']); 
    $new_password = $_POST['password'];
    try {
        $stmtCek = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmtCek->execute([$new_username, $user_id]);
        if ($stmtCek->rowCount() > 0) { echo "<script>alert('Username sudah ada!'); window.history.back();</script>"; exit; }
        if (!empty($new_password)) {
            $pdo->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?")->execute([$new_username, password_hash($new_password, PASSWORD_DEFAULT), $user_id]);
        } else {
            $pdo->prepare("UPDATE users SET username = ? WHERE id = ?")->execute([$new_username, $user_id]);
        }
        echo "<script>alert('User diupdate!'); window.location='?page=manajemen_user';</script>";
    } catch (PDOException $e) { 
        error_log($e->getMessage()); echo "<script>alert('Terjadi kesalahan sistem.');</script>"; 
    }
}

$stmtNotif = $pdo->query("SELECT COUNT(*) FROM students WHERE status_pendaftaran IN ('Menunggu', 'Diverifikasi')");
$countNotif = $stmtNotif->fetchColumn();
$limit = 10; 
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - MTs Nurul Huda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* SAMA SEPERTI SEBELUMNYA, TIDAK DIUBAH AGAR TAMPILAN KONSISTEN */
        :root {
            --primary: #2563eb; --primary-dark: #1e40af; --light-green: #d1e7dd; --bg-body: #f8f9fa; --sidebar-width: 260px; --text-dark: #1f2937; --text-light: #6b7280; --sidebar-bg: #1e293b; --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        * { box-sizing: border-box; } body { font-family: 'Inter', sans-serif; background-color: var(--light-bg); margin: 0; font-size: 14px; } a { text-decoration: none; }
        .admin-wrapper { display: flex; min-height: 100vh; }
        .sidebar { width: var(--sidebar-width); background: var(--sidebar-bg); color: #e2e8f0; flex-shrink: 0; display: flex; flex-direction: column; transition: all 0.3s; z-index: 100; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header img { width: 70px; height: 70px; background: white; border-radius: 50%; padding: 5px; margin-bottom: 10px; }
        .sidebar-header h3 { margin: 0; font-size: 1.1rem; color: #fff; }
        .sidebar-header p { font-size: 0.8rem; color: #94a3b8; margin: 5px 0 0; }
        .sidebar-menu { margin-top: 20px; flex: 1; padding: 0 15px; }
        .sidebar a { display: flex; align-items: center; padding: 14px 15px; color: #94a3b8; border-radius: 12px; margin-bottom: 8px; font-weight: 500; }
        .sidebar a:hover, .sidebar a.active { background: var(--primary); color: white; transform: translateX(5px); }
        .sidebar a i { margin-right: 15px; width: 20px; text-align: center; font-size: 1.2rem; }
        .sidebar-footer { padding: 25px; border-top: 1px solid rgba(255,255,255,0.1); }
        .btn-reset { width: 100%; background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.5); padding: 12px; border-radius: 10px; cursor: pointer; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .main-content { flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .top-bar { background: white; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
        .page-title { font-size: 1.5rem; font-weight: 700; color: #1e293b; margin: 0; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .btn-logout { background: white; color: #ef4444; border: 1px solid #fecaca; padding: 8px 18px; border-radius: 30px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .content-area { flex: 1; padding: 30px 40px; overflow-y: auto; background-color: #f8fafc; }
        .dashboard-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; margin-bottom: 30px; }
        .d-card { background: white; padding: 25px; border-radius: 16px; box-shadow: var(--card-shadow); display: flex; justify-content: space-between; align-items: center; border-left: 4px solid transparent; transition: transform 0.2s; }
        .d-card:hover { transform: translateY(-5px); }
        .d-card-info h3 { margin: 0 0 5px 0; font-size: 0.9rem; color: #64748b; }
        .d-card-info .number { font-size: 2rem; font-weight: 800; color: #1e293b; }
        .d-card-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; opacity: 0.9; }
        .card-blue { color: var(--primary); } .card-blue .d-card-icon { background: #dbeafe; }
        .card-green { color: #10b981; } .card-green .d-card-icon { background: #dcfce7; }
        .card-yellow { color: #f59e0b; } .card-yellow .d-card-icon { background: #fef3c7; }
        .card-purple { color: #8b5cf6; } .card-purple .d-card-icon { background: #f3e8ff; }
        .form-container { background: white; padding: 30px; border-radius: 16px; box-shadow: var(--card-shadow); margin-bottom: 30px; }
        .table-responsive { overflow-x: auto; background: white; padding: 0; border-radius: 16px; box-shadow: var(--card-shadow); }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        table th { background: #f8fafc; padding: 18px 25px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        table td { padding: 18px 25px; border-bottom: 1px solid #f1f5f9; }
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 10px; }
        .btn { padding: 10px 20px; border-radius: 10px; font-weight: 600; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; border-radius: 8px; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-success { background: #10b981; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-warning { background: #f59e0b; color: #fff; }
        .btn-info { background: #06b6d4; color: white; }
        .status-badge { padding: 6px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .detail-card { background: white; border-radius: 15px; overflow: hidden; }
        .detail-header { background: linear-gradient(90deg, var(--primary-dark), var(--primary)); color: white; padding: 20px 25px; display: flex; justify-content: space-between; align-items: center; }
        .detail-body { padding: 25px; display: flex; flex-wrap: wrap; gap: 30px; }
        .detail-section { flex: 1; min-width: 300px; }
        .data-row { display: flex; margin-bottom: 12px; border-bottom: 1px dashed #e9ecef; padding-bottom: 8px; }
        .data-label { width: 140px; font-weight: 600; color: #64748b; }
        .doc-item { background: #f8f9fa; padding: 12px; border-radius: 10px; display: flex; justify-content: space-between; margin-bottom: 10px; }
        .pagination { display: flex; justify-content: flex-end; margin-top: 25px; gap: 8px; }
        .pagination a { padding: 8px 14px; border-radius: 8px; background: white; border: 1px solid #e2e8f0; }
        .pagination .active { background: var(--primary); color: white; }
        .notif-bar { background: #fffbeb; color: #b45309; border-left: 5px solid #f59e0b; padding: 15px 25px; border-radius: 10px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; }
        .filter-container { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end; margin-bottom: 25px; background: white; padding: 25px; border-radius: 16px; box-shadow: var(--card-shadow); }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-group label { display: block; margin-bottom: 5px; font-weight: 600; color: var(--text-dark); }
        @media (max-width: 768px) { .admin-wrapper { flex-direction: column; } .sidebar { width: 100%; } .top-bar { padding: 15px 20px; } .content-area { padding: 20px; } .filter-container { flex-direction: column; align-items: stretch; } }
        .no-print { }
        @media print { .sidebar, .navbar, .top-bar, .btn, .pagination, .no-print, .dashboard-cards, .form-container, .filter-container { display: none !important; } .main-content { margin: 0; padding: 0; } }
    </style>
    <script>
    function konfirmasiReset() {
        if (confirm('PERINGATAN KERAS!\n\nTindakan ini akan menghapus SEMUA data pendaftar & akun siswa.\nApakah Anda yakin?')) {
            let npsn = prompt("Verifikasi: Masukkan NPSN (10648701):");
            if (npsn !== null) { document.getElementById('npsn_confirm').value = npsn; document.getElementById('formReset').submit(); }
        }
    }
    </script>
</head>
<body>
    <div class="admin-wrapper">
        <div class="sidebar no-print">
            <div class="sidebar-header">
                <img src="../assets/img/logo.png" alt="Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block'">
                <i class="fa-solid fa-school" style="display:none; font-size:40px; color:#94a3b8; margin-bottom:10px;"></i>
                <!-- Tampilkan Role di Sidebar -->
                <h3><?= ($role_sekarang == 'admin') ? 'ADMINISTRATOR' : 'PETUGAS SPMB' ?></h3>
                <p>Panel Kontrol PPDB</p>
            </div>
            <div class="sidebar-menu">
                <a href="?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="?page=pendaftar" class="<?= $page=='pendaftar'?'active':'' ?>"><i class="fa-solid fa-users"></i> Data Pendaftar</a>
                
                <!-- MENU KHUSUS ADMIN -->
                <?php if($role_sekarang == 'admin'): ?>
                    <a href="?page=setting_gelombang" class="<?= $page=='setting_gelombang'?'active':'' ?>"><i class="fa-solid fa-calendar-days"></i> Setting Gelombang</a>
                    <a href="?page=manajemen_user" class="<?= $page=='manajemen_user'?'active':'' ?>"><i class="fa-solid fa-user-gear"></i> Manajemen User</a>
                <?php endif; ?>
                
                <a href="?page=laporan" class="<?= $page=='laporan'?'active':'' ?>"><i class="fa-solid fa-print"></i> Laporan</a>
            </div>
            
            <!-- RESET HANYA UNTUK ADMIN -->
            <?php if($role_sekarang == 'admin'): ?>
            <div class="sidebar-footer">
                <form method="POST" id="formReset">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="reset_ppdb_confirm" value="1">
                    <input type="hidden" name="npsn_confirm" id="npsn_confirm">
                    <button type="button" onclick="konfirmasiReset()" class="btn-reset"><i class="fa-solid fa-triangle-exclamation"></i> RESET DATA</button>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <div class="main-content">
            <div class="top-bar no-print">
                <h2 class="page-title"><?= ucfirst(str_replace('_', ' ', $page)) ?></h2>
                <div class="user-info">
                    <span>Halo, <?= htmlspecialchars($_SESSION['nama'] ?? ucfirst($role_sekarang)) ?></span> 
                    <a href="../logout.php" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                </div>
            </div>

            <div class="content-area">
                <?php if($countNotif > 0): ?>
                    <div class="notif-bar no-print"><i class="fa-solid fa-bell" style="font-size:1.5rem"></i><div><strong>INFORMASI PENTING:</strong> Terdapat <?= $countNotif ?> pendaftaran baru yang berstatus Menunggu Verifikasi. Segera periksa data pendaftar.</div></div>
                <?php endif; ?>

                <?php if ($page == 'dashboard'): ?>
                    <!-- KONTEN DASHBOARD -->
                    <?php
                        $totalPendaftar = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
                        $menunggu = $pdo->query("SELECT COUNT(*) FROM students WHERE status_pendaftaran = 'Menunggu'")->fetchColumn();
                        $diverifikasi = $pdo->query("SELECT COUNT(*) FROM students WHERE status_pendaftaran = 'Diverifikasi'")->fetchColumn();
                        $diterima = $pdo->query("SELECT COUNT(*) FROM students WHERE status_pendaftaran = 'Diterima'")->fetchColumn();
                        $ditolak = $pdo->query("SELECT COUNT(*) FROM students WHERE status_pendaftaran = 'Ditolak'")->fetchColumn();
                        $gelombangAktif = $pdo->query("SELECT nama_gelombang FROM gelombang WHERE status='Aktif' LIMIT 1")->fetchColumn();
                        $laki = $pdo->query("SELECT COUNT(*) FROM students WHERE jenis_kelamin = 'Laki-laki'")->fetchColumn();
                        $perempuan = $pdo->query("SELECT COUNT(*) FROM students WHERE jenis_kelamin = 'Perempuan'")->fetchColumn();
                    ?>
                    <div class="dashboard-cards">
                        <div class="d-card card-blue"><div class="d-card-info"><h3>Gelombang Aktif</h3><div class="number"><?= htmlspecialchars($gelombangAktif ?: 'Tutup') ?></div></div><div class="d-card-icon"><i class="fa-solid fa-calendar-days"></i></div></div>
                        <div class="d-card card-green"><div class="d-card-info"><h3>Total Pendaftar</h3><div class="number"><?= $totalPendaftar ?></div></div><div class="d-card-icon"><i class="fa-solid fa-users"></i></div></div>
                        <div class="d-card card-yellow"><div class="d-card-info"><h3>Menunggu</h3><div class="number"><?= $menunggu ?></div></div><div class="d-card-icon"><i class="fa-solid fa-clock"></i></div></div>
                        <div class="d-card card-purple"><div class="d-card-info"><h3>Diverifikasi</h3><div class="number"><?= $diverifikasi ?></div></div><div class="d-card-icon"><i class="fa-solid fa-check-double"></i></div></div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px;">
                        <div class="form-container">
                            <h4><i class="fa-solid fa-chart-pie mr-2"></i> Ringkasan Kelulusan</h4>
                            <div style="display:flex; justify-content:space-around; padding: 20px 0;">
                                <div style="text-align:center; padding:15px; border-radius:12px; background:#f0fdf4; width:45%;">
                                    <h1 style="color:#15803d; margin:0; font-size:2.5rem;"><?= $diterima ?></h1>
                                    <span style="font-weight:600; color:#166534;">Siswa Diterima</span>
                                </div>
                                <div style="text-align:center; padding:15px; border-radius:12px; background:#fef2f2; width:45%;">
                                    <h1 style="color:#b91c1c; margin:0; font-size:2.5rem;"><?= $ditolak ?></h1>
                                    <span style="font-weight:600; color:#991b1b;">Siswa Ditolak</span>
                                </div>
                            </div>
                        </div>
                        <div class="form-container">
                            <h4><i class="fa-solid fa-venus-mars mr-2"></i> Statistik Gender</h4>
                            <div style="display:flex; justify-content:space-around; padding: 20px 0;">
                                <div style="text-align:center; padding:15px; border-radius:12px; background:#eff6ff; width:45%;">
                                    <h1 style="color:#1d4ed8; margin:0; font-size:2.5rem;"><?= $laki ?></h1>
                                    <span style="font-weight:600; color:#1e40af;">Laki-laki</span>
                                </div>
                                <div style="text-align:center; padding:15px; border-radius:12px; background:#fdf2f8; width:45%;">
                                    <h1 style="color:#be185d; margin:0; font-size:2.5rem;"><?= $perempuan ?></h1>
                                    <span style="font-weight:600; color:#9d174d;">Perempuan</span>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($page == 'pendaftar'): ?>
                    <?php if (isset($_GET['view']) && $_GET['view'] == 'detail'): ?>
                        <!-- DETAIL SISWA -->
                        <?php 
                            $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
                            $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?"); $stmt->execute([$id]); $ds = $stmt->fetch();
                            $stmtDoc = $pdo->prepare("SELECT * FROM documents WHERE student_id = ?"); $stmtDoc->execute([$id]); $dd = $stmtDoc->fetch();
                        ?>
                        <div class="detail-card">
                            <div class="detail-header">
                                <div>
                                    <h3 style="margin:0; font-size:1.2rem;"><i class="fa-solid fa-user-graduate"></i> Detail Siswa</h3>
                                    <p style="margin:5px 0 0; opacity:0.8;"><?= htmlspecialchars($ds['nama_lengkap']) ?></p>
                                </div>
                                <a href="?page=pendaftar" class="btn btn-warning btn-sm"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                            </div>
                            <div class="detail-body">
                                <div class="detail-section">
                                    <h4 style="border-bottom:1px solid #eee; padding-bottom:10px;">Biodata</h4>
                                    <div class="data-row"><div class="data-label">NISN</div><div class="data-value"><?= htmlspecialchars($ds['nisn']) ?></div></div>
                                    <div class="data-row"><div class="data-label">Nama Lengkap</div><div class="data-value"><?= htmlspecialchars($ds['nama_lengkap']) ?></div></div>
                                    <div class="data-row"><div class="data-label">TTL</div><div class="data-value"><?= htmlspecialchars($ds['tempat_lahir']) ?>, <?= htmlspecialchars($ds['tanggal_lahir']) ?></div></div>
                                    <div class="data-row"><div class="data-label">Jenis Kelamin</div><div class="data-value"><?= htmlspecialchars($ds['jenis_kelamin']) ?></div></div>
                                    <div class="data-row"><div class="data-label">Alamat</div><div class="data-value"><?= htmlspecialchars($ds['alamat']) ?></div></div>
                                    <br>
                                    <h4>Data Orang Tua</h4>
                                    <div class="data-row"><div class="data-label">Nama Ayah</div><div class="data-value"><?= htmlspecialchars($ds['nama_ayah']) ?></div></div>
                                    <div class="data-row"><div class="data-label">Nama Ibu</div><div class="data-value"><?= htmlspecialchars($ds['nama_ibu']) ?></div></div>
                                    <div class="data-row"><div class="data-label">No. HP / WA</div><div class="data-value"><?= htmlspecialchars($ds['no_hp_ayah']) ?></div></div>
                                </div>
                                
                                <div class="detail-section">
                                    <h4 style="border-bottom:1px solid #eee; padding-bottom:10px;">Dokumen</h4>
                                    <div class="doc-item">
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <i class="fa-solid fa-id-card text-primary"></i> <span>Kartu KIP</span>
                                            <?php if(isRecent($ds['file_kip']??'')): ?><span class="status-badge" style="background:#fef08a; color:#854d0e; font-size:0.6rem;">BARU</span><?php endif; ?>
                                        </div>
                                        <?= !empty($ds['file_kip']) ? "<a href='../assets/uploads/{$ds['file_kip']}' target='_blank' class='btn btn-primary btn-sm'>Lihat File</a>" : "<span style='color:#94a3b8; font-size:0.85rem;'>Tidak Ada</span>" ?>
                                    </div>
                                    <div class="doc-item">
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <i class="fa-solid fa-file-lines text-primary"></i> <span>Kartu Keluarga</span>
                                            <?php if(isRecent($dd['scan_kk']??'')): ?><span class="status-badge" style="background:#fef08a; color:#854d0e; font-size:0.6rem;">BARU</span><?php endif; ?>
                                        </div>
                                        <?= !empty($dd['scan_kk']) ? "<a href='../assets/uploads/{$dd['scan_kk']}' target='_blank' class='btn btn-primary btn-sm'>Lihat File</a>" : "<span style='color:#ef4444; font-weight:600; font-size:0.85rem;'>Belum Upload</span>" ?>
                                    </div>
                                    <div class="doc-item">
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <i class="fa-solid fa-scroll text-primary"></i> <span>Akta Kelahiran</span>
                                            <?php if(isRecent($dd['scan_akta']??'')): ?><span class="status-badge" style="background:#fef08a; color:#854d0e; font-size:0.6rem;">BARU</span><?php endif; ?>
                                        </div>
                                        <?= !empty($dd['scan_akta']) ? "<a href='../assets/uploads/{$dd['scan_akta']}' target='_blank' class='btn btn-primary btn-sm'>Lihat File</a>" : "<span style='color:#ef4444; font-weight:600; font-size:0.85rem;'>Belum Upload</span>" ?>
                                    </div>
                                    <div class="doc-item">
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <i class="fa-solid fa-certificate text-primary"></i> <span>Ijazah / SKL</span>
                                            <?php if(isRecent($dd['scan_ijazah']??'')): ?><span class="status-badge" style="background:#fef08a; color:#854d0e; font-size:0.6rem;">BARU</span><?php endif; ?>
                                        </div>
                                        <?= !empty($dd['scan_ijazah']) ? "<a href='../assets/uploads/{$dd['scan_ijazah']}' target='_blank' class='btn btn-primary btn-sm'>Lihat File</a>" : "<span style='color:#ef4444; font-weight:600; font-size:0.85rem;'>Belum Upload</span>" ?>
                                    </div>

                                    <div style="margin-top:25px; background:#f8fafc; padding:25px; border-radius:12px; border:1px solid #e2e8f0;">
                                        <h4 style="margin-top:0;">Verifikasi Pendaftaran</h4>
                                        <p style="margin-bottom:15px; font-size:0.9rem;">Status Saat Ini: <span class="status-badge" style="background:#334155; color:white;"><?= htmlspecialchars($ds['status_pendaftaran']) ?></span></p>
                                        
                                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-bottom:15px;">
                                            <a href="?page=pendaftar&action=terima&id=<?= $ds['id'] ?>&token=<?= $csrf_token ?>" class="btn btn-success" style="justify-content:center; padding:12px;" onclick="return confirm('Apakah Anda yakin menerima siswa ini? Pesan WA akan otomatis dikirim.')"><i class="fa-solid fa-check"></i> TERIMA SISWA</a>
                                            <button onclick="document.getElementById('formTolak').style.display='block'" class="btn btn-danger" style="justify-content:center; padding:12px;"><i class="fa-solid fa-xmark"></i> TOLAK / PERBAIKI</button>
                                        </div>
                                        
                                        <div id="formTolak" style="display:none; padding-top:15px; border-top:1px dashed #cbd5e1;">
                                            <form method="POST">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                <input type="hidden" name="student_id" value="<?=$ds['id']?>">
                                                <label>Alasan Penolakan:</label>
                                                <select name="kategori_penolakan" class="form-control" style="margin-bottom:10px;">
                                                    <option>Dokumen Tidak Lengkap / Buram</option>
                                                    <option>Data Diri Tidak Sesuai Berkas</option>
                                                    <option>Umur Tidak Memenuhi Syarat</option>
                                                    <option>Lainnya</option>
                                                </select>
                                                <textarea name="pesan_tambahan" placeholder="Tulis pesan tambahan untuk orang tua..." class="form-control" rows="3"></textarea>
                                                <button type="submit" name="submit_tolak" class="btn btn-danger btn-sm" style="width:100%;">Kirim Pesan Penolakan</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- TABEL DATA DENGAN FILTER -->
                        <form method="GET" class="filter-container">
                            <input type="hidden" name="page" value="pendaftar">
                            <div class="filter-group">
                                <label>Cari Data</label>
                                <div style="position:relative;">
                                    <i class="fa-solid fa-search" style="position:absolute; left:12px; top:12px; color:#94a3b8;"></i>
                                    <input type="text" name="keyword" class="form-control" style="padding-left:35px;" placeholder="Nama / NISN..." value="<?= htmlspecialchars($_GET['keyword']??'') ?>">
                                </div>
                            </div>
                            <div class="filter-group">
                                <label>Status Pendaftaran</label>
                                <select name="status" class="form-control">
                                    <option value="">- Semua Status -</option>
                                    <option value="Menunggu" <?= ($_GET['status']??'') == 'Menunggu' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                                    <option value="Diverifikasi" <?= ($_GET['status']??'') == 'Diverifikasi' ? 'selected' : '' ?>>Sudah Diverifikasi</option>
                                    <option value="Diterima" <?= ($_GET['status']??'') == 'Diterima' ? 'selected' : '' ?>>Diterima</option>
                                    <option value="Ditolak" <?= ($_GET['status']??'') == 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label>Jenis Kelamin</label>
                                <select name="jk" class="form-control">
                                    <option value="">- Semua -</option>
                                    <option value="Laki-laki" <?= ($_GET['jk']??'') == 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="Perempuan" <?= ($_GET['jk']??'') == 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label>&nbsp;</label>
                                <div style="display:flex; gap:10px;">
                                    <button type="submit" class="btn btn-primary" style="flex:1;">Terapkan Filter</button> 
                                    <a href="?page=pendaftar" class="btn btn-warning" style="color:white;"><i class="fa-solid fa-rotate-left"></i></a>
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <?php
                                $halaman = isset($_GET['halaman']) ? filter_var($_GET['halaman'], FILTER_VALIDATE_INT) : 1;
                                $limit = 10;
                                $mulai = ($halaman > 1) ? ($halaman * $limit) - $limit : 0;
                                
                                // Query Builder Filter
                                $sql = "SELECT * FROM students WHERE 1=1"; 
                                $params = [];
                                
                                if (!empty($_GET['keyword'])) { 
                                    $sql .= " AND (nama_lengkap LIKE ? OR nisn LIKE ?)"; 
                                    $params[] = "%".$_GET['keyword']."%"; $params[] = "%".$_GET['keyword']."%"; 
                                }
                                if (!empty($_GET['status'])) { $sql .= " AND status_pendaftaran = ?"; $params[] = $_GET['status']; }
                                if (!empty($_GET['jk'])) { $sql .= " AND jenis_kelamin = ?"; $params[] = $_GET['jk']; }

                                $stmtTotal = $pdo->prepare(str_replace("SELECT *", "SELECT COUNT(*)", $sql)); 
                                $stmtTotal->execute($params);
                                $total_data = $stmtTotal->fetchColumn(); 
                                $total_halaman = ceil($total_data / $limit);
                                
                                $sql .= " ORDER BY id DESC LIMIT $mulai, $limit"; 
                                $query = $pdo->prepare($sql); 
                                $query->execute($params); 
                                $allStudents = $query->fetchAll();
                            ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="15%">NISN</th>
                                        <th width="25%">Nama Lengkap</th>
                                        <th width="15%">Gender</th>
                                        <th width="15%">Status</th>
                                        <th width="25%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($total_data > 0): 
                                        $no = $mulai + 1; 
                                        foreach($allStudents as $s): 
                                            $st = $s['status_pendaftaran']; 
                                            // Warna Badge Status
                                            $bg_class = match($st) {
                                                'Diterima' => '#16a34a',
                                                'Ditolak' => '#dc2626',
                                                'Diverifikasi' => '#2563eb',
                                                default => '#d97706' // Menunggu
                                            };
                                    ?>
                                    <tr>
                                        <td><?=$no++?></td>
                                        <td><span style="font-family:monospace; color:#64748b;"><?=htmlspecialchars($s['nisn'])?></span></td>
                                        <td>
                                            <div style="font-weight:600; color:#334155;"><?=htmlspecialchars($s['nama_lengkap'])?></div>
                                            <small style="color:#94a3b8;"><?=htmlspecialchars($s['asal_sekolah'] ?? '-')?></small>
                                        </td>
                                        <td><?=htmlspecialchars($s['jenis_kelamin'])?></td>
                                        <td><span class="status-badge" style="background:<?=$bg_class?>; color:white;"><?=$st?></span></td>
                                        <td>
                                            <a href="?page=pendaftar&view=detail&id=<?=$s['id']?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-eye"></i> Detail</a>
                                            <a href="cetak_siswa.php?id=<?=$s['id']?>" target="_blank" class="btn btn-info btn-sm"><i class="fa-solid fa-print"></i> Cetak</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; else: ?> 
                                    <tr><td colspan="6" style="text-align:center; padding:30px; color:#94a3b8;">Data tidak ditemukan.</td></tr> 
                                    <?php endif; ?>
                                </tbody>
                            </table>
                            
                            <!-- Pagination -->
                            <div class="pagination">
                                <?php if ($total_halaman > 1): ?>
                                    <?php $q = $_GET; unset($q['halaman']); $qs = http_build_query($q); ?>
                                    <?php for($x=1; $x<=$total_halaman; $x++): ?>
                                        <a href="?<?=$qs?>&halaman=<?=$x?>" class="<?= $halaman==$x ? 'active' : '' ?>"><?=$x?></a>
                                    <?php endfor; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php elseif ($page == 'setting_gelombang'): ?>
                    <!-- KONTEN SETTING GELOMBANG -->
                    <div class="form-container">
                        <h4><i class="fa-solid fa-pen-to-square"></i> Kelola Gelombang Pendaftaran</h4>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="id_gelombang">
                            <div class="form-group">
                                <label>Nama Gelombang</label>
                                <select name="nama_gelombang" class="form-control" required>
                                    <option value="">-- Pilih Gelombang --</option>
                                    <option value="Gelombang 1">Gelombang 1</option>
                                    <option value="Gelombang 2">Gelombang 2</option>
                                    <option value="Gelombang 3">Gelombang 3</option>
                                </select>
                            </div>
                            <div style="display:flex; gap:20px; margin-bottom:20px;">
                                <div style="flex:1">
                                    <label>Tanggal Buka</label>
                                    <input type="date" name="tanggal_buka" class="form-control" required>
                                </div>
                                <div style="flex:1">
                                    <label>Tanggal Tutup</label>
                                    <input type="date" name="tanggal_tutup" class="form-control" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Status Aktif</label>
                                <select name="status" class="form-control">
                                    <option value="Tutup">Tutup</option>
                                    <option value="Aktif">Aktif (Hanya 1 gelombang bisa aktif)</option>
                                </select>
                            </div>
                            <button type="submit" name="simpan_gelombang" class="btn btn-primary"><i class="fa-solid fa-save"></i> Simpan Data</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>Nama Gelombang</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $gel = $pdo->query("SELECT * FROM gelombang")->fetchAll(); foreach($gel as $g): ?>
                                <tr>
                                    <td><b><?=htmlspecialchars($g['nama_gelombang'])?></b></td>
                                    <td><?=htmlspecialchars($g['tanggal_buka'])?> s/d <?=htmlspecialchars($g['tanggal_tutup'])?></td>
                                    <td><?=($g['status']=='Aktif')?'<span class="status-badge" style="background:#10b981;color:white">Aktif</span>':'<span class="status-badge" style="background:#64748b;color:white">Tutup</span>'?></td>
                                    <td><a href="?page=setting_gelombang&hapus_gelombang=<?=$g['id']?>&token=<?= $csrf_token ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus gelombang ini?')"><i class="fa-solid fa-trash"></i> Hapus</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($page == 'manajemen_user'): ?>
                    <!-- KONTEN MANAJEMEN USER -->
                    <?php if(isset($_GET['action']) && $_GET['action'] == 'edit_user'): $uid=filter_var($_GET['id'], FILTER_VALIDATE_INT); $eu=$pdo->prepare("SELECT * FROM users WHERE id=?"); $eu->execute([$uid]); $u_edit=$eu->fetch(); if($u_edit): ?>
                        <div class="form-container">
                            <h4>Edit Data User: <?=htmlspecialchars($u_edit['username'])?></h4>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                <input type="hidden" name="user_id" value="<?=$u_edit['id']?>">
                                <div class="form-group"><label>Username</label><input type="text" name="username" class="form-control" value="<?=htmlspecialchars($u_edit['username'])?>" required></div>
                                <div class="form-group"><label>Password Baru (Opsional)</label><input type="password" name="password" class="form-control" placeholder="Biarkan kosong jika tidak diubah"></div>
                                <button type="submit" name="update_user" class="btn btn-success"><i class="fa-solid fa-save"></i> Simpan Perubahan</button> <a href="?page=manajemen_user" class="btn btn-warning"><i class="fa-solid fa-times"></i> Batal</a>
                            </form>
                        </div>
                    <?php endif; endif; ?>
                    
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>Nama Lengkap</th><th>Username</th><th>Level</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $usrs = $pdo->query("SELECT * FROM users ORDER BY id DESC LIMIT 50")->fetchAll(); foreach($usrs as $u): ?>
                                <tr>
                                    <td><?=htmlspecialchars($u['nama'] ?? 'User System')?></td>
                                    <td><?=htmlspecialchars($u['username'])?></td>
                                    <td><span class="status-badge" style="background:<?=($u['role']=='admin'?'#0f172a':'#3b82f6')?>;color:white"><?=strtoupper($u['role'])?></span></td>
                                    <td>
                                        <a href="?page=manajemen_user&action=edit_user&id=<?=$u['id']?>" class="btn btn-warning btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                                        <?php if($u['role']!='admin'): ?>
                                            <a href="?action=hapus_user&id=<?=$u['id']?>&token=<?= $csrf_token ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus user ini?')"><i class="fa-solid fa-trash"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($page == 'laporan'): ?>
                    <!-- KONTEN LAPORAN -->
                    <div class="dashboard-cards" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                        <div class="d-card card-blue" style="display:block;">
                            <h3><i class="fa-solid fa-file-excel"></i> Laporan Excel</h3>
                            <p style="color:#64748b; font-size:0.9rem; margin-bottom:15px;">Download rekapitulasi data seluruh siswa pendaftar dalam format Excel (.xls).</p>
                            <button class="btn btn-primary" onclick="exportExcel()">Export Data Excel</button>
                        </div>
                        <div class="d-card card-purple" style="display:block;">
                            <h3><i class="fa-solid fa-print"></i> Cetak Formulir Massal</h3>
                            <p style="color:#64748b; font-size:0.9rem; margin-bottom:15px;">Cetak semua formulir pendaftaran siswa sekaligus dalam satu file PDF.</p>
                            <button class="btn btn-warning" onclick="window.open('cetak_semua.php', '_blank')">Cetak Semua PDF</button>
                        </div>
                        <div class="d-card card-green" style="display:block;">
                            <h3><i class="fa-solid fa-download"></i> Arsip Berkas</h3>
                            <p style="color:#64748b; font-size:0.9rem; margin-bottom:15px;">Unduh semua berkas upload siswa dalam format ZIP.</p>
                            <div style="display:flex; gap:10px;">
                                <form method="GET" style="flex:1;">
                                    <input type="hidden" name="page" value="laporan">
                                    <select name="jenis_berkas" class="form-control" style="margin-bottom:0;" onchange="this.form.submit()">
                                        <option value="semua" <?=($_GET['jenis_berkas']??'')=='semua'?'selected':''?>>Semua Berkas</option>
                                        <option value="kk" <?=($_GET['jenis_berkas']??'')=='kk'?'selected':''?>>Kartu Keluarga</option>
                                        <option value="akta" <?=($_GET['jenis_berkas']??'')=='akta'?'selected':''?>>Akta Kelahiran</option>
                                        <option value="ijazah" <?=($_GET['jenis_berkas']??'')=='ijazah'?'selected':''?>>Ijazah/SKL</option>
                                        <option value="kip" <?=($_GET['jenis_berkas']??'')=='kip'?'selected':''?>>Kartu KIP</option>
                                    </select>
                                </form>
                                <a href="?page=laporan&action=download_zip&jenis_berkas=<?= htmlspecialchars($_GET['jenis_berkas'] ?? 'semua') ?>" class="btn btn-success" title="Download ZIP"><i class="fa-solid fa-file-zipper"></i> ZIP</a>
                            </div>
                        </div>
                    </div>

                    <!-- TABEL FILE DENGAN FILTER (FIXED) -->
                    <div class="table-responsive no-print" style="margin-top:30px;">
                        <div style="padding:20px; background:#f8fafc; border-bottom:1px solid #e2e8f0;">
                            <h4 style="margin:0;">Daftar File: <?=strtoupper(htmlspecialchars($_GET['jenis_berkas'] ?? 'SEMUA BERKAS'))?></h4>
                        </div>
                        <table>
                            <thead><tr><th>Nama Siswa</th><th>Jenis Dokumen</th><th>Link Download</th></tr></thead>
                            <tbody>
                            <?php 
                                $jenis = $_GET['jenis_berkas'] ?? 'semua';
                                $files = [];
                                
                                // Logika Pengambilan File
                                if ($jenis == 'semua') {
                                    $sql = "SELECT s.nama_lengkap, d.scan_kk, d.scan_akta, d.scan_ijazah, s.file_kip FROM students s LEFT JOIN documents d ON s.id=d.student_id LIMIT 50";
                                    $rows = $pdo->query($sql)->fetchAll();
                                    foreach($rows as $r) {
                                        if(!empty($r['scan_kk'])) $files[] = ['nama'=>$r['nama_lengkap'], 'jenis'=>'Kartu Keluarga', 'file'=>$r['scan_kk']];
                                        if(!empty($r['scan_akta'])) $files[] = ['nama'=>$r['nama_lengkap'], 'jenis'=>'Akta Kelahiran', 'file'=>$r['scan_akta']];
                                        if(!empty($r['scan_ijazah'])) $files[] = ['nama'=>$r['nama_lengkap'], 'jenis'=>'Ijazah', 'file'=>$r['scan_ijazah']];
                                        if(!empty($r['file_kip'])) $files[] = ['nama'=>$r['nama_lengkap'], 'jenis'=>'Kartu KIP', 'file'=>$r['file_kip']];
                                    }
                                } else {
                                    // Logika per jenis
                                    $col = ($jenis == 'kip') ? 'file_kip' : 'scan_'.$jenis;
                                    $tableTarget = ($jenis == 'kip') ? 'students s' : 'students s JOIN documents d ON s.id=d.student_id';
                                    $whereCol = ($jenis == 'kip') ? 's.file_kip' : 'd.'.$col;
                                    
                                    $sql = "SELECT s.nama_lengkap, $whereCol as f FROM $tableTarget WHERE $whereCol IS NOT NULL LIMIT 50";
                                    $rows = $pdo->query($sql)->fetchAll();
                                    foreach($rows as $r) { 
                                        $label = match($jenis) { 'kk'=>'Kartu Keluarga', 'akta'=>'Akta Kelahiran', 'ijazah'=>'Ijazah', 'kip'=>'Kartu KIP', default=>strtoupper($jenis) };
                                        $files[] = ['nama'=>$r['nama_lengkap'], 'jenis'=>$label, 'file'=>$r['f']]; 
                                    }
                                }

                                if(count($files) > 0):
                                    foreach($files as $f): 
                            ?>
                            <tr>
                                <td><b><?=htmlspecialchars($f['nama'])?></b></td>
                                <td><span class="status-badge" style="background:#cbd5e1; color:#334155;"><?=htmlspecialchars($f['jenis'])?></span></td>
                                <td><a href="../assets/uploads/<?=htmlspecialchars($f['file'])?>" download class="btn btn-success btn-sm"><i class="fa-solid fa-download"></i> Unduh File</a></td>
                            </tr>
                            <?php 
                                    endforeach; 
                                else: 
                            ?>
                            <tr><td colspan="3" style="text-align:center; padding:30px;">Tidak ada file ditemukan untuk kategori ini.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Hidden Table for Excel Export -->
                    <div id="excelData" style="display:none;">
                        <table border="1">
                            <thead>
                                <tr>
                                    <th colspan="11" style="background:#f0f0f0;">DATA SISWA</th>
                                    <th colspan="6" style="background:#d1fae5;">DATA AYAH</th>
                                    <th colspan="5" style="background:#fce7f3;">DATA IBU</th>
                                    <th colspan="6" style="background:#e0f2fe;">DATA ALAMAT</th>
                                    <th style="background:#f3f4f6;">STATUS</th>
                                </tr>
                                <tr>
                                    <!-- SISWA -->
                                    <th>No</th>
                                    <th>NISN</th>
                                    <th>NIK Siswa</th>
                                    <th>Nama Lengkap</th>
                                    <th>Tempat Lahir</th>
                                    <th>Tanggal Lahir</th>
                                    <th>Jenis Kelamin</th>
                                    <th>Agama</th>
                                    <th>Asal Sekolah</th>
                                    <th>Status KIP</th>
                                    <th>No KIP</th>
                                    
                                    <!-- AYAH -->
                                    <th>NIK Ayah</th>
                                    <th>Nama Ayah</th>
                                    <th>Tahun Lahir Ayah</th>
                                    <th>Pendidikan Ayah</th>
                                    <th>Pekerjaan Ayah</th>
                                    <th>No HP</th>

                                    <!-- IBU -->
                                    <th>NIK Ibu</th>
                                    <th>Nama Ibu</th>
                                    <th>Tahun Lahir Ibu</th>
                                    <th>Pendidikan Ibu</th>
                                    <th>Pekerjaan Ibu</th>

                                    <!-- ALAMAT -->
                                    <th>Alamat Jalan</th>
                                    <th>RT/RW</th>
                                    <th>Desa/Kel</th>
                                    <th>Kecamatan</th>
                                    <th>Kabupaten</th>
                                    <th>Provinsi</th>

                                    <!-- STATUS -->
                                    <th>Status Pendaftaran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $allData = $pdo->query("SELECT * FROM students ORDER BY nama_lengkap ASC")->fetchAll(); 
                                $no=1; 
                                foreach($allData as $row): 
                                ?>
                                <tr>
                                    <!-- SISWA -->
                                    <td><?=$no++?></td>
                                    <td>'<?=htmlspecialchars($row['nisn'])?></td>
                                    <td>'<?=htmlspecialchars($row['nik_siswa'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['nama_lengkap'])?></td>
                                    <td><?=htmlspecialchars($row['tempat_lahir'])?></td>
                                    <td><?=htmlspecialchars($row['tanggal_lahir'])?></td>
                                    <td><?=htmlspecialchars($row['jenis_kelamin'])?></td>
                                    <td><?=htmlspecialchars($row['agama'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['asal_sekolah'])?></td>
                                    <td><?=htmlspecialchars($row['kip_status'] ?? 'Tidak')?></td>
                                    <td>'<?=htmlspecialchars($row['no_kip'] ?? '-')?></td>

                                    <!-- AYAH -->
                                    <td>'<?=htmlspecialchars($row['nik_ayah'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['nama_ayah'])?></td>
                                    <td><?=htmlspecialchars($row['tanggal_lahir_ayah'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['pendidikan_ayah'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['pekerjaan_ayah'] ?? '-')?></td>
                                    <td>'<?=htmlspecialchars($row['no_hp_ayah'])?></td>

                                    <!-- IBU -->
                                    <td>'<?=htmlspecialchars($row['nik_ibu'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['nama_ibu'])?></td>
                                    <td><?=htmlspecialchars($row['tanggal_lahir_ibu'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['pendidikan_ibu'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['pekerjaan_ibu'] ?? '-')?></td>

                                    <!-- ALAMAT -->
                                    <td><?=htmlspecialchars($row['alamat'])?></td>
                                    <td><?=htmlspecialchars($row['rt_rw'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['desa'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['kecamatan'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['kabupaten'] ?? '-')?></td>
                                    <td><?=htmlspecialchars($row['provinsi'] ?? '-')?></td>

                                    <!-- STATUS -->
                                    <td><?=htmlspecialchars($row['status_pendaftaran'])?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <script>
                        function exportExcel(){
                            var h=document.getElementById("excelData").innerHTML;
                            var b=new Blob([h],{type:"application/vnd.ms-excel"});
                            var u=URL.createObjectURL(b);
                            var a=document.createElement("a");
                            a.href=u;
                            a.download="Data_PPDB_Lengkap.xls";
                            a.click();
                        }
                    </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>