<?php
session_start();
require_once '../config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$post_id = $_GET['post_id'] ?? null;
$comment_id = $_GET['comment_id'] ?? null;
$user_id = $_SESSION['user_id'];

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = $_POST['reason'] ?? '';
    
    if (!$reason) {
        $error = 'Alasan laporan wajib diisi';
    } elseif ($post_id) {
        $stmt = $pdo->prepare("INSERT INTO reports (reporter_id, reported_type, reported_id, reason, status) VALUES (?, 'post', ?, ?, 'pending')");
        $stmt->execute([$user_id, $post_id, $reason]);
        $success = true;
    } elseif ($comment_id) {
        $stmt = $pdo->prepare("INSERT INTO reports (reporter_id, reported_type, reported_id, reason, status) VALUES (?, 'comment', ?, ?, 'pending')");
        $stmt->execute([$user_id, $comment_id, $reason]);
        $success = true;
    }
    
    if ($success) {
        header('Location: home.php?report=success');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor Konten - Glow-in</title>
    <link rel="stylesheet" href="../assets/CSS/base.css">
    <link rel="stylesheet" href="../assets/CSS/report.css">
</head>
<body>
    <div class="layout">
        <?php require_once '../includes/sidebar.php'; ?>
        <main class="main-content">
            <div class="detail-container">
                <div class="detail-grid">
                    <article class="detail-post-card" style="max-width: 600px; margin: 0 auto;">
                        <h2><i class="fa-solid fa-flag"></i> Lapor Konten</h2>
                        
                        <?php if ($error): ?>
                            <p style="color: red;"><?= htmlspecialchars($error) ?></p>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="post_id" value="<?= htmlspecialchars($post_id ?? '') ?>">
                            <input type="hidden" name="comment_id" value="<?= htmlspecialchars($comment_id ?? '') ?>">
                            
                            <div class="form-group">
                                <label>Alasan Laporan</label>
                                <select name="reason" required>
                                    <option value="">-- Pilih Alasan --</option>
                                    <option value="Konten tidak pantas">Konten tidak pantas</option>
                                    <option value="Spam">Spam</option>
                                    <option value="Pencurian konten">Pencurian konten</option>
                                    <option value="Pelanggaran privasi">Pelanggaran privasi</option>
                                    <option value=" lainnya">Lainnya</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Detail (opsional)</label>
                                <textarea name="detail" rows="4" placeholder="Jelaskan detail laporan..."></textarea>
                            </div>
                            
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" class="btn-primary">Kirim Laporan</button>
                                <a href="javascript:history.back()" class="btn-secondary">Batal</a>
                            </div>
                        </form>
                    </article>
                </div>
            </div>
        </main>
    </div>
</body>
</html>