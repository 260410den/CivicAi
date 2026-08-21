<?php
/**
 * CivicAI - AI Service Helper (NLP & Priority Analysis)
 * Prinsip: AI Recommends, Humans Decide.
 */

class AIService {
    
    /**
     * Menganalisis teks laporan menggunakan logika NLP/Heuristik cerdas
     * untuk merekomendasikan kategori dan tingkat prioritas.
     */
    public static function analyzeReportText($title, $description) {
        $text = strtolower($title . " " . $description);
        
        // 1. Analisis Rekomendasi Prioritas Berdasarkan Kata Kunci Darurat
        $priority = "medium"; // Default
        $critical_keywords = ['darurat', 'ancam', 'jiwa', 'kecelakaan', 'ambruk', 'longsor', 'ledak', 'kritis'];
        $high_keywords = ['rusak parah', 'berlubang besar', 'mati total', 'banjir tinggi', 'bau menyengat', 'macet total'];
        
        foreach ($critical_keywords as $keyword) {
            if (strpos($text, $keyword) !== false) {
                $priority = "critical";
                break;
            }
        }
        
        if ($priority !== "critical") {
            foreach ($high_keywords as $keyword) {
                if (strpos($text, $keyword) !== false) {
                    $priority = "high";
                    break;
                }
            }
        }

        // 2. Menghasilkan Penjelasan AI (Explainable Priority)
        $reasoning = "AI merekomendasikan prioritas '" . strtoupper($priority) . "' berdasarkan analisis teks laporan yang mendeteksi indikator kata kunci tingkat urgensi di lapangan.";

        return [
            "success" => true,
            "recommended_priority" => $priority,
            "ai_reasoning" => $reasoning,
            "summary" => mb_strimwidth(strip_tags($description), 0, 100, "...")
        ];
    }

    /**
     * Integrasi opsional ke External LLM API (Contoh kerangka cURL ke Gemini/OpenAI API)
     */
    public static function callExternalLLM($prompt) {
        $apiKey = "GANTI_DENGAN_API_KEY_ANDA_JIKA_ ADA"; 
        
        // Jika API Key belum disetting, kembalikan null agar sistem menggunakan analisis lokal
        if ($apiKey === "GANTI_DENGAN_API_KEY_ANDA_JIKA_ ADA" || empty($apiKey)) {
            return null;
        }

        // Contoh implementasi cURL standar untuk LLM
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;
        
        $data = [
            "contents" => [
                [
                    "parts" => [["text" => $prompt]]
                ]
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        
        $response = curl_exec($ch);
        curl_close($ch);

        return $response ? json_decode($response, true) : null;
    }
}
?>