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
    <title>Glow-in | Incoming Bookings</title>
    <link rel="stylesheet" href="../../assets/CSS/base.css?v=101">
    <link rel="stylesheet" href="../../assets/CSS/home.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .booking-card { background: #fff; border-radius: 16px; padding: 16px; margin-bottom: 12px; }
        .booking-header { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
        .booking-header img { width: 48px; height: 48px; border-radius: 50%; }
        .booking-info { flex: 1; }
        .booking-info .name { font-weight: 600; }
        .booking-info .date { color: #6b7280; font-size: 14px; }
        .booking-notes { background: #f9fafb; padding: 12px; border-radius: 8px; margin-bottom: 12px; font-size: 14px; }
        .booking-actions { display: flex; gap: 8px; }
        .btn { padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; font-weight: 500; }
        .btn-accept { background: #10b981; color: white; }
        .btn-reject { background: #ef4444; color: white; }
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
                    <a href="schedule.php" class="tab">Manage Schedule</a>
                    <a href="#" class="tab active">Incoming Bookings</a>
                </div>
            </header>

            <div class="container">
                <div id="bookings-container">
                    <p class="loading-state">Loading...</p>
                </div>
            </div>
        </main>

        <?php require_once '../../includes/rightbar.php'; ?>
    </div>

<script>
    const apiKey = "<?= $_SESSION['api_key'] ?? '' ?>";
    const spesialisId = <?= $_SESSION['user_id'] ?>;

    async function loadBookings() {
        const container = document.getElementById('bookings-container');
        
        try {
            const res = await fetch('../../controllers/bookingController.php', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const allBookings = await res.json();
            
            // Filter booking untuk schedule milik spesialis ini
            const schedRes = await fetch('../../controllers/scheduleController.php', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const schedules = await schedRes.json();
            const myScheduleIds = schedules.filter(s => s.spesialis_id == spesialisId).map(s => s.id);
            
            const myBookings = allBookings.filter(b => myScheduleIds.includes(parseInt(b.schedule_id)));
            
            container.innerHTML = '';
            
            if (myBookings.length === 0) {
                container.innerHTML = '<p class="empty-state">No incoming bookings.</p>';
                return;
            }
            
            for (const booking of myBookings) {
                const statusBadge = {
                    'pending': '<span style="color:orange">Pending</span>',
                    'approved': '<span style="color:green">Approved</span>',
                    'rejected': '<span style="color:red">Rejected</span>'
                }[booking.status] || booking.status;
                
                const date = new Date(booking.booking_date).toLocaleDateString('en-US', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
                
                container.innerHTML += `
                <div class="booking-card">
                    <div class="booking-header">
                        <img src="${booking.postinger_pic || '../assets/img/default-avatar.png'}" alt="Avatar">
                        <div class="booking-info">
                            <div class="name">${booking.postinger_name || 'User'}</div>
                            <div class="date">${date} · ${statusBadge}</div>
                        </div>
                    </div>
                    <div class="booking-notes">
                        <strong>Schedule:</strong> ${booking.schedule_date} ${booking.start_time}-${booking.end_time}<br>
                        ${booking.notes ? `<strong>Notes:</strong> ${booking.notes}` : '<em>No notes</em>'}
                    </div>
                    ${booking.status === 'pending' ? `
                    <div class="booking-actions">
                        <button class="btn btn-accept" onclick="updateStatus(${booking.id}, 'approved')">Accept</button>
                        <button class="btn btn-reject" onclick="updateStatus(${booking.id}, 'rejected')">Reject</button>
                    </div>
                    ` : ''}
                </div>`;
            }
        } catch (error) {
            console.error(error);
            container.innerHTML = '<p class="error-state">Failed to load bookings.</p>';
        }
    }

    function updateStatus(bookingId, status) {
        fetch('../../controllers/bookingController.php?id=' + bookingId, {
            method: 'PUT',
            headers: { 
                'Authorization': 'Bearer ' + apiKey,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ status: status })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(status === 'approved' ? 'Booking approved!' : 'Booking rejected.');
                loadBookings();
            } else {
                alert(data.error);
            }
        });
    }

    loadBookings();
</script>
</body>
</html>