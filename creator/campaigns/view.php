<?php
// creator/campaigns/view.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_creator.php';

$campaignId = $_GET['id'] ?? null;
if (!$campaignId) {
    header('Location: index.php');
    exit;
}

$db = Database::getConnection();
$userId = $_SESSION['creator']['id'];

$stmt = $db->prepare("
    SELECT c.*, 
           (SELECT COUNT(*) FROM campaign_participations WHERE campaign_id = c.id) as current_participants,
           (SELECT id FROM campaign_participations WHERE campaign_id = c.id AND user_id = ?) as participation_id
    FROM campaigns c 
    WHERE c.id = ?
");
$stmt->execute([$userId, $campaignId]);
$campaign = $stmt->fetch();

if (!$campaign) {
    die("Campaign not found");
}

$pageTitle = $campaign['title'] . ' - Vidora';
include __DIR__ . '/../../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar-creator.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">Campaign Details</h4>
            <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
        </header>

        <main class="main-content">
            <div class="row">
                <div class="col-lg-8">
                    <div class="solid-card p-4 mb-4 animate-fade-up delay-1">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="bg-dark rounded-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fa-solid fa-briefcase fa-2x text-info"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold mb-1"><?= htmlspecialchars($campaign['title']) ?></h3>
                                <p class="text-info fw-bold mb-0"><?= htmlspecialchars($campaign['brand_name']) ?></p>
                            </div>
                        </div>

                        <?php if(!empty($campaign['tutorial_link']) || !empty($campaign['example_link'])): ?>
                            <div class="d-flex flex-wrap gap-3 mb-4">
                                <?php if(!empty($campaign['tutorial_link'])): ?>
                                    <a href="<?= htmlspecialchars($campaign['tutorial_link']) ?>" target="_blank" class="btn btn-danger"><i class="fa-brands fa-youtube me-2"></i> Watch Tutorial</a>
                                <?php endif; ?>
                                <?php if(!empty($campaign['example_link'])): ?>
                                    <a href="<?= htmlspecialchars($campaign['example_link']) ?>" target="_blank" class="btn btn-outline-info"><i class="fa-brands fa-google-drive me-2"></i> Example Video</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <h5 class="fw-bold border-bottom pb-2 mb-3 border-secondary">Description & Requirements</h5>
                        <div class="text-muted-custom mb-4" style="line-height: 1.7;">
                            <?= nl2br(htmlspecialchars($campaign['description'])) ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="solid-card p-4 mb-4 sticky-top animate-fade-up delay-2" style="top: 90px;">
                        <h4 class="text-success fw-bold text-center mb-4 text-gradient fs-1">₹<?= number_format($campaign['reward_amount'], 2) ?> / 100k views</h4>
                        
                        <ul class="list-unstyled mb-4">
                            <li class="d-flex justify-content-between mb-2">
                                <span class="text-muted-custom"><i class="fa-brands fa-<?= strtolower($campaign['platform']) ?> fa-fw me-1"></i> Platform:</span>
                                <span class="fw-bold"><?= htmlspecialchars($campaign['platform']) ?></span>
                            </li>
                            <li class="d-flex justify-content-between mb-2">
                                <span class="text-muted-custom"><i class="fa-solid fa-gauge fa-fw me-1"></i> Difficulty:</span>
                                <span class="fw-bold"><?= htmlspecialchars($campaign['difficulty']) ?></span>
                            </li>
                            <li class="d-flex justify-content-between">
                                <span class="text-muted-custom"><i class="fa-solid fa-clock fa-fw me-1"></i> Deadline:</span>
                                <span class="fw-bold"><?= date('M d, Y', strtotime($campaign['deadline'])) ?></span>
                            </li>
                        </ul>

                        <?php if ($campaign['participation_id']): ?>
                            <div class="alert alert-success bg-success text-white border-0 py-2 px-3 text-center mb-3">
                                <i class="fa-solid fa-circle-check"></i> You joined this campaign
                            </div>
                            <a href="/creator/submissions/index.php" class="btn btn-brand w-100">Submit Your Work</a>
                        <?php elseif ($campaign['max_participants'] && $campaign['current_participants'] >= $campaign['max_participants']): ?>
                            <button class="btn btn-secondary w-100" disabled>Campaign Full</button>
                        <?php else: ?>
                            <button id="joinBtn" class="btn btn-brand w-100" onclick="joinCampaign(<?= $campaign['id'] ?>)">Join Campaign</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
async function joinCampaign(id) {
    const btn = document.getElementById('joinBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Joining...';

    try {
        const formData = new FormData();
        formData.append('campaign_id', id);

        const res = await fetch('/api/campaigns/join.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if (data.success) {
            alert('Successfully joined!');
            window.location.reload();
        } else {
            alert(data.error || 'Failed to join');
            btn.disabled = false;
            btn.innerHTML = 'Join Campaign';
        }
    } catch (e) {
        alert('Network error');
        btn.disabled = false;
        btn.innerHTML = 'Join Campaign';
    }
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
