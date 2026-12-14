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
    <link rel="stylesheet" href="../../assets/CSS/admin-reports.css?v=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght400;500;600;700&display=swap" rel="stylesheet">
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
    const reportStatuses = ['menunggu', 'diproses', 'selesai'];
    const statusLabels = { menunggu: 'Pending', diproses: 'Processing', selesai: 'Resolved' };
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));

    // Update active tab
    document.querySelectorAll('.filter-tabs .tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.status === currentStatus);
    });

    async function loadReports() {
        const container = document.getElementById('reports-container');
        
        try {
            const res = await fetch('../../controllers/reportController.php', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const reports = await res.json();
            if (!res.ok || !Array.isArray(reports)) throw new Error('Failed to load reports.');
            const visibleReports = currentStatus === 'all'
                ? reports
                : reports.filter(report => report.status === currentStatus);
            
            container.innerHTML = '';
            
            if (!visibleReports.length) {
                container.innerHTML = '<p class="empty-state">No reports found.</p>';
                return;
            }
            
            for (const report of visibleReports) {
                const typeClass = ['user', 'post', 'comment'].includes(report.reported_type) ? report.reported_type : 'post';
                const statusClass = reportStatuses.includes(report.status) ? report.status : 'menunggu';
                const statusLabel = statusLabels[statusClass];
                const reportId = Number(report.id);
                const reportedId = Number(report.reported_id);
                const reporterName = escapeHtml(report.reporter_username || 'Unknown user');
                const createdAt = new Date(report.created_at);
                const createdLabel = Number.isNaN(createdAt.getTime()) ? '-' : createdAt.toLocaleDateString('id-ID', {
                    day: 'numeric', month: 'short', year: 'numeric'
                });
                const contentPreview = report.reported_content 
                    ? `<div class="report-content-preview"><strong>Reported Content</strong><p>${escapeHtml(report.reported_content)}</p></div>`
                    : '';
                
                container.innerHTML += `
                <div class="report-card">
                    <div class="report-header">
                        <div class="report-badges">
                            <span class="report-type ${typeClass}">${typeClass.toUpperCase()} #${reportedId}</span>
                            <span class="report-status ${statusClass}">${statusLabel}</span>
                        </div>
                        <div class="report-meta">
                            Reported by <strong>${reporterName}</strong><span>${createdLabel}</span>
                        </div>
                    </div>
                    <div class="report-reason">
                        <strong>Reason</strong><p>${escapeHtml(report.reason)}</p>
                    </div>
                    ${contentPreview}
                    <div class="report-actions">
                        ${statusClass === 'menunggu' ? `
                        <button class="btn btn-primary" onclick="updateStatus(${reportId}, 'diproses')">Process</button>
                        ` : ''}
                        ${statusClass === 'diproses' ? `
                        <button class="btn btn-success" onclick="updateStatus(${reportId}, 'selesai')">Resolve</button>
                        ` : ''}
                        <button class="btn btn-danger" onclick="deleteReport(${reportId})">Delete Report</button>
                        ${typeClass === 'user' ? `
                        <button class="btn btn-secondary" onclick="banUser(${reportedId})">Ban User</button>
                        ` : ''}
                        ${typeClass === 'post' ? `
                        <button class="btn btn-secondary" onclick="deleteContent('post', ${reportedId})">Delete Post</button>
                        ` : ''}
                        ${typeClass === 'comment' ? `
                        <button class="btn btn-secondary" onclick="deleteContent('comment', ${reportedId})">Delete Comment</button>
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