<?php
session_start();
require_once '../config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Glow-in | My Bookings</title>
    <link rel="stylesheet" href="../assets/CSS/base.css?v=101">
    <link rel="stylesheet" href="../assets/CSS/home.css">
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
        .status-badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-accepted { background: #d1fae5; color: #065f46; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <input type="checkbox" id="menu-toggle" class="hidden-checkbox">
    <div class="layout">
        <?php require_once '../includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <label for="menu-toggle" class="menu-toggle-btn"><i class="fa-solid fa-bars"></i></label>
                <div class="main-nav-tabs">
                    <a href="specialists.php" class="tab">Find Specialist</a>
                    <a href="#" class="tab active">My Bookings</a>
                </div>
            </header>

            <div class="container">
                <div id="bookings-container">
                    <p class="loading-state">Loading...</p>
                </div>
            </div>
        </main>

        <?php require_once '../includes/rightbar.php'; ?>
    </div>

<script>
    const apiKey = "<?= $_SESSION['api_key'] ?? '' ?>";
    const postingerId = <?= $_SESSION['user_id'] ?>;

    async function loadBookings() {
        const container = document.getElementById('bookings-container');
        
        try {
            const res = await fetch('../controllers/bookingController.php', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const allBookings = await res.json();
            
            // Filter booking untuk postinger ini
            const myBookings = allBookings.filter(b => b.postinger_id == postingerId);
            
            container.innerHTML = '';
            
            if (myBookings.length === 0) {
                container.innerHTML = '<p class="empty-state">No bookings yet. <a href="specialists.php">Find a specialist</a></p>';
                return;
            }
            
            for (const booking of myBookings) {
                const statusClass = {
                    'pending': 'status-pending',
                    'accepted': 'status-accepted',
                    'rejected': 'status-rejected'
                }[booking.status] || '';
                
                const statusText = {
                    'pending': 'Pending',
                    'accepted': 'Accepted',
                    'rejected': 'Rejected'
                }[booking.status] || booking.status;
                
                const date = new Date(booking.booking_date).toLocaleDateString('en-US', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
                
                container.innerHTML += `
                <div class="booking-card">
                    <div class="booking-header">
                        <img src="${booking.spesialis_pic || '../assets/img/default-avatar.png'}" alt="Avatar">
                        <div class="booking-info">
                            <div class="name">${booking.spesialis_name || 'Spesialis'}</div>
                            <div class="date">${date}</div>
                        </div>
                        <span class="status-badge ${statusClass}">${statusText}</span>
                    </div>
                    <div class="booking-notes">
                        <strong>Schedule:</strong> ${booking.schedule_date || '-'} ${booking.start_time || ''}-${booking.end_time || ''}<br>
                        ${booking.notes ? `<strong>Notes:</strong> ${booking.notes}` : '<em>No notes</em>'}
                    </div>
                </div>`;
            }
        } catch (error) {
            console.error(error);
            container.innerHTML = '<p class="error-state">Failed to load bookings.</p>';
        }
    }

    loadBookings();
</script>
</body>
</html>