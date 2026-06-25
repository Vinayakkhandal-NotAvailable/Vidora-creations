<?php
// admin/dashboard.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/require_admin.php';

$pageTitle = 'Admin Dashboard - Vidora';
$db = Database::getConnection();

// Basic KPIs
$usersCount = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$campaignsCount = $db->query("SELECT COUNT(*) FROM campaigns WHERE status = 'Active'")->fetchColumn();
$pendingSubmissions = $db->query("SELECT COUNT(*) FROM submissions WHERE status = 'pending'")->fetchColumn();

// Payouts info
$stmt = $db->query("SELECT COUNT(*) as cnt, SUM(amount) as total FROM payout_requests WHERE status = 'requested'");
$payouts = $stmt->fetch();

// Chart Data: Submissions per day for the last 7 days
$activityData = [];
$labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('D', strtotime($date));
    $stmt = $db->prepare("SELECT COUNT(*) FROM submissions WHERE DATE(created_at) = ?");
    $stmt->execute([$date]);
    $activityData[] = $stmt->fetchColumn();
}

// Chart Data: Campaigns by Platform
$platformData = ['YouTube' => 0, 'Instagram' => 0, 'TikTok' => 0];
$stmt = $db->query("SELECT platform, COUNT(*) as cnt FROM campaigns GROUP BY platform");
while ($row = $stmt->fetch()) {
    $platformData[$row['platform']] = (int)$row['cnt'];
}

include __DIR__ . '/../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../includes/sidebar-admin.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">Platform Overview</h4>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-success p-2">System Healthy</span>
            </div>
        </header>

        <main class="main-content">
            <div class="row g-4 mb-5">
                <div class="col-md-3">
                    <div class="solid-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <p class="text-muted-custom mb-0 fw-bold text-uppercase small">Creators</p>
                            <i class="fa-solid fa-users text-primary"></i>
                        </div>
                        <h2 class="mb-0 fw-bold"><?= $usersCount ?></h2>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="solid-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <p class="text-muted-custom mb-0 fw-bold text-uppercase small">Active Campaigns</p>
                            <i class="fa-solid fa-bullhorn text-success"></i>
                        </div>
                        <h2 class="mb-0 fw-bold"><?= $campaignsCount ?></h2>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="solid-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <p class="text-muted-custom mb-0 fw-bold text-uppercase small">Pending Moderation</p>
                            <i class="fa-solid fa-list-check text-warning"></i>
                        </div>
                        <h2 class="mb-0 fw-bold"><?= $pendingSubmissions ?></h2>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="solid-card p-4 border border-danger">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <p class="text-muted-custom mb-0 fw-bold text-uppercase small">Pending Payouts</p>
                            <i class="fa-solid fa-money-bill-transfer text-danger"></i>
                        </div>
                        <h2 class="mb-1 fw-bold text-danger"><?= $payouts['cnt'] ?></h2>
                        <small class="text-danger fw-bold">₹<?= number_format((float)($payouts['total'] ?? 0), 2) ?> pending</small>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="solid-card p-4 h-100">
                        <h5 class="fw-bold mb-4">Platform Activity (Mockup)</h5>
                        <canvas id="activityChart" height="100"></canvas>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="solid-card p-4 h-100">
                        <h5 class="fw-bold mb-4">Campaign Platforms</h5>
                        <canvas id="platformChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check if Chart.js is loaded
    if (typeof Chart !== 'undefined') {
        Chart.defaults.color = '#94A3B8';
        Chart.defaults.scale.grid.color = '#1E293B';
        
        // Activity Line Chart
        const ctxLine = document.getElementById('activityChart').getContext('2d');
        new Chart(ctxLine, {
            type: 'line',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: [{
                    label: 'Submissions',
                    data: <?= json_encode($activityData) ?>,
                    borderColor: '#00ADB5',
                    backgroundColor: 'rgba(0, 173, 181, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Platform Doughnut Chart
        const ctxDoughnut = document.getElementById('platformChart').getContext('2d');
        new Chart(ctxDoughnut, {
            type: 'doughnut',
            data: {
                labels: ['YouTube', 'Instagram', 'TikTok'],
                datasets: [{
                    data: [
                        <?= $platformData['YouTube'] ?? 0 ?>, 
                        <?= $platformData['Instagram'] ?? 0 ?>, 
                        <?= $platformData['TikTok'] ?? 0 ?>
                    ],
                    backgroundColor: ['#FF0000', '#E1306C', '#00F2FE'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                cutout: '75%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
