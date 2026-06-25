<?php
// creator/campaigns/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_creator.php';

$pageTitle = 'Discover Campaigns - Vidora';
$db = Database::getConnection();

// Fetch active campaigns
$stmt = $db->prepare("
    SELECT c.*, 
           (SELECT COUNT(*) FROM campaign_participations WHERE campaign_id = c.id) as current_participants,
           (SELECT COUNT(*) FROM campaign_participations WHERE campaign_id = c.id AND user_id = ?) as has_joined
    FROM campaigns c 
    WHERE c.status = 'Active'
    HAVING (c.max_participants IS NULL OR current_participants < c.max_participants)
    ORDER BY c.created_at DESC
");
$stmt->execute([$_SESSION['creator']['id']]);
$campaigns = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar-creator.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">Discover Campaigns</h4>
        </header>

        <main class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0">Available Opportunities</h5>
                <div>
                    <!-- Filter placeholder -->
                    <select class="form-select form-control-custom w-auto d-inline-block">
                        <option>All Platforms</option>
                        <option>YouTube</option>
                        <option>Instagram</option>
                        <option>TikTok</option>
                    </select>
                </div>
            </div>

            <div class="row g-4">
                <?php $delay = 1; foreach($campaigns as $camp): ?>
                <div class="col-md-6 col-lg-4 animate-fade-up delay-<?= $delay > 5 ? 5 : $delay++ ?>">
                    <div class="solid-card h-100 d-flex flex-column transition-hover" style="transition: transform 0.2s;">
                        <div class="p-4 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge bg-secondary text-white fw-bold px-2 py-1 rounded-pill" style="background: var(--gradient-brand) !important;">
                                    <?= htmlspecialchars($camp['platform']) ?>
                                </span>
                                <h4 class="mb-0 fw-bold text-success">₹<?= number_format($camp['reward_amount'], 2) ?> / 100k views</h4>
                            </div>
                            
                            <h5 class="fw-bold text-white mb-1"><?= htmlspecialchars($camp['title']) ?></h5>
                            <p class="text-info small fw-bold mb-3"><i class="fa-solid fa-briefcase me-1"></i> <?= htmlspecialchars($camp['brand_name']) ?></p>
                            
                            <p class="text-muted-custom small mb-4" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($camp['description']) ?>
                            </p>
                            
                            <div class="d-flex justify-content-end align-items-center small text-muted-custom mt-auto">
                                <span><i class="fa-solid fa-clock me-1"></i> <?= date('M d', strtotime($camp['deadline'])) ?></span>
                            </div>
                        </div>
                        <div class="p-3 border-top" style="border-color: var(--border-color) !important;">
                            <?php if ($camp['has_joined']): ?>
                                <a href="view.php?id=<?= $camp['id'] ?>" class="btn btn-outline-success w-100">You Joined - Submit Work</a>
                            <?php else: ?>
                                <a href="view.php?id=<?= $camp['id'] ?>" class="btn btn-brand w-100">View & Join</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if(empty($campaigns)): ?>
                    <div class="col-12 text-center py-5">
                        <p class="text-muted-custom">No active campaigns available at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
