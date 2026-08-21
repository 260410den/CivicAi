<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . "/../config/database.php";

// SECURITY GUARD: Cek apakah user sudah login (baik warga maupun petugas)
if (!isset($_SESSION['user_name']) && !isset($_SESSION['username']) && (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'petugas')) {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil semua laporan beserta hit jumlah komentarnya
$query = "
    SELECT r.*, COUNT(c.id) as total_discussions 
    FROM reports r 
    LEFT JOIN report_comments c ON r.id = c.report_id 
    GROUP BY r.id 
    ORDER BY r.created_at DESC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feed Laporan Warga - CivicAI</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f8fafc; color: #334155; line-height: 1.5; }
        
        header { background: white; border-bottom: 1px solid #e2e8f0; padding: 16px 8%; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .logo { font-size: 22px; font-weight: bold; color: #0f172a; }
        .logo span { color: #2563eb; }
        header nav a { text-decoration: none; color: #64748b; margin-left: 20px; font-weight: 600; font-size: 14px; }
        header nav a:hover { color: #2563eb; }
        
        .container { max-width: 800px; margin: 40px auto; padding: 0 20px; }
        .page-title { font-size: 24px; font-weight: bold; color: #0f172a; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .btn-create { background: #2563eb; color: white; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; transition: 0.2s; }
        .btn-create:hover { background: #1d4ed8; }

        /* Card Laporan */
        .card { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 22px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        
        .badge { display: inline-block; padding: 4px 10px; font-size: 11px; font-weight: bold; border-radius: 4px; text-transform: uppercase; margin-bottom: 8px; margin-right: 5px; }
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-high { background: #ffedd5; color: #9a3412; }
        .badge-medium { background: #fef9c3; color: #854d0e; }
        .badge-low { background: #f1f5f9; color: #475569; }
        .badge-category { background: #e0f2fe; color: #0369a1; }
        .badge-success { background: #dcfce7; color: #166534; }

        .title { font-size: 20px; font-weight: bold; color: #0f172a; margin-bottom: 8px; }
        .desc { font-size: 14.5px; color: #475569; margin-bottom: 12px; }
        
        .img-preview { width: 100%; max-height: 250px; object-fit: cover; border-radius: 8px; margin-bottom: 12px; background: #e2e8f0; }
        
        .officer-box { background: #f0fdf4; border-left: 4px solid #22c55e; padding: 10px 14px; border-radius: 6px; margin-bottom: 12px; font-size: 13.5px; color: #166534; }

        /* Footer Card */
        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 15px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
        }

        .card-meta-info {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            font-size: 13px;
            color: #64748b;
        }

        .btn-detail {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f1f5f9;
            color: #2563eb;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: 0.2s;
            white-space: nowrap;
        }
        .btn-detail:hover {
            background: #dbeafe;
        }

        .empty-state { text-align: center; padding: 40px; color: #94a3b8; font-size: 15px; }
    </style>
</head>
<body>

    <header>
        <div class="logo">Civic<span>AI</span></div>
        <nav>
            <a href="index.php" style="color: #2563eb;">Daftar Laporan</a>
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'petugas'): ?>
                <a href="../officer/index.php">Dashboard Petugas</a>
            <?php endif; ?>
            <a href="../auth/logout.php" style="color: #dc2626;">Logout</a>
        </nav>
    </header>

    <div class="container">
        <div class="page-title">
            <span>Feed Laporan Warga</span>
            <a href="create.php" class="btn-create">+ Buat Laporan</a>
        </div>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="card">
                    <?php 
                        // Badge Prioritas
                        $p = strtolower($row['priority'] ?? 'medium');
                        $badgeClass = 'badge-medium';
                        if ($p === 'critical') $badgeClass = 'badge-critical';
                        elseif ($p === 'high') $badgeClass = 'badge-high';
                        elseif ($p === 'low') $badgeClass = 'badge-low';

                        // Badge Status
                        $st = strtolower($row['status'] ?? 'pending');
                        $statusClass = 'badge-medium';
                        $statusText = 'Pending';
                        
                        if ($st === 'proses' || $st === 'in_progress') {
                            $statusClass = 'badge-high';
                            $statusText = 'Diproses';
                        } elseif ($st === 'selesai' || $st === 'resolved') {
                            $statusClass = 'badge-success';
                            $statusText = 'Selesai';
                        } elseif ($st === 'ditolak' || $st === 'rejected') {
                            $statusClass = 'badge-critical';
                            $statusText = 'Ditolak';
                        }
                    ?>
                    <div>
                        <span class="badge <?= $badgeClass ?>">Prioritas: <?= strtoupper($row['priority']) ?></span>
                        <span class="badge badge-category"><?= htmlspecialchars($row['category']) ?></span>
                        <span class="badge <?= $statusClass ?>">Status: <?= $statusText ?></span>
                    </div>

                    <div class="title"><?= htmlspecialchars($row['title']) ?></div>
                    <div class="desc"><?= htmlspecialchars($row['description']) ?></div>

                    <?php if (!empty($row['photo']) && file_exists(__DIR__ . '/../uploads/' . $row['photo'])): ?>
                        <img src="../uploads/<?= htmlspecialchars($row['photo']) ?>" alt="Bukti Laporan" class="img-preview">
                    <?php endif; ?>

                    <?php if (!empty($row['officer_notes'])): ?>
                        <div class="officer-box">
                            <strong>Respon Petugas:</strong> <?= htmlspecialchars($row['officer_notes']) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Footer Card -->
                    <div class="card-footer">
                        <div class="card-meta-info">
                            <span>📍 <?= htmlspecialchars($row['location']) ?></span>
                            <span>👍 <?= intval($row['likes']) ?> Dukungan</span>
                            <span>💬 <?= intval($row['total_discussions']) ?> Diskusi</span>
                        </div>
                        <a href="detail.php?id=<?= $row['id'] ?>" class="btn-detail">
                            Lihat Detail & Diskusi →
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card empty-state">
                Belum ada laporan yang dikirimkan. Jadilah yang pertama membuat laporan!
            </div>
        <?php endif; ?>
    </div>

</body>
</html>