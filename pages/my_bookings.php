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
        .booking-actions { margin-top: 12px; }
        .booking-actions button { padding: 8px 14px; border: 0; border-radius: 6px; cursor: pointer; background: #ef4444; color: #fff; }
        .booking-actions .btn-pay { background: #10b981; }
        .booking-actions .btn-chat { display: inline-block; padding: 8px 14px; border-radius: 6px; background: #ff8c00; color: #fff; text-decoration: none; }
        .mock-payment-note { margin: 10px 0; color: #92400e; background: #fffbeb; border-radius: 8px; padding: 10px; font-size: 13px; }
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
    const formatIdr = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0));
    const formatFeeRate = value => (Number(value || 0) / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const safeImage = value => /^https?:\/\//i.test(String(value || '')) ? escapeHtml(value) : '../assets/img/default-avatar.png';

    async function loadBookings() {
        const container = document.getElementById('bookings-container');
        
        try {
            const res = await fetch('../controllers/bookingController.php', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const allBookings = await res.json();
            if (!res.ok || !Array.isArray(allBookings)) throw new Error('Gagal memuat booking.');

            const myBookings = allBookings;
            
            container.innerHTML = '';
            
            if (myBookings.length === 0) {
                container.innerHTML = '<p class="empty-state">No bookings yet. <a href="specialists.php">Find a specialist</a></p>';
                return;
            }
            
            for (const booking of myBookings) {
                const statusClass = {
                    'pending_specialist': 'status-pending',
                    'pending_payment': 'status-pending',
                    'confirmed': 'status-accepted',
                    'rejected': 'status-rejected'
                }[booking.status] || '';
                const statusText = {
                    'pending_specialist': 'Menunggu respons spesialis',
                    'pending_payment': 'Menunggu pembayaran',
                    'confirmed': 'Terkonfirmasi',
                    'completed': 'Selesai',
                    'rejected': 'Ditolak',
                    'cancelled': 'Dibatalkan',
                    'expired': 'Kedaluwarsa',
                    'cancellation_requested': 'Pembatalan diproses'
                }[booking.status] || booking.status;
                const date = new Date(`${booking.schedule_date}T00:00:00`).toLocaleDateString('id-ID', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
                const hasPriceSnapshot = Number(booking.total_amount) > 0;

                container.innerHTML += `
                <div class="booking-card">
                    <div class="booking-header">
                        <img src="${safeImage(booking.spesialis_pic)}" alt="Avatar">
                        <div class="booking-info">
                            <div class="name">${escapeHtml(booking.spesialis_name || 'Spesialis')}</div>
                            <div class="date">${escapeHtml(date)} · ${escapeHtml(booking.start_time)}-${escapeHtml(booking.end_time)}</div>
                        </div>
                        <span class="status-badge ${statusClass}">${escapeHtml(statusText)}</span>
                    </div>
                    <div class="booking-notes">
                        ${hasPriceSnapshot ? `<strong>Harga sesi:</strong> ${formatIdr(booking.price_amount)}<br><strong>Fee platform (${formatFeeRate(booking.platform_fee_rate_bps)}%):</strong> ${formatIdr(booking.platform_fee_amount)}<br><strong>Total:</strong> ${formatIdr(booking.total_amount)}<br>` : '<em>Rincian harga booking lama tidak tercatat.</em><br>'}
                        ${booking.notes ? `<strong>Catatan:</strong> ${escapeHtml(booking.notes)}` : '<em>Tanpa catatan</em>'}
                        ${booking.status === 'pending_specialist' ? `<p>Batas respons spesialis: ${escapeHtml(booking.specialist_response_deadline || '-')}</p>` : ''}
                        ${booking.status === 'pending_payment' ? `<p>Batas pembayaran: ${escapeHtml(booking.payment_deadline || '-')}</p><div class="mock-payment-note"><strong>Mode demo:</strong> tombol ini hanya mensimulasikan pembayaran untuk keperluan tugas; tidak ada uang sungguhan yang diproses.</div>` : ''}
                    </div>
                    ${booking.status === 'pending_payment' ? `<div class="booking-actions"><button class="btn-pay" onclick="simulatePayment(${Number(booking.id)}, this)">Bayar sekarang (simulasi)</button></div>` : ''}
                    ${['confirmed', 'completed'].includes(booking.status) ? `<div class="booking-actions"><a class="btn-chat" href="chat.php?user_id=${Number(booking.spesialis_id)}">Chat dengan spesialis</a></div>` : ''}
                    ${['pending_specialist', 'pending_payment'].includes(booking.status) ? `<div class="booking-actions"><button onclick="cancelBooking(${Number(booking.id)})">Batalkan permintaan</button></div>` : ''}
                </div>`;
            }
        } catch (error) {
            console.error(error);
            container.innerHTML = '<p class="error-state">Failed to load bookings.</p>';
        }
    }

    async function cancelBooking(bookingId) {
        if (!confirm('Batalkan permintaan booking ini? Slot akan dibuka kembali.')) return;
        try {
            const res = await fetch('../controllers/bookingController.php?id=' + bookingId, {
                method: 'PUT',
                headers: { 'Authorization': 'Bearer ' + apiKey, 'Content-Type': 'application/json' },
                body: JSON.stringify({ status: 'cancel' })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || 'Pembatalan gagal.');
            await loadBookings();
        } catch (error) {
            alert(error.message || 'Pembatalan gagal.');
        }
    }

    async function simulatePayment(bookingId, button) {
        button.disabled = true;
        button.textContent = 'Memproses simulasi...';
        try {
            const res = await fetch('../controllers/bookingController.php?id=' + bookingId, {
                method: 'PUT',
                headers: { 'Authorization': 'Bearer ' + apiKey, 'Content-Type': 'application/json' },
                body: JSON.stringify({ status: 'simulate_payment' })
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || 'Simulasi pembayaran gagal.');
            alert(data.message);
            await loadBookings();
        } catch (error) {
            alert(error.message || 'Simulasi pembayaran gagal.');
            if (button.isConnected) {
                button.disabled = false;
                button.textContent = 'Bayar sekarang (simulasi)';
            }
        }
    }

    loadBookings();
</script>
</body>
</html>