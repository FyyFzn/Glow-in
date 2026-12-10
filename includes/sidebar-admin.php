<?php
$current_page = basename($_SERVER['PHP_SELF']);
$sidebarDispName = $_SESSION['name'] ?? 'Admin';
$sidebarAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($sidebarDispName) . '&background=ff6b00&color=ffffff';
?>
<aside class="sidebar-left">
    <div class="logo">
        <i class="fa-solid fa-shield-halved logo-icon"></i>
        <span>Glow-in Admin</span>
    </div>

    <nav class="nav-menu">
        <a href="index.php" class="nav-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-gauge"></i>
            <span>Dashboard</span>
        </a>
        <a href="reports.php" class="nav-item <?= $current_page == 'reports.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-flag"></i>
            <span>Reports</span>
        </a>
    </nav>

    <div class="user-profile-mini sidebar-profile-wrapper">
        <img src="<?= htmlspecialchars($sidebarAvatar) ?>" alt="Profile" class="avatar-mini">
        <div class="user-info-mini">
            <span class="username-mini"><?= htmlspecialchars($sidebarDispName) ?></span>
            <span class="role-mini">Admin</span>
        </div>
    </div>

    <a href="../logout.php" class="logout-btn">
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Logout</span>
    </a>
</aside>