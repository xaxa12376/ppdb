<?php
// Filename: siswa/dashboard.php

// 1. Panggil koneksi terlebih dahulu
require '../config/koneksi.php';

// 2. Konfigurasi Keamanan Sesi
if (session_status() == PHP_SESSION_NONE) {
    // Mencegah akses cookie via Javascript (XSS protection)
    ini_set('session.cookie_httponly', 1);
    // Memaksa penggunaan cookie saja (tidak lewat URL)
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// 3. Security Headers
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");

// 4. Cek Login Siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'siswa') {
    header("Location: ../login.php");
    exit;
}

// 5. Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Fungsi Validasi CSRF
function validateCSRF() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('<div style="color:red;padding:20px;text-align:center;font-family:sans-serif;"><h3>Akses Ditolak!</h3>Token keamanan tidak valid. Silakan refresh halaman dan coba lagi.</div>');
    }
}

$user_id = $_SESSION['user_id'];
$page = $_GET['page'] ?? 'dashboard';

// Ambil Data Siswa
$stmt = $pdo->prepare("
    SELECT s.*, g.nama_gelombang 
    FROM students s 
    LEFT JOIN gelombang g ON s.gelombang_id = g.id 
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$siswa = $stmt->fetch();
$student_id = $siswa['id'] ?? null;

// Ambil Gelombang Aktif
$stmtActive = $pdo->query("SELECT nama_gelombang FROM gelombang WHERE status='Aktif' LIMIT 1");
$gelombangAktif = $stmtActive->fetchColumn();
$displayGelombang = !empty($siswa['nama_gelombang']) ? $siswa['nama_gelombang'] : ($gelombangAktif ?: 'Belum Ada Gelombang Dibuka');

// --- DATA LIST UNTUK DROPDOWN ---
$list_pendidikan = ["Tidak Sekolah", "SD/Sederajat", "SMP/Sederajat", "SMA/Sederajat", "D1", "D2", "D3", "S1/D4", "S2", "S3"];
$list_pekerjaan = ["Tidak Bekerja", "PNS/TNI/Polri", "Karyawan Swasta", "Wiraswasta", "Petani", "Nelayan", "Buruh", "Pedagang", "Ibu Rumah Tangga", "Pensiunan", "Lainnya"];

// --- FUNGSI UPLOAD FILE (Validasi Nama File Diperketat) ---
function uploadFile($fileInput, $studentId, $prefix, $namaSiswa, $existingFile = null) {
    if ($fileInput['error'] == 0) {
        $maxSize = 5 * 1024 * 1024; // Batasi 5MB
        if ($fileInput['size'] > $maxSize) {
            echo "<script>alert('Ukuran file " . htmlspecialchars($prefix) . " terlalu besar! Maksimal 5MB.');</script>";
            return null;
        }
        
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($fileInput['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
             echo "<script>alert('Format file tidak valid! Hanya JPG, PNG, PDF.');</script>";
             return null;
        }

        // Sanitasi nama file
        $cleanName = preg_replace('/[^A-Za-z0-9]/', '', $namaSiswa);
        $filename = $prefix . "_" . $cleanName . "_" . time() . "." . $ext;
        $destination = "../assets/uploads/" . $filename;
        
        if (!is_dir('../assets/uploads')) mkdir('../assets/uploads', 0777, true);
        
        // Hapus file lama jika aman (validasi path traversal)
        if ($existingFile && file_exists("../assets/uploads/" . $existingFile) && basename($existingFile) == $existingFile) {
            unlink("../assets/uploads/" . $existingFile);
        }
        
        if (move_uploaded_file($fileInput['tmp_name'], $destination)) return $filename;
    }
    return null;
}

// --- LOGIC 1: SIMPAN BIODATA ---
if (isset($_POST['simpan_biodata'])) {
    validateCSRF(); // Cek Token Keamanan
    
    // Tangkap Data Input (Sanitasi dasar)
    $nisn = trim(htmlspecialchars($_POST['nisn']));
    $nik_siswa = trim(htmlspecialchars($_POST['nik_siswa'])); // ADDED: NIK Siswa
    $nama = htmlspecialchars($_POST['nama_lengkap']); 
    $tempat = htmlspecialchars($_POST['tempat_lahir']);
    $tgl = $_POST['tanggal_lahir']; 
    $jk = $_POST['jenis_kelamin']; 
    $agama = $_POST['agama']; 
    $sekolah = htmlspecialchars($_POST['asal_sekolah']);
    $kip_status = isset($_POST['kip_status']) ? 'Ya' : 'Tidak'; 
    $no_kip = htmlspecialchars($_POST['no_kip'] ?? '');
    
    // Data Orang Tua
    $nik_ayah = htmlspecialchars($_POST['nik_ayah']); // ADDED: NIK Ayah
    $nama_ayah = htmlspecialchars($_POST['nama_ayah']); 
    $no_hp_ayah = htmlspecialchars($_POST['no_hp_ayah']);
    $tmpt_ayah = htmlspecialchars($_POST['tempat_lahir_ayah']); 
    $tgl_ayah = $_POST['tanggal_lahir_ayah']; 
    $pend_ayah = $_POST['pendidikan_ayah']; 
    $pek_ayah = $_POST['pekerjaan_ayah']; 
    
    $nik_ibu = htmlspecialchars($_POST['nik_ibu']); // ADDED: NIK Ibu
    $nama_ibu = htmlspecialchars($_POST['nama_ibu']); 
    $tmpt_ibu = htmlspecialchars($_POST['tempat_lahir_ibu']); 
    $tgl_ibu = $_POST['tanggal_lahir_ibu']; 
    $pend_ibu = $_POST['pendidikan_ibu']; 
    $pek_ibu = $_POST['pekerjaan_ibu'];
    
    // Alamat
    $alamat = htmlspecialchars($_POST['alamat']); 
    $rt = htmlspecialchars($_POST['rt'] ?? '');
    $rw = htmlspecialchars($_POST['rw'] ?? '');
    $rt_rw = $rt . '/' . $rw;
    $desa = htmlspecialchars($_POST['desa']); 
    $kec = htmlspecialchars($_POST['kecamatan']); 
    $kab = htmlspecialchars($_POST['kabupaten']); 
    $prov = htmlspecialchars($_POST['provinsi']);

    try {
        // Validasi Duplikasi NISN
        if ($siswa) {
            $stmtCek = $pdo->prepare("SELECT id FROM students WHERE nisn = ? AND user_id != ?");
            $stmtCek->execute([$nisn, $user_id]);
        } else {
            $stmtCek = $pdo->prepare("SELECT id FROM students WHERE nisn = ?");
            $stmtCek->execute([$nisn]);
        }

        if ($stmtCek->rowCount() > 0) {
            echo "<script>alert('GAGAL SIMPAN: NISN $nisn sudah terdaftar!'); window.history.back();</script>";
            exit;
        }

        // Simpan / Update
        if ($siswa) {
            // UPDATED: Added nik_siswa, nik_ayah, nik_ibu to query and execution array
            $sql = "UPDATE students SET nisn=?, nik_siswa=?, nama_lengkap=?, tempat_lahir=?, tanggal_lahir=?, jenis_kelamin=?, agama=?, asal_sekolah=?, kip_status=?, no_kip=?, nik_ayah=?, nama_ayah=?, no_hp_ayah=?, tempat_lahir_ayah=?, tanggal_lahir_ayah=?, pendidikan_ayah=?, pekerjaan_ayah=?, nik_ibu=?, nama_ibu=?, tempat_lahir_ibu=?, tanggal_lahir_ibu=?, pendidikan_ibu=?, pekerjaan_ibu=?, alamat=?, rt_rw=?, desa=?, kecamatan=?, kabupaten=?, provinsi=? WHERE user_id=?";
            $pdo->prepare($sql)->execute([$nisn, $nik_siswa, $nama, $tempat, $tgl, $jk, $agama, $sekolah, $kip_status, $no_kip, $nik_ayah, $nama_ayah, $no_hp_ayah, $tmpt_ayah, $tgl_ayah, $pend_ayah, $pek_ayah, $nik_ibu, $nama_ibu, $tmpt_ibu, $tgl_ibu, $pend_ibu, $pek_ibu, $alamat, $rt_rw, $desa, $kec, $kab, $prov, $user_id]);
            $current_id = $siswa['id'];
        } else {
            // UPDATED: Added nik_siswa, nik_ayah, nik_ibu to query and execution array
            $stmtGel = $pdo->query("SELECT id FROM gelombang WHERE status='Aktif' LIMIT 1"); 
            $gel = $stmtGel->fetch(); $gid = $gel ? $gel['id'] : null;
            
            $sql = "INSERT INTO students (user_id, gelombang_id, nisn, nik_siswa, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, agama, asal_sekolah, kip_status, no_kip, nik_ayah, nama_ayah, no_hp_ayah, tempat_lahir_ayah, tanggal_lahir_ayah, pendidikan_ayah, pekerjaan_ayah, nik_ibu, nama_ibu, tempat_lahir_ibu, tanggal_lahir_ibu, pendidikan_ibu, pekerjaan_ibu, alamat, rt_rw, desa, kecamatan, kabupaten, provinsi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$user_id, $gid, $nisn, $nik_siswa, $nama, $tempat, $tgl, $jk, $agama, $sekolah, $kip_status, $no_kip, $nik_ayah, $nama_ayah, $no_hp_ayah, $tmpt_ayah, $tgl_ayah, $pend_ayah, $pek_ayah, $nik_ibu, $nama_ibu, $tmpt_ibu, $tgl_ibu, $pend_ibu, $pek_ibu, $alamat, $rt_rw, $desa, $kec, $kab, $prov]);
            $current_id = $pdo->lastInsertId();
        }
        
        if ($kip_status == 'Ya' && !empty($_FILES['file_kip']['name'])) {
            $upl = uploadFile($_FILES['file_kip'], $current_id, 'KIP', $nama, $siswa['file_kip']??null);
            if($upl) $pdo->prepare("UPDATE students SET file_kip=? WHERE id=?")->execute([$upl, $current_id]);
        }
        
        if (($siswa['status_pendaftaran']??'') == 'Ditolak') {
            $pdo->prepare("UPDATE students SET status_pendaftaran = 'Diverifikasi', pesan_penolakan = NULL WHERE id = ?")->execute([$current_id]);
        }

        echo "<script>alert('Biodata tersimpan! Lanjutkan upload berkas.'); window.location='?page=upload';</script>";
        
    } catch(PDOException $e) { 
        error_log($e->getMessage()); // Log error server
        echo "<script>alert('Gagal menyimpan data. Pastikan kolom NIK sudah ada di database.');</script>"; 
    }
}

// --- LOGIC 2: UPLOAD BERKAS ---
if (isset($_POST['upload_berkas']) && $student_id) {
    validateCSRF(); // Cek Token Keamanan

    $stmtD = $pdo->prepare("SELECT * FROM documents WHERE student_id=?"); $stmtD->execute([$student_id]); $doc=$stmtD->fetch();
    $nm = $siswa['nama_lengkap']??'Siswa';
    
    $kk = uploadFile($_FILES['scan_kk'], $student_id, 'KK', $nm, $doc['scan_kk']??null);
    $akta = uploadFile($_FILES['scan_akta'], $student_id, 'AKTA', $nm, $doc['scan_akta']??null);
    $ijazah = uploadFile($_FILES['scan_ijazah'], $student_id, 'IJAZAH', $nm, $doc['scan_ijazah']??null);

    if ($doc) {
        $sql="UPDATE documents SET "; $p=[];
        if($kk){$sql.="scan_kk=?, ";$p[]=$kk;} if($akta){$sql.="scan_akta=?, ";$p[]=$akta;} if($ijazah){$sql.="scan_ijazah=?, ";$p[]=$ijazah;}
        if(!empty($p)){ $sql=rtrim($sql,", ")." WHERE student_id=?"; $p[]=$student_id; $pdo->prepare($sql)->execute($p); }
    } else {
        $pdo->prepare("INSERT INTO documents (student_id, scan_kk, scan_akta, scan_ijazah) VALUES (?,?,?,?)")->execute([$student_id, $kk, $akta, $ijazah]);
    }
    if (($siswa['status_pendaftaran']??'') == 'Ditolak') {
        $pdo->prepare("UPDATE students SET status_pendaftaran = 'Diverifikasi', pesan_penolakan = NULL WHERE id = ?")->execute([$student_id]);
    }
    echo "<script>alert('Berkas berhasil diupload!'); window.location='?page=upload';</script>";
}

$dokumen = null;
if ($student_id) { $q = $pdo->prepare("SELECT * FROM documents WHERE student_id=?"); $q->execute([$student_id]); $dokumen=$q->fetch(); }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Panel Siswa - MTs Nurul Huda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* --- GLOBAL & RESET (Match Admin Style) --- */
        :root {
            --primary: #198754;
            --primary-dark: #0f5132;
            --light-green: #d1e7dd;
            --bg-body: #f8f9fa;
            --sidebar-width: 260px;
            --text-dark: #212529;
            --text-light: #6c757d;
        }
        
        * { box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-body); margin: 0; color: var(--text-dark); font-size: 14px; }
        a { text-decoration: none; }
        .admin-wrapper { display: flex; min-height: 100vh; }
        
        /* --- SIDEBAR --- */
        .sidebar { 
            width: var(--sidebar-width); 
            background: linear-gradient(180deg, var(--primary-dark) 0%, #082f1c 100%);
            color: white; 
            flex-shrink: 0; 
            display: flex; flex-direction: column; transition: all 0.3s; box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 100;
        }
        .sidebar-header { padding: 25px 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header img { width: 70px; height: 70px; background: white; border-radius: 50%; padding: 5px; margin-bottom: 15px; box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
        .sidebar-header h3 { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: 1px; color: var(--light-green); }
        
        .sidebar-menu { margin-top: 20px; flex: 1; padding: 0 15px; }
        .sidebar a { display: flex; align-items: center; padding: 12px 15px; color: rgba(255,255,255,0.8); transition: all 0.3s; border-radius: 10px; font-weight: 500; font-size: 0.9rem; margin-bottom: 8px; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255, 255, 255, 0.15); color: white; transform: translateX(5px); }
        .sidebar a i { margin-right: 15px; width: 20px; text-align: center; font-size: 1.1rem; }
        
        /* --- MAIN CONTENT --- */
        .main-content { flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .top-bar { background: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.03); z-index: 10; }
        .page-title { font-size: 1.3rem; font-weight: 700; color: var(--primary-dark); margin: 0; }
        .user-info { display: flex; align-items: center; gap: 15px; font-weight: 500; color: var(--text-light); font-size: 0.9rem; }
        .btn-logout { background: white; color: #dc3545; border: 1px solid #dc3545; padding: 6px 15px; border-radius: 30px; font-size: 0.85rem; font-weight: 600; transition: 0.3s; display: flex; align-items: center; gap: 5px; }
        .btn-logout:hover { background: #dc3545; color: white; }
        .content-area { flex: 1; padding: 30px; overflow-y: auto; }
        
        /* --- COMPONENTS --- */
        .form-container { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 5px 25px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .form-section-title { 
            margin: 25px 0 20px; 
            padding-bottom: 10px; 
            border-bottom: 2px solid #e9ecef; 
            color: var(--primary); 
            font-weight: 700; 
            font-size: 1.1rem; 
            display: flex; align-items: center; gap: 10px; 
        }
        
        .row { display: flex; gap: 20px; margin-bottom: 15px; } .col { flex: 1; }
        label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.85rem; color: var(--text-dark); }
        .form-control { width: 100%; padding: 12px 15px; border: 2px solid #e9ecef; border-radius: 12px; font-size: 0.9rem; transition: all 0.3s; font-family: 'Poppins', sans-serif; }
        .form-control:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.1); }
        
        .btn-primary { background: linear-gradient(45deg, #198754, #157347); color: white; border: none; padding: 12px 25px; border-radius: 12px; font-weight: 600; cursor: pointer; transition: 0.3s; font-size: 0.95rem; display: inline-flex; align-items: center; gap: 10px; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(25, 135, 84, 0.2); }
        
        /* Status Box */
        .status-box { padding: 25px; border-radius: 15px; text-align: center; font-weight: 600; margin-bottom: 25px; border: 1px solid transparent; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .status-waiting { background: #fff8e1; color: #b45309; border-color: #fcd34d; }
        .status-verified { background: #e0f2fe; color: #0369a1; border-color: #7dd3fc; }
        .status-accepted { background: #dcfce7; color: #15803d; border-color: #86efac; }
        .status-rejected { background: #fee2e2; color: #b91c1c; border-color: #fca5a5; }
        
        /* Welcome Card */
        .welcome-card { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; padding: 30px; border-radius: 20px; margin-bottom: 25px; box-shadow: 0 10px 20px rgba(25, 135, 84, 0.2); }
        .welcome-card h3 { margin: 0 0 10px; font-size: 1.5rem; }
        .welcome-card p { opacity: 0.9; margin: 0; }
        
        /* Steps */
        .steps { display: flex; justify-content: space-between; margin-bottom: 30px; position: relative; }
        .steps::before { content: ''; position: absolute; top: 15px; left: 0; width: 100%; height: 2px; background: #e9ecef; z-index: 0; }
        .step { position: relative; z-index: 1; text-align: center; width: 33.33%; }
        .step-circle { width: 35px; height: 35px; background: #e9ecef; border-radius: 50%; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--text-light); transition: 0.3s; }
        .step.active .step-circle { background: var(--primary); color: white; box-shadow: 0 0 0 5px rgba(25, 135, 84, 0.1); }
        .step-label { font-size: 0.8rem; font-weight: 600; color: var(--text-light); }
        .step.active .step-label { color: var(--primary); }

        /* Upload Styles */
        .upload-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; margin-bottom: 20px; }
        .upload-card { background: white; border: 2px dashed #e9ecef; border-radius: 15px; padding: 30px 20px; text-align: center; transition: all 0.3s; position: relative; }
        .upload-card:hover { border-color: var(--primary); background: #f8fffa; transform: translateY(-5px); }
        .upload-card.is-uploaded { border-style: solid; border-color: #d1e7dd; background: #f0fdf4; }
        .upload-icon-circle { width: 60px; height: 60px; background: #f8f9fa; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; font-size: 1.5rem; color: #adb5bd; transition: 0.3s; }
        .upload-card.is-uploaded .upload-icon-circle { background: #d1e7dd; color: var(--primary); }
        .upload-status { font-size: 0.75rem; text-transform: uppercase; font-weight: 700; padding: 5px 12px; border-radius: 20px; background: #e9ecef; color: var(--text-light); display: inline-block; margin-bottom: 15px; }
        .upload-card.is-uploaded .upload-status { background: var(--primary); color: white; }
        .custom-file-input { font-size: 0.85rem; width: 100%; }
        .btn-view-file { display: inline-block; margin-top: 10px; color: var(--primary); font-size: 0.85rem; font-weight: 600; text-decoration: underline; }

        /* Contact & Pengumuman Cards */
        .contact-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .contact-card { background: white; border: 1px solid #e9ecef; padding: 25px; border-radius: 15px; display: flex; align-items: center; gap: 20px; transition: 0.3s; }
        .contact-card:hover { box-shadow: 0 10px 20px rgba(0,0,0,0.05); border-color: var(--primary); }
        .contact-icon { width: 55px; height: 55px; background: #e0f2f1; color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; }
        .btn-wa { background: #25D366; color: white; padding: 8px 15px; border-radius: 20px; text-decoration: none; font-size: 0.8rem; font-weight: 600; display: inline-block; margin-top: 5px; }
        
        .announce-card { text-align: center; padding: 50px 20px; border: 2px solid #e9ecef; border-radius: 20px; background: #fff; }
        .announce-icon { width: 100px; height: 100px; background: #d1e7dd; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px; font-size: 3.5rem; color: var(--primary); }

        @media (max-width: 768px) {
            .admin-wrapper { flex-direction: column; } .sidebar { width: 100%; } .row { flex-direction: column; gap: 15px; }
            .top-bar { padding: 15px 20px; } .content-area { padding: 15px; } .upload-grid, .contact-grid { grid-template-columns: 1fr; }
        }
        
        .no-print { }
    </style>
    <script>
        function onlyNumbers(evt) { var charCode = (evt.which) ? evt.which : evt.keyCode; return !(charCode > 31 && (charCode < 48 || charCode > 57)); }
        function onlyLetters(evt) { var charCode = (evt.which) ? evt.which : evt.keyCode; return ((charCode >= 65 && charCode <= 90) || (charCode >= 97 && charCode <= 122) || charCode == 32); }
        function hitungUsia() { var tgl = document.getElementById('tanggal_lahir').value; if(tgl) { var today = new Date(); var birth = new Date(tgl); var age = today.getFullYear() - birth.getFullYear(); var m = today.getMonth() - birth.getMonth(); if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--; document.getElementById('usia').value = age + " Tahun"; } }
        function toggleKIP() { document.getElementById('kipForm').style.display = document.getElementById('kipCheck').checked ? 'block' : 'none'; }
        window.onload = function() { hitungUsia(); toggleKIP(); };

        // Anti Inspect & Right Click
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
        });
        document.onkeydown = function(e) {
            if(event.keyCode == 123) return false;
            if(e.ctrlKey && e.shiftKey && (e.keyCode == 'I'.charCodeAt(0) || e.keyCode == 'C'.charCodeAt(0) || e.keyCode == 'J'.charCodeAt(0))) return false;
            if(e.ctrlKey && e.keyCode == 'U'.charCodeAt(0)) return false;
        }
    </script>
</head>
<body>
    <div class="admin-wrapper">
        <div class="sidebar no-print">
            <div class="sidebar-header">
                <img src="../assets/img/logo.png" alt="Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block'">
                <i class="fa-solid fa-school" style="display:none; font-size:40px; color:#d1e7dd; margin-bottom:10px;"></i>
                <h3>PANEL SISWA<br>PPDB MTS</h3>
            </div>
            <div class="sidebar-menu">
                <a href="?page=dashboard" class="<?=$page=='dashboard'?'active':''?>"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="?page=biodata" class="<?=$page=='biodata'?'active':''?>"><i class="fa-solid fa-user-pen"></i> Biodata Diri</a>
                <a href="?page=upload" class="<?=$page=='upload'?'active':''?>"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Berkas</a>
                <a href="?page=pengumuman" class="<?=$page=='pengumuman'?'active':''?>"><i class="fa-solid fa-bullhorn"></i> Pengumuman</a>
                <a href="?page=contact" class="<?=$page=='contact'?'active':''?>"><i class="fa-solid fa-address-book"></i> Kontak Panitia</a>
            </div>
        </div>

        <div class="main-content">
            <div class="top-bar no-print">
                <h2 class="page-title"><?= ucfirst($page) ?></h2>
                <div class="user-info">
                    Halo, <?= htmlspecialchars($_SESSION['nama']) ?> 
                    <a href="../logout.php" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                </div>
            </div>

            <div class="content-area">
                
                <!-- 1. DASHBOARD -->
                <?php if ($page == 'dashboard'): ?>
                    
                    <div class="welcome-card">
                        <h3>Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?>! 👋</h3>
                        <p>Selamat datang di sistem PPDB Online MTs Nurul Huda. Silakan lengkapi data diri Anda untuk melanjutkan proses pendaftaran.</p>
                    </div>

                    <div class="steps">
                        <div class="step <?= (!empty($siswa['nisn'])) ? 'active' : '' ?>">
                            <div class="step-circle">1</div>
                            <div class="step-label">Biodata</div>
                        </div>
                        <div class="step <?= (!empty($dokumen['scan_kk'])) ? 'active' : '' ?>">
                            <div class="step-circle">2</div>
                            <div class="step-label">Upload Berkas</div>
                        </div>
                        <div class="step <?= ($siswa['status_pendaftaran'] == 'Diterima') ? 'active' : '' ?>">
                            <div class="step-circle">3</div>
                            <div class="step-label">Pengumuman</div>
                        </div>
                    </div>

                    <div class="form-container">
                        <div style="background:#f0f9ff; padding:20px; border-radius:12px; border-left:5px solid #0ea5e9; color:#0369a1; margin-bottom:25px; display:flex; align-items:center; gap:15px;">
                            <i class="fa-solid fa-circle-info" style="font-size:1.5rem;"></i>
                            <div>
                                <div style="font-size:0.9rem; font-weight:600; text-transform:uppercase; color:#64748b; margin-bottom:3px;">Jalur Pendaftaran</div>
                                <div style="font-size:1.1rem; font-weight:700;"><?= htmlspecialchars($displayGelombang) ?></div>
                            </div>
                        </div>
                        
                        <?php 
                            $st = $siswa['status_pendaftaran'] ?? 'Belum Mendaftar';
                            $cls = ($st=='Diterima')?'status-accepted':(($st=='Ditolak')?'status-rejected':(($st=='Diverifikasi')?'status-verified':'status-waiting'));
                            $icon = ($st=='Diterima')?'fa-check-circle':(($st=='Ditolak')?'fa-times-circle':(($st=='Diverifikasi')?'fa-check-double':'fa-clock'));
                        ?>
                        <div class="status-box <?=$cls?>">
                            <i class="fa-solid <?=$icon?>" style="font-size:2rem; display:block; margin-bottom:10px;"></i>
                            STATUS: <?= strtoupper($st) ?>
                        </div>
                        
                        <?php if($st == 'Ditolak'): ?>
                            <div style="background:#fef2f2; padding:20px; border-radius:12px; border:1px solid #fee2e2; color:#991b1b;">
                                <strong style="display:flex; align-items:center; gap:10px; margin-bottom:5px;"><i class="fa-solid fa-triangle-exclamation"></i> Alasan Penolakan:</strong>
                                <?= nl2br(htmlspecialchars($siswa['pesan_penolakan']??'')) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                <!-- 2. BIODATA -->
                <?php elseif ($page == 'biodata'): ?>
                    <?php 
                        $rt_rw_db = $siswa['rt_rw'] ?? '';
                        $pecah = explode('/', $rt_rw_db);
                        $val_rt = isset($pecah[0]) ? $pecah[0] : '';
                        $val_rw = isset($pecah[1]) ? $pecah[1] : '';
                    ?>
                    <div class="form-container">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <!-- BAGIAN A -->
                            <div class="form-section-title"><i class="fa-solid fa-user"></i> Data Pribadi Siswa</div>
                            <div class="row">
                                <div class="col"><label>NIK Siswa</label><input type="text" name="nik_siswa" class="form-control" value="<?=htmlspecialchars($siswa['nik_siswa']??'')?>" required onkeypress="return onlyNumbers(event)" maxlength="16" placeholder="16 Digit Angka"></div>
                                <div class="col"><label>NISN</label><input type="text" name="nisn" class="form-control" value="<?=htmlspecialchars($siswa['nisn']??'')?>" required onkeypress="return onlyNumbers(event)" maxlength="15" placeholder="Nomor Induk Siswa Nasional"></div>
                            </div>
                            <div class="row">
                                <div class="col"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" class="form-control" value="<?=htmlspecialchars($siswa['nama_lengkap']??'')?>" required onkeypress="return onlyLetters(event)" placeholder="Sesuai Ijazah SD/MI"></div>
                            </div>
                            <div class="row">
                                <div class="col"><label>Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control" value="<?=htmlspecialchars($siswa['tempat_lahir']??'')?>" required></div>
                                <div class="col" style="display:flex; gap:15px;">
                                    <div style="flex:2"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" id="tanggal_lahir" class="form-control" value="<?=$siswa['tanggal_lahir']??''?>" required onchange="hitungUsia()"></div>
                                    <div style="flex:1"><label>Usia</label><input type="text" id="usia" class="form-control" readonly style="background:#e9ecef; text-align:center; font-weight:bold;"></div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col"><label>Jenis Kelamin</label><select name="jenis_kelamin" class="form-control"><option value="Laki-laki" <?=($siswa['jenis_kelamin']??'')=='Laki-laki'?'selected':''?>>Laki-laki</option><option value="Perempuan" <?=($siswa['jenis_kelamin']??'')=='Perempuan'?'selected':''?>>Perempuan</option></select></div>
                                <div class="col"><label>Agama</label><select name="agama" class="form-control"><option value="Islam" <?=($siswa['agama']??'')=='Islam'?'selected':''?>>Islam</option><option value="Kristen" <?=($siswa['agama']??'')=='Kristen'?'selected':''?>>Kristen</option></select></div>
                            </div>
                            <div class="row"><div class="col"><label>Asal Sekolah (SD/MI)</label><input type="text" name="asal_sekolah" class="form-control" value="<?=htmlspecialchars($siswa['asal_sekolah']??'')?>" required placeholder="Nama Sekolah Asal"></div></div>
                            
                            <div style="margin:20px 0; background:#f0f9ff; padding:15px; border-radius:12px; border:1px solid #bae6fd;">
                                <label style="margin:0; cursor:pointer; font-size:0.95rem; color:#0284c7;">
                                    <input type="checkbox" name="kip_status" id="kipCheck" <?=($siswa['kip_status']??'')=='Ya'?'checked':''?> onclick="toggleKIP()"> 
                                    <i class="fa-solid fa-id-card" style="margin-right:5px;"></i> Saya memiliki Kartu Indonesia Pintar (KIP)
                                </label>
                                <div id="kipForm" style="display:none; margin-top:15px; padding-top:15px; border-top:1px dashed #bae6fd;">
                                    <div class="row">
                                        <div class="col"><label>Nomor KIP</label><input type="text" name="no_kip" class="form-control" value="<?=htmlspecialchars($siswa['no_kip']??'')?>" placeholder="Masukkan No KIP"></div>
                                        <div class="col"><label>Foto Kartu KIP</label><input type="file" name="file_kip" class="form-control"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- BAGIAN B -->
                            <div class="form-section-title"><i class="fa-solid fa-users"></i> Data Orang Tua</div>
                            <div class="row">
                                <div class="col"><label>NIK Ayah</label><input type="text" name="nik_ayah" class="form-control" value="<?=htmlspecialchars($siswa['nik_ayah']??'')?>" required onkeypress="return onlyNumbers(event)" maxlength="16" placeholder="16 Digit Angka"></div>
                                <div class="col"><label>Nama Ayah Kandung</label><input type="text" name="nama_ayah" class="form-control" value="<?=htmlspecialchars($siswa['nama_ayah']??'')?>"></div>
                            </div>
                            <div class="row">
                                <div class="col"><label>Nomor HP/WA Ayah</label><input type="text" name="no_hp_ayah" class="form-control" value="<?=htmlspecialchars($siswa['no_hp_ayah']??'')?>" onkeypress="return onlyNumbers(event)"></div>
                                <div class="col"><label>Tempat Lahir Ayah</label><input type="text" name="tempat_lahir_ayah" class="form-control" value="<?=htmlspecialchars($siswa['tempat_lahir_ayah']??'')?>"></div>
                            </div>
                            <div class="row">
                                <div class="col"><label>Tanggal Lahir Ayah</label><input type="date" name="tanggal_lahir_ayah" class="form-control" value="<?=$siswa['tanggal_lahir_ayah']??''?>"></div>
                                <div class="col"><label>Pendidikan Ayah</label><select name="pendidikan_ayah" class="form-control"><option value="">-- Pilih --</option><?php foreach($list_pendidikan as $p) echo "<option value='$p' ".($siswa['pendidikan_ayah']==$p?'selected':'').">$p</option>"; ?></select></div>
                            </div>
                            <div class="row">
                                <div class="col"><label>Pekerjaan Ayah</label><select name="pekerjaan_ayah" class="form-control"><option value="">-- Pilih --</option><?php foreach($list_pekerjaan as $p) echo "<option value='$p' ".($siswa['pekerjaan_ayah']==$p?'selected':'').">$p</option>"; ?></select></div>
                            </div>
                            
                            <hr style="border:0; border-top:1px dashed #ced4da; margin:25px 0;">
                            
                            <div class="row">
                                <div class="col"><label>NIK Ibu</label><input type="text" name="nik_ibu" class="form-control" value="<?=htmlspecialchars($siswa['nik_ibu']??'')?>" required onkeypress="return onlyNumbers(event)" maxlength="16" placeholder="16 Digit Angka"></div>
                                <div class="col"><label>Nama Ibu Kandung</label><input type="text" name="nama_ibu" class="form-control" value="<?=htmlspecialchars($siswa['nama_ibu']??'')?>"></div>
                            </div>
                            <div class="row">
                                <div class="col"><label>Tempat Lahir Ibu</label><input type="text" name="tempat_lahir_ibu" class="form-control" value="<?=htmlspecialchars($siswa['tempat_lahir_ibu']??'')?>"></div>
                                <div class="col"><label>Tanggal Lahir Ibu</label><input type="date" name="tanggal_lahir_ibu" class="form-control" value="<?=$siswa['tanggal_lahir_ibu']??''?>"></div>
                            </div>
                            <div class="row">
                                <div class="col"><label>Pendidikan Ibu</label><select name="pendidikan_ibu" class="form-control"><option value="">-- Pilih --</option><?php foreach($list_pendidikan as $p) echo "<option value='$p' ".($siswa['pendidikan_ibu']==$p?'selected':'').">$p</option>"; ?></select></div>
                                <div class="col"><label>Pekerjaan Ibu</label><select name="pekerjaan_ibu" class="form-control"><option value="">-- Pilih --</option><?php foreach($list_pekerjaan as $p) echo "<option value='$p' ".($siswa['pekerjaan_ibu']==$p?'selected':'').">$p</option>"; ?></select></div>
                            </div>

                            <!-- BAGIAN C -->
                            <div class="form-section-title"><i class="fa-solid fa-map-location-dot"></i> Alamat Domisili</div>
                            <div class="form-group"><label>Alamat Lengkap (Jalan / Dusun)</label><textarea name="alamat" class="form-control" rows="2" placeholder="Contoh: Jl. Mawar No. 10, Dusun Krajan"><?=htmlspecialchars($siswa['alamat']??'')?></textarea></div>
                            
                            <!-- MODIFIKASI: Split RT/RW -->
                            <div class="row">
                                <div class="col" style="display:flex; gap:15px;">
                                    <div style="flex:1;"><label>RT</label><input type="text" name="rt" class="form-control" value="<?=htmlspecialchars($val_rt)?>" placeholder="001" onkeypress="return onlyNumbers(event)"></div>
                                    <div style="flex:1;"><label>RW</label><input type="text" name="rw" class="form-control" value="<?=htmlspecialchars($val_rw)?>" placeholder="005" onkeypress="return onlyNumbers(event)"></div>
                                </div>
                                <div class="col"><label>Desa / Kelurahan</label><input type="text" name="desa" class="form-control" value="<?=htmlspecialchars($siswa['desa']??'')?>"></div>
                            </div>
                            
                            <div class="row">
                                <div class="col"><label>Kecamatan</label><input type="text" name="kecamatan" class="form-control" value="<?=htmlspecialchars($siswa['kecamatan']??'')?>"></div>
                                <div class="col"><label>Kabupaten</label><input type="text" name="kabupaten" class="form-control" value="<?=htmlspecialchars($siswa['kabupaten']??'')?>"></div>
                                <div class="col"><label>Provinsi</label><input type="text" name="provinsi" class="form-control" value="<?=htmlspecialchars($siswa['provinsi']??'')?>"></div>
                            </div>

                            <button type="submit" name="simpan_biodata" class="btn-primary" style="margin-top:30px; width:100%; justify-content:center; padding:15px; font-size:1rem;"><i class="fa-solid fa-save"></i> SIMPAN PERUBAHAN</button>
                        </form>
                    </div>

                <!-- 3. UPLOAD BERKAS -->
                <?php elseif ($page == 'upload'): ?>
                    <div class="form-container">
                        <h4 style="margin-top:0; margin-bottom:25px; color:var(--primary);"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Berkas Persyaratan</h4>
                        <?php if(($siswa['status_pendaftaran']??'')=='Ditolak'): ?>
                            <div class="status-box status-rejected">Pendaftaran ditolak. Silakan perbaiki dan upload ulang berkas Anda.</div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <div class="upload-grid">
                                <!-- KK -->
                                <div class="upload-card <?= !empty($dokumen['scan_kk']) ? 'is-uploaded' : '' ?>">
                                    <div class="upload-icon-circle">
                                        <?php if(!empty($dokumen['scan_kk'])): ?>
                                            <i class="fa-solid fa-check"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-file-invoice"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="upload-title">Kartu Keluarga (KK)</div>
                                    <div class="upload-status"><?= !empty($dokumen['scan_kk']) ? 'Sudah Diupload' : 'Belum Ada' ?></div>
                                    <input type="file" name="scan_kk" class="custom-file-input">
                                    <?php if(!empty($dokumen['scan_kk'])): ?>
                                        <a href="../assets/uploads/<?=$dokumen['scan_kk']?>" target="_blank" class="btn-view-file">Lihat File</a>
                                    <?php endif; ?>
                                </div>

                                <!-- AKTA -->
                                <div class="upload-card <?= !empty($dokumen['scan_akta']) ? 'is-uploaded' : '' ?>">
                                    <div class="upload-icon-circle">
                                        <?php if(!empty($dokumen['scan_akta'])): ?>
                                            <i class="fa-solid fa-check"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-scroll"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="upload-title">Akta Kelahiran</div>
                                    <div class="upload-status"><?= !empty($dokumen['scan_akta']) ? 'Sudah Diupload' : 'Belum Ada' ?></div>
                                    <input type="file" name="scan_akta" class="custom-file-input">
                                    <?php if(!empty($dokumen['scan_akta'])): ?>
                                        <a href="../assets/uploads/<?=$dokumen['scan_akta']?>" target="_blank" class="btn-view-file">Lihat File</a>
                                    <?php endif; ?>
                                </div>

                                <!-- IJAZAH -->
                                <div class="upload-card <?= !empty($dokumen['scan_ijazah']) ? 'is-uploaded' : '' ?>">
                                    <div class="upload-icon-circle">
                                        <?php if(!empty($dokumen['scan_ijazah'])): ?>
                                            <i class="fa-solid fa-check"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-certificate"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="upload-title">Ijazah / SKL</div>
                                    <div class="upload-status"><?= !empty($dokumen['scan_ijazah']) ? 'Sudah Diupload' : 'Belum Ada' ?></div>
                                    <input type="file" name="scan_ijazah" class="custom-file-input">
                                    <?php if(!empty($dokumen['scan_ijazah'])): ?>
                                        <a href="../assets/uploads/<?=$dokumen['scan_ijazah']?>" target="_blank" class="btn-view-file">Lihat File</a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button type="submit" name="upload_berkas" class="btn-primary" style="margin-top:25px; width:100%; justify-content:center; padding:15px; font-size:1rem;">
                                <i class="fa-solid fa-cloud-arrow-up"></i> SIMPAN & UPLOAD SEMUA
                            </button>
                        </form>
                    </div>

                <!-- 4. PENGUMUMAN & CETAK FORMULIR -->
                <?php elseif ($page == 'pengumuman'): ?>
                    <div class="form-container">
                        <h4 style="margin-top:0; margin-bottom:25px; color:var(--primary);"><i class="fa-solid fa-bullhorn"></i> Pengumuman Hasil Seleksi</h4>
                        
                        <?php if(($siswa['status_pendaftaran']??'')=='Diterima'): ?>
                            <div class="announce-card" style="border-color:#bbf7d0;">
                                <div class="announce-icon"><i class="fa-solid fa-check"></i></div>
                                <h2 style="color:#15803d; margin-bottom:10px;">SELAMAT! ANDA DITERIMA</h2>
                                <p style="color:#64748b; font-size:1.1rem; margin-bottom:30px;">Anda telah dinyatakan lulus seleksi penerimaan siswa baru MTs Nurul Huda.</p>
                                
                                <div style="background:#f0fdf4; padding:20px; border-radius:15px; margin-bottom:30px; display:inline-block; text-align:left;">
                                    <strong>Langkah Selanjutnya:</strong>
                                    <ul style="margin:10px 0 0 20px; color:#334155;">
                                        <li>Cetak formulir pendaftaran melalui tombol di bawah.</li>
                                        <li>Persiapkan berkas fisik (KK, Akta, Ijazah) untuk dibawa.</li>
                                        <li>Lakukan daftar ulang ke sekolah pada jam kerja.</li>
                                    </ul>
                                </div><br>
                                
                                <a href="cetak_bukti.php" target="_blank" class="btn-primary" style="padding:15px 40px; font-size:1.1rem; background:#111827;">
                                    <i class="fa-solid fa-print"></i> CETAK BUKTI PENDAFTARAN
                                </a>
                            </div>
                        <?php elseif(($siswa['status_pendaftaran']??'')=='Ditolak'): ?>
                            <div class="announce-card" style="border-color:#fca5a5; background:#fef2f2;">
                                <div class="announce-icon" style="background:#fee2e2; color:#ef4444;"><i class="fa-solid fa-xmark"></i></div>
                                <h2 style="color:#b91c1c; margin-bottom:10px;">MOHON MAAF</h2>
                                <p style="color:#7f1d1d;">Pendaftaran Anda belum dapat kami terima saat ini.</p>
                                <div style="margin-top:20px; padding:15px; background:white; border-radius:10px; border:1px solid #fca5a5; display:inline-block;">
                                    <strong>Alasan:</strong> <?= htmlspecialchars($siswa['pesan_penolakan'] ?? 'Persyaratan tidak terpenuhi') ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="status-box status-waiting" style="padding:40px;">
                                <i class="fa-solid fa-hourglass-half" style="font-size:4rem; display:block; margin-bottom:20px; color:#d97706;"></i>
                                <h3 style="margin:0; color:#92400e;">MENUNGGU VERIFIKASI</h3>
                                <p style="font-weight:normal; margin-top:10px; font-size:1.1rem; color:#b45309;">
                                    Data Anda sedang dalam proses pemeriksaan oleh panitia.<br>
                                    Mohon cek halaman ini secara berkala.
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>

                <!-- 6. KONTAK -->
                <?php elseif ($page == 'contact'): ?>
                    <div class="form-container">
                        <h4 style="margin-top:0; margin-bottom:25px; color:var(--primary);"><i class="fa-solid fa-headset"></i> Hubungi Panitia</h4>
                        <div class="contact-grid">
                            <div class="contact-card">
                                <div class="contact-icon"><i class="fa-brands fa-whatsapp"></i></div>
                                <div>
                                    <h4 style="margin:0 0 5px; color:#334155;">Panitia SPMB (Ibu Atik)</h4>
                                    <p style="margin:0; color:#64748b; font-size:0.95rem;">0895-1887-9549</p>
                                    <a href="https://wa.me/6289518879549" target="_blank" class="btn-wa">Chat WhatsApp</a>
                                </div>
                            </div>
                            <div class="contact-card">
                                <div class="contact-icon"><i class="fa-brands fa-whatsapp"></i></div>
                                <div>
                                    <h4 style="margin:0 0 5px; color:#334155;">Panitia SPMB (Bpk Rian)</h4>
                                    <p style="margin:0; color:#64748b; font-size:0.95rem;">0896-3560-0979</p>
                                    <a href="https://wa.me/6289518879549" target="_blank" class="btn-wa">Chat WhatsApp</a>
                                </div>
                            </div>
                            <div class="contact-card">
                               <div class="contact-icon"><i class="fa-brands fa-whatsapp"></i></div>
                                <div>
                                    <h4 style="margin:0 0 5px; color:#334155;">Operator SPMB (Pak Lukman)</h4>
                                    <p style="margin:0; color:#64748b; font-size:0.95rem;">0822-7816-8486</p>
                                    <a href="https://wa.me/6282278168486" target="_blank" class="btn-wa">Chat WhatsApp</a>
                                </div>
                            </div>
                            <div class="contact-card">
                                <div class="contact-icon" style="background:#fef3c7; color:#d97706;"><i class="fa-solid fa-map-location-dot"></i></div>
                                <div>
                                    <h4 style="margin:0 0 5px; color:#334155;">Lokasi Sekolah</h4>
                                    <p style="margin:0; color:#64748b; font-size:0.95rem;">Jl. Raya Sukaraja No. 123</p>
                                    <a href="#" class="btn-wa" style="background:#f59e0b;">Lihat Maps</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</body>
</html>