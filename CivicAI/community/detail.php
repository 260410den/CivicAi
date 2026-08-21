<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . "/../config/database.php";

$report_id = intval($_GET["id"] ?? 0);
$ip_address = $_SERVER['REMOTE_ADDR'];

// Handle Like / Dislike
if (isset($_GET["action"])) {
    $action = $_GET["action"];
    
    $check_vote = $conn->prepare("SELECT id, vote_type FROM report_votes WHERE report_id = ? AND ip_address = ?");
    $check_vote->bind_param("is", $report_id, $ip_address);
    $check_vote->execute();
    $vote_result = $check_vote->get_result();

    if ($vote_result->num_rows > 0) {
        $existing = $vote_result->fetch_assoc();
        if ($existing['vote_type'] !== $action) {
            $conn->query("UPDATE report_votes SET vote_type = '$action' WHERE id = " . $existing['id']);
            if ($action === 'like') {
                $conn->query("UPDATE reports SET likes = likes + 1, dislikes = dislikes - 1 WHERE id = $report_id");
            } else {
                $conn->query("UPDATE reports SET likes = likes - 1, dislikes = dislikes + 1 WHERE id = $report_id");
            }
        }
    } else {
        $insert_vote = $conn->prepare("INSERT INTO report_votes (report_id, ip_address, vote_type) VALUES (?, ?, ?)");
        $insert_vote->bind_param("iss", $report_id, $ip_address, $action);
        $insert_vote->execute();
        $insert_vote->close();

        if ($action === 'like') {
            $conn->query("UPDATE reports SET likes = likes + 1 WHERE id = $report_id");
        } else {
            $conn->query("UPDATE reports SET dislikes = dislikes + 1 WHERE id = $report_id");
        }
    }
    $check_vote->close();
    header("Location: detail.php?id=" . $report_id);
    exit;
}

// Handle Kirim Komentar / Balasan
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_comment"])) {
    $commenter_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? "Warga";
    $comment = trim($_POST["comment"] ?? "");
    $parent_id = !empty($_POST["parent_id"]) ? intval($_POST["parent_id"]) : NULL;

    if (!empty($comment)) {
        $stmt = $conn->prepare("INSERT INTO report_comments (report_id, commenter_name, comment, parent_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $report_id, $commenter_name, $comment, $parent_id);
        $stmt->execute();
        $stmt->close();
        header("Location: detail.php?id=" . $report_id);
        exit;
    }
}

// Ambil Data Laporan
$stmt = $conn->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->bind_param("i", $report_id);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$report) {
    die("<div style='text-align:center; margin-top:50px; font-family:Arial;'><h2>Laporan tidak ditemukan.</h2><a href='index.php'>Kembali ke Feed</a></div>");
}

// Fungsi rekursif untuk merender komentar bertingkat (nested replies) beserta tombol hide/show ala Instagram
function renderComments($conn, $report_id, $parent_id = null) {
    if ($parent_id === null) {
        $sql = "SELECT c.*, u.role as user_role 
                FROM report_comments c 
                LEFT JOIN users u ON c.commenter_name = u.name 
                WHERE c.report_id = $report_id AND (c.parent_id IS NULL OR c.parent_id = 0) 
                ORDER BY c.created_at ASC";
    } else {
        $sql = "SELECT c.*, u.role as user_role 
                FROM report_comments c 
                LEFT JOIN users u ON c.commenter_name = u.name 
                WHERE c.report_id = $report_id AND c.parent_id = $parent_id 
                ORDER BY c.created_at ASC";
    }

    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        echo ($parent_id === null) ? '<div class="comment-list">' : '<div class="reply-list" id="reply-list-' . $parent_id . '">';
        
        while ($comm = $result->fetch_assoc()) {
            $is_official = ($comm['user_role'] === 'petugas' || stripos($comm['commenter_name'], 'petugas') !== false);
            $comment_id = $comm['id'];

            // Cek apakah komentar ini punya sub-balasan
            $check_sub = $conn->query("SELECT COUNT(*) as total FROM report_comments WHERE parent_id = $comment_id");
            $sub_count = $check_sub ? $check_sub->fetch_assoc()['total'] : 0;
            ?>
            <div class="comment-item <?= $is_official ? 'is-official' : '' ?>">
                <div class="comment-author">
                    <?= htmlspecialchars($comm['commenter_name']) ?>
                    <?php if ($is_official): ?>
                        <span class="badge-official">PETUGAS RESMI</span>
                    <?php endif; ?>
                </div>
                <div class="comment-text"><?= htmlspecialchars($comm['comment']) ?></div>
                <div class="comment-date"><?= $comm['created_at'] ?></div>
                
                <!-- Tombol Balas & Toggle Form -->
                <button type="button" class="btn-reply-toggle" onclick="toggleReplyForm(<?= $comment_id ?>)">Balas</button>

                <!-- Form Balasan Tersembunyi -->
                <div id="reply-form-<?= $comment_id ?>" class="reply-form">
                    <form action="" method="POST">
                        <input type="hidden" name="parent_id" value="<?= $comment_id ?>">
                        <textarea name="comment" placeholder="Tulis balasan..." required></textarea>
                        <button type="submit" name="submit_comment" class="btn-comment">Kirim Balasan</button>
                    </form>
                </div>

                <!-- Tombol Lihat/Sembunyikan Balasan jika ada sub-balasan -->
                <?php if ($sub_count > 0): ?>
                    <button type="button" class="btn-toggle-replies" id="btn-toggle-<?= $comment_id ?>" onclick="toggleReplies(<?= $comment_id ?>)" data-count="<?= $sub_count ?>">
                        ▼ Lihat balasan (<?= $sub_count ?>)
                    </button>
                <?php endif; ?>

                <!-- Panggil rekursif untuk sub-balasan di dalamnya -->
                <?php renderComments($conn, $report_id, $comment_id); ?>
            </div>
            <?php
        }
        echo '</div>';
    }
}

// Cek status vote user saat ini
$my_vote_query = $conn->prepare("SELECT vote_type FROM report_votes WHERE report_id = ? AND ip_address = ?");
$my_vote_query->bind_param("is", $report_id, $ip_address);
$my_vote_query->execute();
$my_vote_res = $my_vote_query->get_result()->fetch_assoc();
$user_voted = $my_vote_res['vote_type'] ?? '';
$my_vote_query->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail & Diskusi Laporan - CivicAI</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f8fafc; color: #334155; line-height: 1.5; }
        
        header { background: white; border-bottom: 1px solid #e2e8f0; padding: 16px 8%; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .logo { font-size: 22px; font-weight: bold; color: #0f172a; }
        .logo span { color: #2563eb; }
        header nav a { text-decoration: none; color: #64748b; margin-left: 20px; font-weight: 600; font-size: 14px; }
        header nav a:hover { color: #2563eb; }
        
        .container { max-width: 750px; margin: 40px auto; padding: 0 20px; }
        .back-link { display: inline-flex; align-items: center; margin-bottom: 20px; color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; }
        
        /* Kartu Utama & Diskusi Dipisah Jaraknya (margin-bottom lebih luas) */
        .card { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 25px; margin-bottom: 35px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        
        .badge { display: inline-block; padding: 4px 10px; font-size: 11px; font-weight: bold; border-radius: 4px; text-transform: uppercase; margin-bottom: 10px; }
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-high { background: #ffedd5; color: #9a3412; }
        .badge-medium { background: #fef9c3; color: #854d0e; }
        .badge-low { background: #f1f5f9; color: #475569; }
        
        .badge-official { background: #dbeafe; color: #1e40af; font-size: 10px; padding: 2px 6px; border-radius: 4px; margin-left: 6px; font-weight: bold; }
        
        .title { font-size: 22px; font-weight: bold; color: #0f172a; margin-bottom: 10px; }
        .desc { font-size: 15px; color: #475569; margin-bottom: 15px; }
        .img-preview { width: 100%; max-height: 350px; object-fit: cover; border-radius: 8px; margin-bottom: 15px; background: #e2e8f0; }
        
        .officer-box { background: #f0fdf4; border-left: 4px solid #22c55e; padding: 12px 15px; border-radius: 6px; margin-bottom: 15px; font-size: 14px; color: #166534; }
        .meta-info { font-size: 13px; color: #64748b; display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; }

        /* Vote Buttons */
        .vote-section { display: flex; gap: 10px; align-items: center; }
        .btn-vote { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13px; border: 1px solid #cbd5e1; background: #fff; color: #334155; transition: 0.2s; }
        .btn-vote:hover { background: #f1f5f9; }
        .btn-vote.active-like { background: #f0fdf4; border-color: #22c55e; color: #166534; }
        .btn-vote.active-dislike { background: #fef2f2; border-color: #ef4444; color: #991b1b; }

        /* Comments & Reply Design */
        h3 { font-size: 18px; margin-bottom: 15px; color: #0f172a; }
        .comment-form textarea { width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; margin-bottom: 10px; height: 80px; resize: vertical; outline: none; }
        .comment-form textarea:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        .user-tag { background: #f1f5f9; padding: 10px 12px; border-radius: 8px; font-size: 13px; font-weight: bold; color: #475569; margin-bottom: 10px; display: block; border: 1px solid #e2e8f0; }
        .btn-comment { background: #2563eb; color: white; border: none; padding: 8px 14px; font-weight: bold; border-radius: 6px; cursor: pointer; font-size: 12px; transition: 0.2s; }
        .btn-comment:hover { background: #1d4ed8; }

        .comment-list { margin-top: 20px; }
        .comment-item { background: #ffffff; border: 1px solid #e2e8f0; padding: 16px; border-radius: 12px; margin-bottom: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.01); }
        .comment-item.is-official { background: #f8fafc; border-left: 4px solid #2563eb; }
        .comment-author { font-weight: 700; font-size: 14px; color: #1e293b; margin-bottom: 6px; display: flex; align-items: center; }
        .comment-text { font-size: 14.5px; color: #475569; margin-bottom: 10px; }
        .comment-date { font-size: 11px; color: #94a3b8; margin-top: 4px; text-align: right; }
        
        .btn-reply-toggle { background: #f1f5f9; border: none; padding: 4px 10px; border-radius: 20px; color: #475569; font-size: 11px; font-weight: 600; cursor: pointer; transition: 0.2s; display: inline-block; margin-top: 4px; }
        .btn-reply-toggle:hover { background: #e2e8f0; color: #1e293b; }
        
        /* Instagram-like Nested Replies Section */
        .reply-list { display: none; margin-top: 12px; padding-left: 20px; border-left: 2px solid #e2e8f0; }
        
        .btn-toggle-replies { background: none; border: none; color: #2563eb; font-size: 12px; font-weight: 600; cursor: pointer; margin-top: 8px; display: block; padding: 0; }
        .btn-toggle-replies:hover { text-decoration: underline; }

        .reply-form { margin-top: 10px; display: none; }
        .reply-form textarea { width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; height: 60px; resize: vertical; outline: none; }
    </style>
    <script>
        function toggleReplyForm(commentId) {
            var form = document.getElementById('reply-form-' + commentId);
            form.style.display = (form.style.display === 'none' || form.style.display === '') ? 'block' : 'none';
        }

        function toggleReplies(commentId) {
            var list = document.getElementById('reply-list-' + commentId);
            var btn = document.getElementById('btn-toggle-' + commentId);
            var count = btn.getAttribute('data-count');
            if (list.style.display === 'none' || list.style.display === '') {
                list.style.display = 'block';
                btn.innerText = '▲ Sembunyikan balasan';
            } else {
                list.style.display = 'none';
                btn.innerText = '▼ Lihat balasan (' + count + ')';
            }
        }
    </script>
</head>
<body>

    <header>
        <div class="logo">Civic<span>AI</span></div>
        <nav>
            <a href="index.php">Daftar Laporan</a>
            <a href="../auth/logout.php" style="color: #dc2626;">Logout</a>
        </nav>
    </header>

    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Feed Laporan</a>

        <div class="card">
            <?php 
                $p = strtolower($report['priority'] ?? 'medium');
                $badgeClass = 'badge-medium';
                if ($p === 'critical') $badgeClass = 'badge-critical';
                elseif ($p === 'high') $badgeClass = 'badge-high';
                elseif ($p === 'low') $badgeClass = 'badge-low';
            ?>
            <span class="badge <?= $badgeClass ?>">Prioritas: <?= strtoupper($report['priority']) ?></span>
            <span class="badge" style="background: #e0f2fe; color: #0369a1;"><?= htmlspecialchars($report['category']) ?></span>

            <div class="title"><?= htmlspecialchars($report['title']) ?></div>
            <div class="desc"><?= htmlspecialchars($report['description']) ?></div>

            <?php if (!empty($report['photo']) && file_exists(__DIR__ . '/../uploads/' . $report['photo'])): ?>
                <img src="../uploads/<?= htmlspecialchars($report['photo']) ?>" alt="Bukti" class="img-preview">
            <?php endif; ?>

            <?php if (!empty($report['officer_notes'])): ?>
                <div class="officer-box">
                    <strong>Respon Petugas:</strong> <?= htmlspecialchars($report['officer_notes']) ?>
                </div>
            <?php endif; ?>

            <div class="meta-info">
                <span>📍 <?= htmlspecialchars($report['location']) ?></span>
                <span>🕒 <?= htmlspecialchars($report['created_at']) ?></span>
                <span>Status: <strong style="text-transform:uppercase; color:#2563eb;"><?= htmlspecialchars($report['status']) ?></strong></span>
            </div>

            <!-- Tombol Vote -->
            <div class="vote-section">
                <a href="detail.php?id=<?= $report['id'] ?>&action=like" class="btn-vote <?= ($user_voted === 'like') ? 'active-like' : '' ?>">
                    👍 Setuju / Dukung (<?= $report['likes'] ?? 0 ?>)
                </a>
                <a href="detail.php?id=<?= $report['id'] ?>&action=dislike" class="btn-vote <?= ($user_voted === 'dislike') ? 'active-dislike' : '' ?>">
                    👎 Kurang Relevan (<?= $report['dislikes'] ?? 0 ?>)
                </a>
            </div>
        </div>

        <!-- Bagian Diskusi & Komentar (Diberi Jarak & Pemisah yang Jelas) -->
        <div class="card">
            <h3>Diskusi & Tanggapan Publik</h3>
            
            <!-- Form Komentar Utama -->
            <form action="" method="POST" class="comment-form">
                <?php $logged_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Warga'; ?>
                <span class="user-tag">💬 Berkomentar sebagai: <strong><?= htmlspecialchars($logged_name) ?></strong> 
                <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'petugas'): ?>
                    <span class="badge-official">PETUGAS RESMI</span>
                <?php endif; ?></span>

                <textarea name="comment" placeholder="Tulis tanggapan atau informasi tambahan..." required></textarea>
                <button type="submit" name="submit_comment" class="btn-comment">Kirim Komentar</button>
            </form>

            <!-- Render Komentar & Nested Replies Menggunakan Rekursif -->
            <?php renderComments($conn, $report_id); ?>
        </div>
    </div>

</body>
</html>