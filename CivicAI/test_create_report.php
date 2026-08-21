<?php

$url = "http://localhost/CivicAI/api/create_report.php";

// Simulasi data laporan warga dengan kata kunci darurat untuk menguji AI Priority
$data = [
    "user_id" => 1,
    "title" => "Jalan Ambrûk di Perempatan",
    "description" => "Terdapat jalan ambruk dan longsor yang sangat membahayakan jiwa pengendara di lokasi ini! Darurat mohon segera ditangani.",
    "category" => "Infrastruktur",
    "location" => "Jl. Raya Utama Jakarta"
];

$ch = curl_init($url);

curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data)); // Menggunakan form-urlencoded sesuai $_POST
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

echo "<pre>";
print_r(json_decode($response, true));
echo "</pre>";

?>