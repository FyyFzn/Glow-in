<?php
session_start();
require_once '../../config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Glow-in | Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/CSS/base.css?v=101">
    <link rel="stylesheet" href="../../assets/CSS/home.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: #fff; border-radius: 16px; padding: 24px; }
        .stat-card h3 { margin: 0 0 8px 0; color: #6b7280; font-size: 14px; font-weight: 500; }
        .stat-card .value { font-size: 32px; font-weight: 700; color: #111; }
        .quick-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
        .action-card { background: #fff; border-radius: 16px; padding: 24px; text-align: center; cursor: pointer; transition: transform 0.2s, box-shadow 0.2s; text-decoration: none; color: inherit; display: block; }
        .action-card:hover { transform: translateY(-2px); box-shadow: 0 8px 16px rgba(0,0,0,0.1); }
        .action-card i { font-size: 32px; margin-bottom: 12px; color: #6366f1; }
        .action-card h4 { margin: 0 0 4px 0; }
        .action-card p { margin: 0; color: #6b7280; font-size: 14px; }
    </style>
</head>
<body>
    <input type="checkbox" id="menu-toggle" class="hidden-checkbox">
    <div class="layout">
        <?php require_once '../../includes/sidebar-admin.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <label for="menu-toggle" class="menu-toggle-btn"><i class="fa-solid fa-bars"></i></label>
                <div class="main-nav-tabs">
                    <a href="#" class="tab active">Dashboard</a>
                </div>
            </header>

            <div class="container">
                <h2>Admin Dashboard</h2>
                
                <div class="dashboard-grid">
                    <div class="stat-card">
                        <h3>Total Users</h3>
                        <div class="value" id="user-count">-</div>
                    </div>
                    <div class="stat-card">
                        <h3>Pending Reports</h3>
                        <div class="value" id="pending-reports">-</div>
                    </div>
                    <div class="stat-card">
                        <h3>Total Specialists</h3>
                        <div class="value" id="spesialis-count">-</div>
                    </div>
                </div>

                <h3>Quick Actions</h3>
                <div class="quick-actions">
                    <a href="reports.php" class="action-card">
                        <i class="fa-solid fa-flag"></i>
                        <h4>Manage Reports</h4>
                        <p>View and process user reports</p>
                    </a>
                    <a href="users.php" class="action-card">
                        <i class="fa-solid fa-users"></i>
                        <h4>Manage Users</h4>
                        <p>View and manage user accounts</p>
                    </a>
                </div>
            </div>
        </main>

        <?php require_once '../../includes/rightbar.php'; ?>
    </div>

<script>
    const apiKey = "<?= $_SESSION['api_key'] ?? '' ?>";

    async function loadStats() {
        try {
            const [usersRes, reportsRes] = await Promise.all([
                fetch('../../controllers/userController.php', { headers: { 'Authorization': 'Bearer ' + apiKey } }),
                fetch('../../controllers/reportController.php', { headers: { 'Authorization': 'Bearer ' + apiKey } })
            ]);

            const users = await usersRes.json();
            const reports = await reportsRes.json();

            const spesialis = users.filter(u => u.role === 'spesialis');
            const pendingReports = reports.filter(r => r.status === 'pending');

            document.getElementById('user-count').textContent = users.length;
            document.getElementById('pending-reports').textContent = pendingReports.length;
            document.getElementById('spesialis-count').textContent = spesialis.length;
        } catch (error) {
            console.error(error);
        }
    }

    loadStats();
</script>
</body>
</html>