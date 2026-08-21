<?php
session_start();

// Cek apakah user sudah login dan benar-benar petugas
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'petugas') {
    header("Location: ../auth/login.php?error=Unauthorized");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Query mengurutkan laporan berdasarkan tingkat urgensi AI secara otomatis
$query = "SELECT * FROM reports ORDER BY 
    CASE 
        WHEN priority = 'critical' THEN 1 
        WHEN priority = 'high' THEN 2 
        WHEN priority = 'medium' THEN 3 
        ELSE 4 
    END ASC, created_at DESC";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Priority Queue Petugas - CivicAI Officer</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background: #f0f2f5; color: #222; }
        
        /* Navbar Atas Horizontal */
        .navbar { background: #1e293b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .navbar .nav-left { display: flex; align-items: center; gap: 30px; }
        .navbar h2 { font-size: 20px; color: #38bdf8; }
        .navbar .nav-links { display: flex; gap: 15px; }
        .navbar .nav-links a { color: #cbd5e1; text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 14px; transition: 0.2s; }
        .navbar .nav-links a:hover, .navbar .nav-links a.active { background: #334155; color: white; }
        
        .btn-logout { background: #fee2e2; color: #991b1b; padding: 6px 14px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; transition: 0.2s; }
        .btn-logout:hover { background: #fecaca; }

        /* Main Content */
        .main-content { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .card { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 25px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        h1 { font-size: 22px; margin-bottom: 8px; color: #1e293b; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        th { background: #f8fafc; color: #475569; font-weight: bold; }
        
        .badge { display: inline-block; padding: 4px 8px; font-size: 11px; font-weight: bold; border-radius: 4px; text-transform: uppercase; }
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-high { background: #ffedd5; color: #9a3412; }
        .badge-medium { background: #fef9c3; color: #854d0e; }
        .badge-low { background: #f1f5f9; color: #475569; }
        
        .btn-action { background: #2563eb; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; }
        .btn-action:hover { background: #1d4ed8; }
    </style>
</head>
<body>

    <!-- Navbar Horizontal di Atas -->
    <div class="navbar">
        <div class="nav-left">
            <h2>CivicAI Officer</h2>
            <div class="nav-links">
                <a href="index.php" class="active">Priority Queue</a>
                <a href="heatmap.php">Heatmap & Sebaran</a>
                <a href="../community/index.php">← Ke Web Warga</a>
            </div>
        </div>
        <div>
            <a href="../auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="card">
            <h1>Daftar Antrean Prioritas Penanganan (AI Priority Queue)</h1>
            <p style="color: #64748b; font-size: 14px; margin-bottom: 20px;">Laporan di bawah ini diurutkan otomatis berdasarkan tingkat darurat yang dianalisis oleh AI.</p>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Prioritas AI</th>
                        <th>Judul & Kategori</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= $row['id'] ?></td>
                                <td>
                                    <?php 
                                        $pClass = 'badge-low';
                                        $p = strtolower($row['priority'] ?? 'medium');
                                        if ($p === 'critical') $pClass = 'badge-critical';
                                        elseif ($p === 'high') $pClass = 'badge-high';
                                        elseif ($p === 'medium') $pClass = 'badge-medium';
                                    ?>
                                    <span class="badge <?= $pClass ?>"><?= strtoupper($row['priority']) ?></span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($row['title']) ?></strong><br>
                                    <span style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($row['category']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($row['location']) ?></td>
                                <td><strong style="text-transform: uppercase; font-size: 12px; color: #2563eb;"><?= htmlspecialchars($row['status'] ?? 'pending') ?></strong></td>
                                <td>
                                    <a href="case_action.php?id=<?= $row['id'] ?>" class="btn-action">Proses / Aksi</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #64748b; padding: 20px;">Belum ada antrean laporan penanganan. (Data telah dikosongkan)</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>