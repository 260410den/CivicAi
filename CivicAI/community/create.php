<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . "/../config/database.php";

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $category = trim($_POST["category"] ?? "");
    
    $provinsi = trim($_POST["provinsi"] ?? "");
    $kota = trim($_POST["kota"] ?? "");
    $patokan = trim($_POST["patokan"] ?? "");
    
    $location = "$patokan, Kota/Kab. $kota, Prov. $provinsi";
    
    $description = trim($_POST["description"] ?? "");
    $priority = trim($_POST["priority"] ?? "medium");
    $user_id = 1; // Nilai default user_id sementara untuk publik
    
    // Handle Upload Foto
    $photo_name = "";
    if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES["photo"]["tmp_name"];
        $file_ext = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_ext, $allowed_ext)) {
            $photo_name = uniqid("report_") . "." . $file_ext;
            $upload_dir = __DIR__ . "/../uploads/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            move_uploaded_file($file_tmp, $upload_dir . $photo_name);
        }
    }

    if (!empty($title) && !empty($provinsi) && !empty($description)) {
        // Menyertakan user_id ke dalam query insert
        $stmt = $conn->prepare("INSERT INTO reports (user_id, title, category, location, description, priority, photo, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        if ($stmt) {
            $stmt->bind_param("issssss", $user_id, $title, $category, $location, $description, $priority, $photo_name);
            
            if ($stmt->execute()) {
                $message = "Laporan berhasil dikirim!";
            } else {
                $error = "Gagal eksekusi database: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Gagal prepare statement: " . $conn->error;
        }
    } else {
        $error = "Mohon lengkapi judul, wilayah provinsi, dan deskripsi laporan.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Laporan Warga - CivicAI</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f8fafc; color: #334155; line-height: 1.5; }
        
        header { background: white; border-bottom: 1px solid #e2e8f0; padding: 16px 8%; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .logo { font-size: 22px; font-weight: bold; color: #0f172a; }
        .logo span { color: #2563eb; }
        header nav a { text-decoration: none; color: #64748b; margin-left: 20px; font-weight: 600; font-size: 14px; transition: color 0.2s; }
        header nav a:hover { color: #2563eb; }
        
        .container { max-width: 680px; margin: 40px auto; background: white; padding: 35px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); border: 1px solid #e2e8f0; }
        
        .back-link { display: inline-flex; align-items: center; margin-bottom: 20px; color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }

        h1 { font-size: 24px; margin-bottom: 25px; color: #0f172a; font-weight: 700; letter-spacing: -0.5px; }
        
        .form-group { margin-bottom: 22px; }
        label { display: block; font-weight: 600; margin-bottom: 8px; font-size: 13px; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; }
        
        input[type="text"], select, textarea { 
            width: 100%; 
            padding: 12px 14px; 
            border: 1.5px solid #cbd5e1; 
            border-radius: 8px; 
            font-size: 14px; 
            color: #1e293b; 
            background: #fff;
            transition: all 0.2s ease;
        }
        
        input[type="text"]:focus, select:focus, textarea:focus { 
            outline: none; 
            border-color: #2563eb; 
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1); 
        }

        textarea { resize: vertical; height: 110px; }
        
        .row-grid { display: flex; gap: 14px; }
        .row-grid .flex-1 { flex: 1; }

        .file-input-wrapper {
            border: 1.5px dashed #cbd5e1;
            padding: 16px;
            border-radius: 8px;
            background: #f8fafc;
            text-align: center;
        }
        input[type="file"] { font-size: 13px; color: #64748b; }

        .btn-submit { 
            background: #2563eb; 
            color: white; 
            border: none; 
            padding: 14px; 
            font-size: 15px; 
            font-weight: 600; 
            border-radius: 8px; 
            cursor: pointer; 
            width: 100%; 
            transition: background 0.2s ease, transform 0.1s ease;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
            margin-top: 10px;
        }
        .btn-submit:hover { background: #1d4ed8; }
        .btn-submit:active { transform: scale(0.99); }
        
        .alert { padding: 14px; border-radius: 8px; margin-bottom: 25px; font-weight: 600; font-size: 14px; }
        .success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
        .error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>
<body>

    <header>
        <div class="logo">Civic<span>AI</span></div>
        <nav>
            <a href="index.php">Daftar Laporan</a>
            <a href="../officer/index.php">Portal Petugas</a>
        </nav>
    </header>

    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Feed Laporan</a>
        <h1>Formulir Pengaduan Warga</h1>

        <?php if (!empty($message)): ?>
            <div class="alert success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            
            <div class="form-group">
                <label for="title">Judul Laporan</label>
                <input type="text" id="title" name="title" placeholder="Contoh: Lampu PJU Mati di Perempatan" required>
            </div>

            <div class="form-group">
                <label for="category">Kategori Kerusakan</label>
                <select id="category" name="category" required>
                    <option value="Infrastruktur">Infrastruktur (Jalan / Jembatan)</option>
                    <option value="Kebersihan">Kebersihan & Sampah</option>
                    <option value="Fasilitas Umum">Fasilitas Umum (Lampu Jalan, dll)</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>

            <!-- WILAYAH LOKASI -->
            <div class="form-group">
                <label>Wilayah Lokasi</label>
                <div class="row-grid">
                    <div class="flex-1">
                        <select name="provinsi" required>
                            <option value="">Pilih Provinsi</option>
                            <option value="DKI Jakarta">DKI Jakarta</option>
                            <option value="Jawa Barat">Jawa Barat</option>
                            <option value="Jawa Tengah">Jawa Tengah</option>
                            <option value="Jawa Timur">Jawa Timur</option>
                            <option value="DI Yogyakarta">DI Yogyakarta</option>
                            <option value="Banten">Banten</option>
                            <option value="Bali">Bali</option>
                        </select>
                    </div>
                    <div class="flex-1">
                        <input type="text" name="kota" placeholder="Kota / Kabupaten" required>
                    </div>
                </div>
            </div>

            <!-- DETAIL JALAN / PATOKAN -->
            <div class="form-group">
                <label>Detail Jalan / Patokan Tempat</label>
                <input type="text" name="patokan" placeholder="Contoh: Jl. Sudirman No. 45 (Depan Toko Berkah)" required>
            </div>

            <div class="form-group">
                <label for="priority">Tingkat Urgensi / Prioritas</label>
                <select id="priority" name="priority">
                    <option value="low">Low (Rendah)</option>
                    <option value="medium" selected>Medium (Sedang)</option>
                    <option value="high">High (Tinggi)</option>
                    <option value="critical">Critical (Darurat / Berbahaya)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="description">Deskripsi Lengkap Kondisi</label>
                <textarea id="description" name="description" placeholder="Jelaskan kondisi kerusakan secara rinci..." required></textarea>
            </div>

            <div class="form-group">
                <label for="photo">Bukti Foto Kerusakan</label>
                <div class="file-input-wrapper">
                    <input type="file" id="photo" name="photo" accept="image/*">
                </div>
            </div>

            <button type="submit" class="btn-submit">Kirim Laporan Warga</button>
        </form>
    </div>

</body>
</html>