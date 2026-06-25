<?php
// includes/sidebar-admin.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-brand text-gradient">
        <i class="fa-solid fa-shield-halved"></i> Vidora Admin
    </div>
    
    <div class="mb-4 px-3">
        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">Control Panel</small>
    </div>

    <ul class="nav flex-column sidebar-nav">
        <li class="nav-item">
            <a class="nav-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>" href="/admin/dashboard.php">
                <i class="fa-solid fa-chart-line fa-fw"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/admin/campaigns/') !== false ? 'active' : '' ?>" href="/admin/campaigns/index.php">
                <i class="fa-solid fa-bullhorn fa-fw"></i> Campaigns
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/admin/submissions/') !== false ? 'active' : '' ?>" href="/admin/submissions/index.php">
                <i class="fa-solid fa-list-check fa-fw"></i> Moderation Queue
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/admin/payouts/') !== false ? 'active' : '' ?>" href="/admin/payouts/index.php">
                <i class="fa-solid fa-money-bill-transfer fa-fw"></i> Payouts
            </a>
        </li>
    </ul>

    <div class="mt-auto pt-4 border-top" style="border-color: var(--border-color) !important;">
        <div class="d-flex align-items-center gap-3 px-3 mb-3">
            <div class="rounded-circle bg-dark d-flex justify-content-center align-items-center text-white" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div>
                <h6 class="mb-0 fs-6"><?= htmlspecialchars($_SESSION['admin']['name'] ?? '') ?></h6>
                <small class="text-muted-custom text-capitalize" style="font-size: 0.75rem;"><?= htmlspecialchars(str_replace('_', ' ', $_SESSION['admin']['role'] ?? 'Admin')) ?></small>
            </div>
        </div>
        <a href="/admin/logout.php" class="nav-link text-danger d-flex align-items-center gap-2 px-3">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>
