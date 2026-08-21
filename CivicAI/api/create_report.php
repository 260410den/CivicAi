<?php

header("Content-Type: json");

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/ai_service.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Method harus POST"
    ]);
    exit;
}

$user_id = $_POST["user_id"] ?? null;
$title = $_POST["title"] ?? null;
$description = $_POST["description"] ?? null;
$category = $_POST["category"] ?? null;
$location = $_POST["location"] ?? null;

if (!$user_id || !$title || !$description || !$category || !$location) {
    echo json_encode([
        "success" => false,
        "message" => "Data wajib belum lengkap"
    ]);
    exit;
}

// 1. Tangani Upload File Gambar (Opsional/Jika ada)
$photo_filename = null;
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['photo']['tmp_name'];
    $fileName = $_FILES['photo']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    // Ekstensi yang diizinkan
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    
    if (in_array($fileExtension, $allowedExtensions)) {
        // Buat nama file unik untuk mencegah bentrok
        $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
        $uploadFileDir = __DIR__ . '/../uploads/';
        
        // Buat folder uploads jika belum ada
        if (!is_dir($uploadFileDir)) {
            mkdir($uploadFileDir, 0755, true);
        }
        
        $dest_path = $uploadFileDir . $newFileName;
        
        if (move_uploaded_file($fileTmpPath, $dest_path)) {
            $photo_filename = $newFileName;
        }
    }
}

// 2. Jalankan Analisis AI untuk merekomendasikan prioritas laporan
$aiAnalysis = AIService::analyzeReportText($title, $description);
$priority = $aiAnalysis["recommended_priority"];
$status = "pending";

// 3. Simpan data laporan ke database (termasuk nama file foto jika ada)
$sql = "INSERT INTO reports 
        (user_id, title, description, category, location, priority, status, photo)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyiapkan statement database",
        "error" => $conn->error
    ]);
    exit;
}

$stmt->bind_param(
    "isssssss",
    $user_id,
    $title,
    $description,
    $category,
    $location,
    $priority,
    $status,
    $photo_filename
);

if ($stmt->execute()) {
    $report_id = $stmt->insert_id;
    echo json_encode([
        "success" => true,
        "message" => "Laporan berhasil dibuat dan dianalisis oleh AI",
        "report_id" => $report_id,
        "photo_uploaded" => $photo_filename ? true : false,
        "ai_recommendation" => [
            "priority" => $priority,
            "reasoning" => $aiAnalysis["ai_reasoning"]
        ]
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyimpan laporan ke database",
        "error" => $stmt->error
    ]);
}

$stmt->close();
$conn->close();

?>