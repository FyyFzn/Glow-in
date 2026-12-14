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
        .booking-price { background: #f9fafb; padding: 12px; border-radius: 8px; margin-bottom: 12px; }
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
    const formatIdr = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0));
    const formatFeeRate = value => (Number(value || 0) / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const safeImage = value => /^https?:\/\//i.test(String(value || '')) ? escapeHtml(value) : '../../assets/img/default-avatar.png';

    async function loadBookings() {
        const container = document.getElementById('bookings-container');
        
        try {
            const res = await fetch('../../controllers/bookingController.php', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const myBookings = await res.json();
            if (!res.ok || !Array.isArray(myBookings)) throw new Error('Gagal memuat booking.');
            
            container.innerHTML = '';
            
            if (myBookings.length === 0) {
                container.innerHTML = '<p class="empty-state">No incoming bookings.</p>';
                return;
            }
            
            for (const booking of myBookings) {
                const statusLabel = {
                    pending_specialist: 'Menunggu keputusan Anda',
                    pending_payment: 'Menunggu pembayaran',
                    confirmed: 'Terkonfirmasi',
                    completed: 'Selesai',
                    rejected: 'Ditolak',
                    cancelled: 'Dibatalkan pemesan',
                    expired: 'Kedaluwarsa',
                    cancellation_requested: 'Pembatalan diproses'
                }[booking.status] || booking.status;
                const date = new Date(`${booking.schedule_date}T00:00:00`).toLocaleDateString('id-ID', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
                const hasPriceSnapshot = Number(booking.total_amount) > 0;
                
                container.innerHTML += `
                <div class="booking-card">
                    <div class="booking-header">
                        <img src="${safeImage(booking.postinger_pic)}" alt="Avatar">
                        <div class="booking-info">
                            <div class="name">${escapeHtml(booking.postinger_name || 'Postinger')}</div>
                            <div class="date">${escapeHtml(date)} · ${escapeHtml(booking.start_time)}-${escapeHtml(booking.end_time)}</div>
                        </div>
                        <span>${escapeHtml(statusLabel)}</span>
                    </div>
                    <div class="booking-notes">
                        ${booking.notes ? `<strong>Catatan:</strong> ${escapeHtml(booking.notes)}` : '<em>Tanpa catatan</em>'}
                        ${booking.status === 'pending_specialist' ? `<p>Batas respons Anda: ${escapeHtml(booking.specialist_response_deadline || '-')}</p>` : ''}
                    </div>
                    <div class="booking-price">
                        ${hasPriceSnapshot ? `<strong>Harga sesi:</strong> ${formatIdr(booking.price_amount)}<br><strong>Fee platform (${formatFeeRate(booking.platform_fee_rate_bps)}%, dibayar pemesan):</strong> ${formatIdr(booking.platform_fee_amount)}<br><strong>Total pemesan:</strong> ${formatIdr(booking.total_amount)}<br>Bagian spesialis dari harga sesi: ${formatIdr(booking.price_amount)} (sebelum biaya penyedia pembayaran, jika ada)` : '<em>Rincian harga booking lama tidak tercatat.</em>'}
                    </div>
                    ${booking.status === 'pending_specialist' ? `
                    <div class="booking-actions">
                        <button class="btn btn-accept" onclick="updateStatus(${Number(booking.id)}, 'accept')">Terima</button>
                        <button class="btn btn-reject" onclick="updateStatus(${Number(booking.id)}, 'reject')">Tolak</button>
                    </div>
                    ` : ''}
                    ${booking.status === 'pending_payment' ? `<p>Batas pembayaran pemesan: ${escapeHtml(booking.payment_deadline || '-')}</p><p>Pemesan perlu menekan tombol pembayaran simulasi untuk tugas ini. Booking belum terkonfirmasi sampai aksi tersebut dilakukan.</p>` : ''}
                    ${booking.status === 'confirmed' ? `<div class="booking-actions"><button class="btn btn-accept" onclick="updateStatus(${Number(booking.id)}, 'complete')">Tandai selesai</button></div>` : ''}
                </div>`;
            }
        } catch (error) {
            console.error(error);
            container.innerHTML = '<p class="error-state">Failed to load bookings.</p>';
        }
    }

    async function updateStatus(bookingId, status) {
        try {
            const res = await fetch('../../controllers/bookingController.php?id=' + bookingId, {
            method: 'PUT',
            headers: { 
                'Authorization': 'Bearer ' + apiKey,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ status: status })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || 'Perubahan booking gagal.');
            alert(data.message);
            loadBookings();
        } catch (error) {
            alert(error.message || 'Perubahan booking gagal.');
        }
    }

    loadBookings();
</script>
</body>
</html>