<?php
// creator/dashboard.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/require_creator.php';

$pageTitle = 'Dashboard - Creator Portal';
$userId = $_SESSION['creator']['id'];
$db = Database::getConnection();

// Fetch Wallet Stats
$stmt = $db->prepare("
    SELECT 
        SUM(CASE WHEN type = 'earning' THEN amount ELSE 0 END) as total_earned,
        SUM(amount) as current_balance
    FROM wallet_transactions 
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$wallet = $stmt->fetch();

// Fetch active campaigns joined
$stmt = $db->prepare("
    SELECT COUNT(*) 
    FROM campaign_participations cp
    JOIN campaigns c ON cp.campaign_id = c.id
    WHERE cp.user_id = ? AND c.status = 'Active'
");
$stmt->execute([$userId]);
$activeCampaigns = $stmt->fetchColumn();

// Fetch recent activity
$stmt = $db->prepare("
    SELECT s.*, c.title as campaign_title, c.platform 
    FROM submissions s 
    JOIN campaign_participations cp ON s.campaign_participation_id = cp.id 
    JOIN campaigns c ON cp.campaign_id = c.id 
    WHERE cp.user_id = ? 
    ORDER BY s.created_at DESC LIMIT 5
");
$stmt->execute([$userId]);
$recentActivity = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../includes/sidebar-creator.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">Overview</h4>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-link text-white p-0 position-relative">
                    <i class="fa-regular fa-bell fs-5"></i>
                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span>
                </button>
            </div>
        </header>

        <main class="main-content">
            <!-- KPI Cards -->
            <div class="row g-4 mb-5">
                <div class="col-md-4 animate-fade-up delay-1">
                    <div class="solid-card p-4 position-relative overflow-hidden">
                        <div class="position-absolute top-0 end-0 p-4 opacity-25">
                            <i class="fa-solid fa-wallet fa-4x text-info"></i>
                        </div>
                        <p class="text-muted-custom mb-1 fw-bold text-uppercase" style="font-size: 0.75rem;">Available Balance</p>
                        <h2 class="mb-0 fw-bold">₹<?= number_format((float)($wallet['current_balance'] ?? 0), 2) ?></h2>
                        <a href="/creator/wallet/index.php" class="btn btn-sm btn-outline-info mt-3">Request Payout</a>
                    </div>
                </div>
                <div class="col-md-4 animate-fade-up delay-2">
                    <div class="solid-card p-4 position-relative overflow-hidden">
                        <div class="position-absolute top-0 end-0 p-4 opacity-25">
                            <i class="fa-solid fa-chart-line fa-4x text-success"></i>
                        </div>
                        <p class="text-muted-custom mb-1 fw-bold text-uppercase" style="font-size: 0.75rem;">Lifetime Earned</p>
                        <h2 class="mb-0 fw-bold">₹<?= number_format((float)($wallet['total_earned'] ?? 0), 2) ?></h2>
                        <p class="text-success small mb-0 mt-3"><i class="fa-solid fa-arrow-up"></i> +12% this month</p>
                    </div>
                </div>
                <div class="col-md-4 animate-fade-up delay-3">
                    <div class="solid-card p-4 position-relative overflow-hidden">
                        <div class="position-absolute top-0 end-0 p-4 opacity-25">
                            <i class="fa-solid fa-bullseye fa-4x text-warning"></i>
                        </div>
                        <p class="text-muted-custom mb-1 fw-bold text-uppercase" style="font-size: 0.75rem;">Active Campaigns</p>
                        <h2 class="mb-0 fw-bold"><?= $activeCampaigns ?></h2>
                        <a href="/creator/campaigns/index.php" class="btn btn-sm btn-brand mt-3">Find Work</a>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="solid-card p-4 animate-fade-up delay-4">
                <h5 class="fw-bold mb-4">Recent Activity</h5>
                <?php if(empty($recentActivity)): ?>
                    <div class="text-center text-muted-custom py-5">
                        <i class="fa-regular fa-folder-open fa-3x mb-3 opacity-50"></i>
                        <p>No recent activity. Start by joining a campaign!</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush bg-transparent">
                        <?php foreach($recentActivity as $act): ?>
                        <div class="list-group-item bg-transparent border-secondary px-0 py-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: rgba(255,255,255,0.05);">
                                    <?php if($act['status'] == 'pending'): ?>
                                        <i class="fa-solid fa-clock text-warning"></i>
                                    <?php elseif($act['status'] == 'approved'): ?>
                                        <i class="fa-solid fa-check text-success"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-xmark text-danger"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h6 class="mb-1 fw-bold text-white"><?= htmlspecialchars($act['campaign_title']) ?></h6>
                                    <small class="text-muted-custom">Submitted video for <?= htmlspecialchars($act['platform']) ?></small>
                                </div>
                            </div>
                            <div class="text-end">
                                <small class="text-muted-custom d-block"><?= date('M d, Y', strtotime($act['created_at'])) ?></small>
                                <?php if($act['status'] == 'pending'): ?>
                                    <span class="badge bg-warning text-dark rounded-pill mt-1">Pending Review</span>
                                <?php elseif($act['status'] == 'approved'): ?>
                                    <span class="badge bg-success rounded-pill mt-1">Approved</span>
                                <?php else: ?>
                                    <span class="badge bg-danger rounded-pill mt-1">Rejected</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
