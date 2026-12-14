<?php
$current_page = basename($_SERVER['PHP_SELF']);
$sidebarDispName = $_SESSION['name'] ?? 'Spesialis';
$sidebarAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($sidebarDispName) . '&background=00a8ff&color=ffffff';
$sidebarPagePrefix = $current_page === 'chat.php' ? 'spesialis/' : '';
$sidebarChatHref = $current_page === 'chat.php' ? 'chat.php' : '../chat.php';
$sidebarLogoutHref = $current_page === 'chat.php' ? 'logout.php' : '../logout.php';
?>
<aside class="sidebar-left">
    <div class="logo">
        <i class="fa-solid fa-user-doctor logo-icon"></i>
        <span>Glow-in Specialist</span>
    </div>

    <nav class="nav-menu">
        <a href="<?= $sidebarPagePrefix ?>index.php" class="nav-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-gauge"></i>
            <span>Dashboard</span>
        </a>
        <a href="<?= $sidebarPagePrefix ?>schedule.php" class="nav-item <?= $current_page == 'schedule.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-calendar-check"></i>
            <span>Schedule</span>
        </a>
        <a href="<?= $sidebarPagePrefix ?>bookings.php" class="nav-item <?= $current_page == 'bookings.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-calendar-check"></i>
            <span>Bookings</span>
        </a>
        <a href="<?= $sidebarChatHref ?>" class="nav-item <?= $current_page == 'chat.php' ? 'active' : '' ?>">
            <i class="fa-regular fa-envelope"></i>
            <span>Chat</span>
        </a>
    </nav>

    <div class="user-profile-mini sidebar-profile-wrapper">
        <img src="<?= htmlspecialchars($sidebarAvatar) ?>" alt="Profile" class="avatar-mini">
        <div class="user-info-mini">
            <span class="username-mini"><?= htmlspecialchars($sidebarDispName) ?></span>
            <span class="role-mini">Spesialis</span>
        </div>
    </div>

    <a href="<?= $sidebarLogoutHref ?>" class="logout-btn">
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Logout</span>
    </a>
</aside>