<?php
// includes/sidebar-creator.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-brand text-gradient">
        <i class="fa-solid fa-play"></i> Vidora
    </div>
    
    <div class="mb-4 px-3">
        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">Creator Menu</small>
    </div>

    <ul class="nav flex-column sidebar-nav">
        <li class="nav-item">
            <a class="nav-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>" href="/creator/dashboard.php">
                <i class="fa-solid fa-house fa-fw"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/creator/campaigns/') !== false ? 'active' : '' ?>" href="/creator/campaigns/index.php">
                <i class="fa-solid fa-compass fa-fw"></i> Campaigns
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/creator/submissions/') !== false ? 'active' : '' ?>" href="/creator/submissions/index.php">
                <i class="fa-solid fa-check-to-slot fa-fw"></i> My Submissions
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/creator/wallet/') !== false ? 'active' : '' ?>" href="/creator/wallet/index.php">
                <i class="fa-solid fa-wallet fa-fw"></i> Wallet
            </a>
        </li>
    </ul>

    <div class="mt-auto pt-4 border-top" style="border-color: var(--border-color) !important;">
        <div class="d-flex align-items-center gap-3 px-3 mb-3">
            <div class="rounded-circle bg-secondary d-flex justify-content-center align-items-center" style="width: 40px; height: 40px; background: var(--gradient-brand);">
                <span class="text-white fw-bold"><?= substr($_SESSION['creator']['name'] ?? 'C', 0, 1) ?></span>
            </div>
            <div>
                <h6 class="mb-0 fs-6"><?= htmlspecialchars($_SESSION['creator']['name'] ?? '') ?></h6>
                <small class="text-muted-custom" style="font-size: 0.75rem;">Creator Level 1</small>
            </div>
        </div>
        <a href="/auth/logout.php" class="nav-link text-danger d-flex align-items-center gap-2 px-3">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>
