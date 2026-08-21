<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . "/../config/database.php";

// Cek apakah user sudah login dan memiliki role petugas
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'petugas') {
    // Jika bukan petugas, alihkan atau tampilkan pesan
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2>Akses Ditolak</h2><p>Halaman ini hanya dapat diakses oleh Petugas.</p><a href='../auth/login.php'>Login Petugas</a></div>");
}

$report_id = intval($_GET['id'] ?? 0);

if ($report_id <= 0) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2>ID Laporan tidak valid.</h2><a href='index.php'>Kembali ke Dashboard</a></div>");
}

// Handle Form Submission (Update Status & Catatan Petugas)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_action'])) {
    $status = trim($_POST['status'] ?? '');
    $officer_notes = trim($_POST['officer_notes'] ?? '');

    if (!empty($status)) {
        $update_stmt = $conn->prepare("UPDATE reports SET status = ?, officer_notes = ? WHERE id = ?");
        if ($update_stmt) {
            $update_stmt->bind_param("ssi", $status, $officer_notes, $report_id);
            if ($update_stmt->execute()) {
                $update_stmt->close();
                header("Location: case_action.php?id=" . $report_id . "&success=1");
                exit;
            } else {
                $error_msg = "Gagal memperbarui data: " . $update_stmt->error;
            }
        } else {
            $error_msg = "Gagal mempersiapkan query: " . $conn->error;
        }
    } else {
        $error_msg = "Status laporan tidak boleh kosong.";
    }
}

// Ambil data laporan berdasarkan ID
$stmt = $conn->prepare("SELECT * FROM reports WHERE id = ?");
if (!$stmt) {
    die("Query error: " . $conn->error);
}
$stmt->bind_param("i", $report_id);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$report) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2>Laporan tidak ditemukan.</h2><a href='index.php'>Kembali ke Dashboard</a></div>");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tindak Lanjut Kasus #<?= $report['id'] ?> - CivicAI Officer</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f8fafc; color: #334155; line-height: 1.5; }

        header { background: #0f172a; color: white; padding: 16px 8%; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 20px; font-weight: bold; }
        .logo span { color: #38bdf8; }
        header nav a { color: #94a3b8; text-decoration: none; margin-left: 20px; font-size: 14px; font-weight: 600; }
        header nav a:hover { color: white; }

        .container { max-width: 800px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-flex; align-items: center; margin-bottom: 20px; color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; }

        .card { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 25px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .card h2 { font-size: 20px; color: #0f172a; margin-bottom: 15px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; }

        .badge { display: inline-block; padding: 4px 10px; font-size: 11px; font-weight: bold; border-radius: 4px; text-transform: uppercase; margin-bottom: 10px; }
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-high { background: #ffedd5; color: #9a3412; }
        .badge-medium { background: #fef9c3; color: #854d0e; }
        .badge-low { background: #f1f5f9; color: #475569; }

        .report-title { font-size: 20px; font-weight: bold; color: #0f172a; margin-bottom: 8px; }
        .report-desc { font-size: 15px; color: #475569; margin-bottom: 15px; background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0; }

        .img-preview { width: 100%; max-height: 300px; object-fit: cover; border-radius: 8px; margin-bottom: 15px; }

        .alert-success { background: #dcfce7; color: #166534; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border: 1px solid #fecaca; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #1e293b; }
        .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; }
        .form-group select:focus, .form-group textarea:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        .form-group textarea { height: 100px; resize: vertical; }

        .btn-submit { background: #2563eb; color: white; border: none; padding: 10px 20px; font-weight: bold; border-radius: 6px; cursor: pointer; font-size: 14px; transition: 0.2s; }
        .btn-submit:hover { background: #1d4ed8; }
    </style>
</head>
<body>

    <header>
        <div class="logo">Civic<span>AI</span> Panel Petugas</div>
        <nav>
            <a href="index.php">Dashboard</a>
            <a href="../auth/logout.php" style="color: #ef4444;">Logout</a>
        </nav>
    </header>

    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Dashboard Petugas</a>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">
                ✅ Perubahan status dan catatan berhasil disimpan!
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="alert-danger">
                ⚠️ <?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>

        <!-- Informasi Laporan -->
        <div class="card">
            <h2>Detail Laporan Warga #<?= $report['id'] ?></h2>

            <?php 
                $p = strtolower($report['priority'] ?? 'medium');
                $badgeClass = 'badge-medium';
                if ($p === 'critical') $badgeClass = 'badge-critical';
                elseif ($p === 'high') $badgeClass = 'badge-high';
                elseif ($p === 'low') $badgeClass = 'badge-low';
            ?>
            <span class="badge <?= $badgeClass ?>">Prioritas: <?= strtoupper($report['priority']) ?></span>
            <span class="badge" style="background: #e0f2fe; color: #0369a1;"><?= htmlspecialchars($report['category']) ?></span>

            <div class="report-title"><?= htmlspecialchars($report['title']) ?></div>
            <div class="report-desc"><?= htmlspecialchars($report['description']) ?></div>

            <?php if (!empty($report['photo']) && file_exists(__DIR__ . '/../uploads/' . $report['photo'])): ?>
                <img src="../uploads/<?= htmlspecialchars($report['photo']) ?>" alt="Bukti Laporan" class="img-preview">
            <?php endif; ?>

            <p style="font-size: 13px; color: #64748b;">📍 <strong>Lokasi:</strong> <?= htmlspecialchars($report['location']) ?></p>
            <p style="font-size: 13px; color: #64748b; margin-top: 4px;">🕒 <strong>Waktu Lapor:</strong> <?= htmlspecialchars($report['created_at']) ?></p>
        </div>

        <!-- Form Tindak Lanjut Petugas -->
        <div class="card">
            <h2>Tindak Lanjut & Respon Petugas</h2>
            <form action="" method="POST">
                <div class="form-group">
                    <label for="status">Status Laporan</label>
                    <select name="status" id="status" required>
                        <option value="pending" <?= ($report['status'] === 'pending') ? 'selected' : '' ?>>Pending (Menunggu)</option>
                        <option value="proses" <?= ($report['status'] === 'proses' || $report['status'] === 'in_progress') ? 'selected' : '' ?>>Diproses</option>
                        <option value="selesai" <?= ($report['status'] === 'selesai' || $report['status'] === 'resolved') ? 'selected' : '' ?>>Selesai</option>
                        <option value="ditolak" <?= ($report['status'] === 'ditolak' || $report['status'] === 'rejected') ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="officer_notes">Catatan / Respon Petugas</label>
                    <textarea name="officer_notes" id="officer_notes" placeholder="Tuliskan respon resmi atau tindakan yang telah diambil..." required><?= htmlspecialchars($report['officer_notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" name="update_action" class="btn-submit">Simpan Pembaruan</button>
            </form>
        </div>
    </div>

</body>
</html>