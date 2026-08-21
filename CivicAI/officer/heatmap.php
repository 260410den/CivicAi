<?php
require_once __DIR__ . "/../config/database.php";

// Mengambil data sebaran case berdasarkan lokasi dan kategori untuk visualisasi peta/analitik
$sql = "
    SELECT 
        location,
        category,
        COUNT(*) AS total_cases,
        SUM(CASE WHEN priority = 'critical' OR priority = 'high' THEN 1 ELSE 0 END) AS urgent_cases
    FROM cases
    GROUP BY location, category
    ORDER BY total_cases DESC
";

$result = $conn->query($sql);
$locations = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $locations[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Heatmap & Sebaran Wilayah - CivicAI Officer</title>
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
        .header { margin-bottom: 25px; }
        .header h1 { font-size: 24px; color: #1e293b; margin-bottom: 5px; }
        .header p { color: #64748b; font-size: 14px; }
        
        .card { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 25px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px; }
        
        /* Simulasi Peta Heatmap UI */
        .map-placeholder { background: #e2e8f0; height: 300px; border-radius: 8px; display: flex; flex-direction: column; justify-content: center; align-items: center; color: #475569; font-weight: bold; margin-bottom: 15px; border: 2px dashed #cbd5e1; position: relative; overflow: hidden; }
        .hotspot-dot { position: absolute; width: 40px; height: 40px; background: rgba(239, 68, 68, 0.4); border-radius: 50%; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { transform: scale(0.95); opacity: 0.8; } 70% { transform: scale(1.6); opacity: 0; } 100% { transform: scale(0.95); opacity: 0; } }

        /* Tabel Sebaran */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        th { background: #f8fafc; color: #334155; font-weight: bold; }
        tr:hover { background: #f8fafc; }
        .badge-danger { background: #fecaca; color: #991b1b; padding: 4px 8px; border-radius: 10px; font-weight: bold; font-size: 12px; }
    </style>
</head>
<body>

    <!-- Navbar Horizontal di Atas -->
    <div class="navbar">
        <div class="nav-left">
            <h2>CivicAI Officer</h2>
            <div class="nav-links">
                <a href="index.php">Priority Queue</a>
                <a href="heatmap.php" class="active">Heatmap & Sebaran</a>
                <a href="../community/index.php">← Ke Web Warga</a>
            </div>
        </div>
        <div>
            <a href="../auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Heatmap & Analisis Sebaran Wilayah</h1>
            <p>Modul Pemetaan Konsentrasi Masalah Publik</p>
        </div>

        <div class="card">
            <h3 style="margin-bottom: 15px; font-size: 18px; color: #1e293b;">🗺️ Peta Hotspot Masalah (Visualisasi Interaktif)</h3>
            <div class="map-placeholder">
                <div class="hotspot-dot" style="top: 40%; left: 35%;"></div>
                <div class="hotspot-dot" style="top: 60%; left: 65%;"></div>
                <span style="z-index: 2; background: rgba(255,255,255,0.9); padding: 8px 15px; border-radius: 6px; font-size: 13px;">[ Integrasi Peta GIS / Mapbox / Leaflet Berbasis Titik Koordinat Kasus ]</span>
            </div>
            <p style="font-size: 13px; color: #64748b;">Wilayah dengan lingkaran merah menunjukkan konsentrasi laporan warga berstatus tinggi/kritis yang memerlukan pengerahan tim lapangan segera.</p>
        </div>

        <div class="card">
            <h3 style="margin-bottom: 15px; font-size: 18px; color: #1e293b;">📊 Statistik Kepadatan Kasus per Lokasi</h3>
            <table>
                <thead>
                    <tr>
                        <th>Lokasi / Wilayah</th>
                        <th>Kategori Dominan</th>
                        <th>Total Case Terdaftar</th>
                        <th>Kasus Urgensi Tinggi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($locations) > 0): ?>
                        <?php foreach ($locations as $loc): ?>
                            <tr>
                                <td><strong>📍 <?= htmlspecialchars($loc["location"]) ?></strong></td>
                                <td><?= htmlspecialchars($loc["category"]) ?></td>
                                <td><?= htmlspecialchars($loc["total_cases"]) ?> Kasus</td>
                                <td>
                                    <?php if ($loc["urgent_cases"] > 0): ?>
                                        <span class="badge-danger"><?= htmlspecialchars($loc["urgent_cases"]) ?> Urgen</span>
                                    <?php else: ?>
                                        <span style="color: #64748b;">Aman</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #777; padding: 20px;">Belum ada data wilayah untuk dianalisis.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>