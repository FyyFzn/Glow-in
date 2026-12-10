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
    <title>Glow-in | Manage Reports</title>
    <link rel="stylesheet" href="../../assets/CSS/base.css?v=101">
    <link rel="stylesheet" href="../../assets/CSS/home.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .report-card { background: #fff; border-radius: 16px; padding: 20px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .report-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .report-type { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .report-type.user { background: #e0e7ff; color: #4338ca; }
        .report-type.post { background: #dcfce7; color: #16a34a; }
        .report-type.comment { background: #fef3c7; color: #d97706; }
        .report-status { padding: 4px 10px; border-radius: 4px; font-size: 12px; }
        .report-status.menunggu { background: #f3f4f6; color: #6b7280; }
        .report-status.diproses { background: #dbeafe; color: #2563eb; }
        .report-status.selesai { background: #d1fae5; color: #059669; }
        .report-reason { color: #374151; margin: 8px 0; }
        .report-content-preview { background: #f9fafb; padding: 12px; border-radius: 8px; margin: 8px 0; font-size: 13px; color: #374151; }
        .report-meta { font-size: 13px; color: #9ca3af; }
        .report-actions { display: flex; gap: 8px; margin-top: 12px; flex-wrap: wrap; }
        .btn { padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; font-weight: 500; font-size: 13px; }
        .btn-primary { background: #6366f1; color: white; }
        .btn-success { background: #10b981; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-secondary { background: #6b7280; color: white; }
        .filter-tabs { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-tabs .tab { padding: 8px 16px; border-radius: 8px; background: #f3f4f6; color: #6b7280; text-decoration: none; font-size: 14px; }
        .filter-tabs .tab.active { background: #6366f1; color: white; }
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
                    <a href="#" class="tab active">Reports</a>
                </div>
            </header>

            <div class="container">
                <div class="filter-tabs">
                    <a href="?status=all" class="tab active" data-status="all">All</a>
                    <a href="?status=menunggu" class="tab" data-status="menunggu">Pending</a>
                    <a href="?status=diproses" class="tab" data-status="diproses">Processing</a>
                    <a href="?status=selesai" class="tab" data-status="selesai">Resolved</a>
                </div>

                <div id="reports-container">
                    <p class="loading-state">Loading...</p>
                </div>
            </div>
        </main>

        <?php require_once '../../includes/rightbar.php'; ?>
    </div>

<script>
    const apiKey = "<?php echo $_SESSION['api_key'] ?? ''; ?>";
    const currentStatus = new URLSearchParams(window.location.search).get('status') || 'all';

    // Update active tab
    document.querySelectorAll('.filter-tabs .tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.status === currentStatus);
    });

    async function loadReports() {
        const container = document.getElementById('reports-container');
        
        try {
            let url = '../../controllers/reportController.php';
            if (currentStatus !== 'all') {
                url += '?status=' + currentStatus;
            }
            
            const res = await fetch(url, {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const reports = await res.json();
            
            container.innerHTML = '';
            
            if (!reports.length) {
                container.innerHTML = '<p class="empty-state">No reports found.</p>';
                return;
            }
            
            for (const report of reports) {
                const typeClass = report.reported_type;
                const statusClass = report.status;
                const contentPreview = report.reported_content 
                    ? `<div class="report-content-preview"><strong>Reported Content:</strong><br>${report.reported_content}</div>` 
                    : '';
                
                container.innerHTML += `
                <div class="report-card">
                    <div class="report-header">
                        <div>
                            <span class="report-type ${typeClass}">${report.reported_type.toUpperCase()} #${report.reported_id}</span>
                            <span class="report-status ${statusClass}">${report.status}</span>
                        </div>
                        <div class="report-meta">
                            Reported by User #${report.reporter_id} &bull; ${new Date(report.created_at).toLocaleDateString()}
                        </div>
                    </div>
                    <div class="report-reason">
                        <strong>Reason:</strong> ${report.reason}
                    </div>
                    ${contentPreview}
                    <div class="report-actions">
                        ${report.status === 'menunggu' ? `
                        <button class="btn btn-primary" onclick="updateStatus(${report.id}, 'diproses')">Process</button>
                        ` : ''}
                        ${report.status === 'diproses' ? `
                        <button class="btn btn-success" onclick="updateStatus(${report.id}, 'selesai')">Resolve</button>
                        ` : ''}
                        <button class="btn btn-danger" onclick="deleteReport(${report.id})">Delete Report</button>
                        ${report.reported_type === 'user' ? `
                        <button class="btn btn-secondary" onclick="banUser(${report.reported_id})">Ban User</button>
                        ` : ''}
                        ${report.reported_type === 'post' ? `
                        <button class="btn btn-secondary" onclick="deleteContent('post', ${report.reported_id})">Delete Post</button>
                        ` : ''}
                        ${report.reported_type === 'comment' ? `
                        <button class="btn btn-secondary" onclick="deleteContent('comment', ${report.reported_id})">Delete Comment</button>
                        ` : ''}
                    </div>
                </div>`;
            }
        } catch (error) {
            console.error(error);
            container.innerHTML = '<p class="error-state">Failed to load reports.</p>';
        }
    }

    async function updateStatus(id, status) {
        if (!confirm(`Mark as ${status}?`)) return;
        
        const res = await fetch('../../controllers/reportController.php?id=' + id, {
            method: 'PUT',
            headers: { 
                'Authorization': 'Bearer ' + apiKey,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ status })
        });
        
        const data = await res.json();
        if (data.success) {
            loadReports();
        } else {
            alert(data.error || 'Failed to update status.');
        }
    }

    async function deleteReport(id) {
        if (!confirm('Delete this report?')) return;
        
        const res = await fetch('../../controllers/reportController.php?id=' + id, {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + apiKey }
        });
        
        const data = await res.json();
        if (data.success) {
            loadReports();
        } else {
            alert(data.error || 'Failed to delete report.');
        }
    }

    async function banUser(userId) {
        if (!confirm(`Ban user #${userId}?`)) return;
        
        const res = await fetch('../../controllers/userController.php?id=' + userId, {
            method: 'PUT',
            headers: { 
                'Authorization': 'Bearer ' + apiKey,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ status: 'banned' })
        });
        
        const data = await res.json();
        if (data.success) {
            alert('User banned.');
            loadReports();
        } else {
            alert(data.error || 'Failed to ban user.');
        }
    }

    async function deleteContent(type, id) {
        if (!confirm(`Delete this ${type}?`)) return;
        
        const controller = type === 'post' ? 'postController.php' : 'commentController.php';
        
        const res = await fetch('../../controllers/' + controller + '?id=' + id, {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + apiKey }
        });
        
        const data = await res.json();
        if (data.success) {
            alert(`${type} deleted.`);
            loadReports();
        } else {
            alert(data.error || 'Failed to delete.');
        }
    }

    loadReports();
</script>
</body>
</html>