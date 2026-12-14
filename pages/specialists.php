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
    <title>Glow-in | Specialists</title>
    <link rel="stylesheet" href="../assets/CSS/base.css?v=101">
    <link rel="stylesheet" href="../assets/CSS/home.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <input type="checkbox" id="menu-toggle" class="hidden-checkbox">

    <div class="layout">
        <?php require_once '../includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-header">
                <label for="menu-toggle" class="menu-toggle-btn" aria-label="Buka Menu">
                    <i class="fa-solid fa-bars"></i>
                </label>
                <div class="main-nav-tabs">
                    <a href="#" class="tab active">Specialists</a>
                </div>
            </header>

            <div class="container">
                <div id="specialists-container">
                    <p class="loading-state">Loading...</p>
                </div>
            </div>
        </main>

        <?php require_once '../includes/rightbar.php'; ?>
        <?php require_once '../includes/footer.php'; ?>

<script>
    const apiKey = "<?= $_SESSION['api_key'] ?? '' ?>";
    const formatIdr = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const safeImage = value => /^https?:\/\//i.test(String(value || '')) ? escapeHtml(value) : 'https://ui-avatars.com/api/?name=GLOW-IN';

    async function loadSpecialists() {
        const container = document.getElementById('specialists-container');
        
        try {
            // Get all specialists
            const specRes = await fetch('../controllers/userController.php?role=spesialis', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const specialists = await specRes.json();
            if (!specRes.ok || !Array.isArray(specialists)) throw new Error('Gagal memuat data spesialis.');
            
            // Get all available schedules
            const schedRes = await fetch('../controllers/scheduleController.php', {
                headers: { 'Authorization': 'Bearer ' + apiKey }
            });
            const schedulesData = await schedRes.json();
            if (!schedRes.ok || !Array.isArray(schedulesData)) throw new Error('Gagal memuat jadwal.');
            
            // Get specialties
            const specCatRes = await fetch('../controllers/specialtyController.php');
            const specialtiesData = await specCatRes.json();
            const specialties = Array.isArray(specialtiesData) ? specialtiesData : [];
            
            container.innerHTML = '';
            
            if (!Array.isArray(specialists) || specialists.length === 0) {
                container.innerHTML = '<p class="empty-state">No specialists available.</p>';
                return;
            }
            
            for (const spec of specialists) {
                const specSchedules = schedulesData.filter(s =>
                    s.spesialis_id == spec.id && s.status === 'available'
                );
                
                const specialtyName = specialties.find(s => s.id == spec.specialty_id)?.name ?? 'Umum';
                
                let scheduleHtml = '';
                if (specSchedules.length > 0) {
                    scheduleHtml = '<div class="schedule-slots">';
                    for (const sched of specSchedules) {
                        const date = new Date(`${sched.available_date}T00:00:00`).toLocaleDateString('id-ID', {
                            weekday: 'short', day: 'numeric', month: 'short'
                        });
                        const price = Number(sched.price_amount);
                        const feeBps = Number(sched.platform_fee_rate_bps);
                        const fee = Math.max(1, Math.ceil(price * feeBps / 10000));
                        if (!Number.isFinite(price) || price < 1 || !Number.isFinite(feeBps)) continue;
                        scheduleHtml += `
                            <button class="schedule-btn" onclick="bookSlot(${Number(sched.id)}, ${price}, ${feeBps})">
                                ${escapeHtml(date)}<br><small>${escapeHtml(sched.start_time)}-${escapeHtml(sched.end_time)}</small><br>
                                <small>${formatIdr(price)} + fee ${formatIdr(fee)} = ${formatIdr(price + fee)}</small>
                            </button>
                        `;
                    }
                    scheduleHtml += '</div>';
                } else {
                    scheduleHtml = '<p class="empty-state">No available schedules</p>';
                }
                
                const specialistHtml = `
                <article class="tweet-card">
                    <div class="post-header">
                        <img src="${safeImage(spec.profile_pic)}" class="avatar" alt="Avatar">
                        <div class="post-user-info">
                            <span class="name">${escapeHtml(spec.name || spec.username)}</span>
                            <span class="username">@${escapeHtml(spec.username)} · ${escapeHtml(specialtyName)}</span>
                        </div>
                    </div>
                    ${spec.bio ? `<p class="post-body">${escapeHtml(spec.bio)}</p>` : ''}
                    <div class="post-divider"></div>
                    <div class="schedule-section">
                        <h4>Available Schedule:</h4>
                        ${scheduleHtml}
                    </div>
                </article>
                `;
                container.innerHTML += specialistHtml;
            }
        } catch (error) {
            console.error('Error:', error);
            container.innerHTML = '<p class="error-state">Failed to load data.</p>';
        }
    }
    
    function bookSlot(scheduleId, price, feeBps) {
        const fee = Math.max(1, Math.ceil(price * feeBps / 10000));
        if (!confirm(`Rincian harga:\nHarga sesi: ${formatIdr(price)}\nFee platform: ${formatIdr(fee)}\nTotal yang dibayar: ${formatIdr(price + fee)}\n\nLanjutkan mengajukan booking?`)) return;
        const notes = prompt('Notes for specialist (optional):');
        if (notes === null) return;
        
        fetch('../controllers/bookingController.php', {
            method: 'POST',
            headers: { 
                'Authorization': 'Bearer ' + apiKey,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                schedule_id: scheduleId,
                notes: notes || ''
            })
        })
        .then(res => res.json().then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            if (ok && data.success) {
                alert(`Permintaan booking dikirim. Total saat pembayaran: ${formatIdr(data.total_amount)}. Spesialis memiliki waktu 24 jam untuk merespons.`);
                loadSpecialists();
            } else {
                alert(data.error || 'Booking failed.');
            }
        })
        .catch(() => alert('Gagal mengirim permintaan booking. Silakan coba lagi.'));
    }

    loadSpecialists();
</script>
</body>
</html>