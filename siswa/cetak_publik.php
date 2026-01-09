<?php
// Filename: siswa/cetak_publik.php
require '../config/koneksi.php';

$id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : 0;
$token = isset($_GET['token']) ? $_GET['token'] : '';

// Token validasi: md5(id + salt)
$validToken = md5($id . 'ppdb123'); 

if ($token !== $validToken) {
    die('<div style="text-align:center; padding:50px; font-family:sans-serif;"><h2 style="color:red;">Akses Ditolak!</h2><p>Link tidak valid atau sudah kadaluarsa.</p></div>');
}

try {
    $stmt = $pdo->prepare("SELECT s.*, g.nama_gelombang FROM students s LEFT JOIN gelombang g ON s.gelombang_id = g.id WHERE s.id = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    
    if (!$data) { 
        die("Data siswa tidak ditemukan."); 
    }
} catch (PDOException $e) { 
    die("Error: " . $e->getMessage()); 
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pendaftaran - <?= htmlspecialchars($data['nama_lengkap']) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Times New Roman', Times, serif; background: #eee; padding: 20px; margin: 0; }
        
        .page {
            /* F4 Size: 215mm x 330mm */
            width: 215mm; 
            min-height: 330mm; 
            padding: 20mm; 
            margin: 0 auto;
            background: white; 
            box-shadow: 0 0 10px rgba(0,0,0,0.1); 
            position: relative;
        }
        
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; position: relative; }
        .header img { width: 80px; position: absolute; left: 0; top: 0; }
        .header h2 { font-size: 18pt; margin: 0; text-transform: uppercase; }
        .header h3 { font-size: 14pt; margin: 5px 0; font-weight: normal; }
        .header p { font-size: 10pt; margin: 0; font-style: italic; }
        
        .judul { text-align: center; margin-bottom: 20px; }
        .judul h3 { text-decoration: underline; margin: 0; }
        
        table { width: 100%; border-collapse: collapse; font-size: 12pt; }
        td { padding: 5px; vertical-align: top; }
        .label { width: 180px; font-weight: bold; }
        .sep { width: 10px; }
        
        .footer { margin-top: 40px; display: flex; justify-content: space-between; }
        .box-foto { width: 3cm; height: 4cm; border: 1px solid #000; display: flex; align-items: center; justify-content: center; background: #f0f0f0; }
        .ttd { text-align: center; width: 250px; }
        
        .no-print { position: fixed; bottom: 20px; right: 20px; z-index: 999; }
        .btn { background: #198754; color: white; padding: 12px 25px; border-radius: 50px; text-decoration: none; font-family: sans-serif; font-weight: bold; box-shadow: 0 4px 10px rgba(0,0,0,0.2); border: none; cursor: pointer; }
        .btn:hover { background: #157347; transform: translateY(-2px); }

        @media print {
            body { background: white; padding: 0; }
            .page { width: 100%; border: none; box-shadow: none; margin: 0; }
            .no-print { display: none; }
            /* Force F4 size for printer */
            @page { size: 215mm 330mm; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn">
            <span style="font-size:1.2em;">🖨️</span> Simpan PDF / Cetak (F4)
        </button>
    </div>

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

        <div class="judul">
            <h3>FORMULIR PENDAFTARAN SISWA BARU</h3>
            <p>Jalur: <?= htmlspecialchars($data['nama_gelombang'] ?? 'Reguler') ?></p>
        </div>

        <table>
            <tr><td colspan="3"><strong>A. DATA PRIBADI</strong></td></tr>
            <tr><td class="label">NISN</td><td class="sep">:</td><td><?= htmlspecialchars($data['nisn']) ?></td></tr>
            <tr><td class="label">NIK Siswa</td><td class="sep">:</td><td><?= htmlspecialchars($data['nik_siswa'] ?? '-') ?></td></tr>
            <tr><td class="label">Nama Lengkap</td><td class="sep">:</td><td><strong><?= strtoupper(htmlspecialchars($data['nama_lengkap'])) ?></strong></td></tr>
            <tr><td class="label">TTL</td><td class="sep">:</td><td><?= htmlspecialchars($data['tempat_lahir']) ?>, <?= date('d-m-Y', strtotime($data['tanggal_lahir'])) ?></td></tr>
            <tr><td class="label">Jenis Kelamin</td><td class="sep">:</td><td><?= htmlspecialchars($data['jenis_kelamin']) ?></td></tr>
            <tr><td class="label">Asal Sekolah</td><td class="sep">:</td><td><?= htmlspecialchars($data['asal_sekolah']) ?></td></tr>
            
            <tr><td colspan="3" style="padding-top:10px;"><strong>B. DATA ORANG TUA</strong></td></tr>
            <tr><td class="label">Nama Ayah</td><td class="sep">:</td><td><?= htmlspecialchars($data['nama_ayah']) ?></td></tr>
            <tr><td class="label">NIK Ayah</td><td class="sep">:</td><td><?= htmlspecialchars($data['nik_ayah'] ?? '-') ?></td></tr>
            <tr><td class="label">Nama Ibu</td><td class="sep">:</td><td><?= htmlspecialchars($data['nama_ibu']) ?></td></tr>
            <tr><td class="label">NIK Ibu</td><td class="sep">:</td><td><?= htmlspecialchars($data['nik_ibu'] ?? '-') ?></td></tr>
            <tr><td class="label">No. HP</td><td class="sep">:</td><td><?= htmlspecialchars($data['no_hp_ayah']) ?></td></tr>
        </table>

        <div class="footer">
            <div class="box-foto">FOTO<br>3 x 4</div>
            <div class="ttd">
                <p>Sukaraja, <?= date('d F Y') ?></p>
                <p>Panitia PPDB,</p>
                <br><br><br>
                <p style="border-bottom:1px solid #000;">( .................................... )</p>
            </div>
        </div>
        
         <div style="margin-top: 50px; border: 2px dashed #333; padding: 10px; font-size: 10pt; background: #fafafa;">
            <strong>Catatan Penting:</strong> Tunjukkan berkas ini pada saat melakukan daftar ulang di sekolah.
        </div>
    </div>

</body>
</html>