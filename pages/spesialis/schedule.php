<?php
session_start();
require_once '../../config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'spesialis') {
    header('Location: ../login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Glow-in | Manage Schedule</title>
    <link rel="stylesheet" href="../../assets/CSS/base.css?v=101">
    <link rel="stylesheet" href="../../assets/CSS/home.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .form-card { background: #fff; border-radius: 16px; padding: 24px; margin-bottom: 16px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 10px 14px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 14px;
        }
        .btn { padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; font-weight: 500; }
        .btn-primary { background: #6366f1; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .schedule-item { display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f9fafb; border-radius: 8px; margin-bottom: 8px; }
        .schedule-item .info { flex: 1; }
        .schedule-item .actions { display: flex; gap: 8px; }
    </style>
</head>
<body>
    <input type="checkbox" id="menu-toggle" class="hidden-checkbox">
    <div class="layout">
        <?php require_once '../../includes/sidebar-spesialis.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <label for="menu-toggle" class="menu-toggle-btn"><i class="fa-solid fa-bars"></i></label>
                <div class="main-nav-tabs">
                    <a href="#" class="tab active">Manage Schedule</a>
                    <a href="bookings.php" class="tab">Incoming Bookings</a>
                </div>
            </header>

            <div class="container">
                <!-- Add Schedule Form -->
                <div class="form-card">
                    <h3>Add New Schedule</h3>
                    <form id="addScheduleForm">
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="available_date" required>
                        </div>
                        <div class="form-group">
                            <label>Start Time</label>
                            <input type="time" name="start_time" required>
                        </div>
                        <div class="form-group">
                            <label>End Time</label>
                            <input type="time" name="end_time" required>
                        </div>
                        <div class="form-group">
                            <label>Harga Sesi (IDR)</label>
                            <input type="number" name="price_amount" min="1" max="1000000000" step="1000" required>
                        </div>
                        <p>Slot minimal 3 jam dari sekarang. Fee platform awal 5,5% ditambahkan pada harga saat checkout.</p>
                        <button type="submit" class="btn btn-primary">Add Schedule</button>
                    </form>
                </div>

                <!-- Existing Schedules -->
                <h3>My Schedules</h3>
                <div id="schedules-container">
                    <p class="loading-state">Loading...</p>
                </div>
            </div>
        </main>

        <?php require_once '../../includes/rightbar.php'; ?>
    </div>

<script>
    const apiKey = "<?= $_SESSION['api_key'] ?? '' ?>";
    const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

    async function loadSchedules() {
        const container = document.getElementById('schedules-container');
        
        try {
            const res = await fetch('../../controllers/scheduleController.php', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const allSchedules = await res.json();
            if (!res.ok || !Array.isArray(allSchedules)) throw new Error('Gagal memuat jadwal.');

            const mySchedules = allSchedules;
            
            container.innerHTML = '';
            
            if (mySchedules.length === 0) {
                container.innerHTML = '<p class="empty-state">No schedules yet.</p>';
                return;
            }
            
            for (const sched of mySchedules) {
                const date = new Date(`${sched.available_date}T00:00:00`).toLocaleDateString('id-ID', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
                const statusLabels = { available: 'Tersedia', held: 'Menunggu respons/pembayaran', booked: 'Dipesan' };
                const statusBadge = sched.status === 'available'
                    ? `<span style="color:green">${statusLabels[sched.status]}</span>`
                    : `<span style="color:gray">${statusLabels[sched.status] || sched.status}</span>`;
                
                container.innerHTML += `
                <div class="schedule-item">
                    <div class="info">
                        <strong>${date}</strong><br>
                        ${sched.start_time} - ${sched.end_time} · ${statusBadge}<br>
                        Harga sesi: ${rupiah.format(Number(sched.price_amount || 0))}
                    </div>
                    <div class="actions">
                        ${sched.status === 'available' ? `
                        <button class="btn btn-danger" onclick="deleteSchedule(${sched.id})">Delete</button>
                        ` : ''}
                    </div>
                </div>`;
            }
        } catch (error) {
            console.error(error);
            container.innerHTML = '<p class="error-state">Failed to load schedules.</p>';
        }
    }

    document.getElementById('addScheduleForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        try {
            const res = await fetch('../../controllers/scheduleController.php', {
                method: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + apiKey,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    available_date: formData.get('available_date'),
                    start_time: formData.get('start_time'),
                    end_time: formData.get('end_time'),
                    price_amount: formData.get('price_amount')
                })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                alert('Jadwal berhasil ditambahkan.');
                e.target.reset();
                loadSchedules();
            } else {
                alert(data.error || 'Jadwal gagal ditambahkan.');
            }
        } catch (error) {
            alert('Gagal menambahkan jadwal. Silakan coba lagi.');
        }
    });

    function deleteSchedule(id) {
        if (!confirm('Delete this schedule?')) return;

        fetch('../../controllers/scheduleController.php?id=' + id, {
            method: 'DELETE',
            headers: { 'Authorization': 'Bearer ' + apiKey }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                loadSchedules();
            } else {
                alert(data.error);
            }
        })
        .catch(() => alert('Gagal menghapus jadwal. Silakan coba lagi.'));
    }

    loadSchedules();
</script>
</body>
</html>