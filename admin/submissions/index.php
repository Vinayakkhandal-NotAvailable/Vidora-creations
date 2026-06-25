<?php
// admin/submissions/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_admin.php';

$pageTitle = 'Moderation Queue - Vidora Admin';
$db = Database::getConnection();

// Fetch pending submissions
$stmt = $db->query("
    SELECT s.id, s.proof_type, s.proof_path_or_url, s.created_at, s.status,
           u.name as creator_name, c.title as campaign_title, c.platform, c.reward_amount
    FROM submissions s
    JOIN campaign_participations cp ON s.campaign_participation_id = cp.id
    JOIN users u ON cp.user_id = u.id
    JOIN campaigns c ON cp.campaign_id = c.id
    WHERE s.status = 'pending'
    ORDER BY s.created_at ASC
");
$pending = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar-admin.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">Moderation Queue</h4>
            <span class="badge bg-warning text-dark"><?= count($pending) ?> Pending</span>
        </header>

        <main class="main-content">
            <div class="row g-4">
                <?php foreach($pending as $sub): ?>
                <div class="col-12" id="sub-<?= $sub['id'] ?>">
                    <div class="solid-card p-4 d-flex flex-column flex-md-row align-items-md-center gap-4">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-secondary text-white rounded-pill px-2 py-1" style="background: var(--gradient-brand) !important;">
                                    <?= htmlspecialchars($sub['platform']) ?>
                                </span>
                                <h5 class="mb-0 fw-bold text-white"><?= htmlspecialchars($sub['campaign_title']) ?></h5>
                            </div>
                            <p class="text-muted-custom mb-1"><i class="fa-solid fa-user me-1"></i> <?= htmlspecialchars($sub['creator_name']) ?></p>
                            <p class="text-muted-custom small mb-0"><i class="fa-solid fa-clock me-1"></i> Submitted: <?= date('M d, Y H:i', strtotime($sub['created_at'])) ?></p>
                        </div>
                        
                        <div class="border-start border-secondary ps-4 text-center">
                            <p class="text-muted-custom small fw-bold mb-1 text-uppercase">Work</p>
                            <?php if($sub['proof_path_or_url']): ?>
                                <a href="<?= htmlspecialchars($sub['proof_path_or_url']) ?>" target="_blank" class="btn btn-outline-info btn-sm"><i class="fa-solid fa-play me-1"></i> View Video</a>
                            <?php else: ?>
                                <span class="text-danger small">No work provided</span>
                            <?php endif; ?>
                        </div>

                        <div class="border-start border-secondary ps-4 d-flex flex-column gap-2 text-center" style="min-width: 150px;">
                            <p class="text-muted-custom small fw-bold mb-0 text-uppercase">Base Reward</p>
                            <h5 class="text-success fw-bold m-0">₹<?= number_format($sub['reward_amount'], 2) ?><br><small class="text-muted-custom" style="font-size: 0.65rem;">/ 100k views</small></h5>
                            <div class="d-flex gap-2 mt-1">
                                <button class="btn btn-success flex-grow-1" onclick="moderate(<?= $sub['id'] ?>, 'approve')"><i class="fa-solid fa-check"></i></button>
                                <button class="btn btn-danger flex-grow-1" onclick="moderate(<?= $sub['id'] ?>, 'reject')"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if(empty($pending)): ?>
                <div class="col-12 text-center py-5">
                    <div class="solid-card p-5">
                        <i class="fa-solid fa-mug-hot fa-3x text-muted-custom mb-3 opacity-50"></i>
                        <h4 class="fw-bold">All caught up!</h4>
                        <p class="text-muted-custom">There are no submissions waiting for moderation.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
    async function moderate(id, action) {
        if(!confirm(`Are you sure you want to ${action} this submission?`)) return;
        
        const formData = new FormData();
        formData.append('submission_id', id);

        if(action === 'approve') {
            const amount = prompt("Enter the custom amount (₹) to credit to the user based on their video's views:");
            if(amount === null) return; // Cancelled
            if(amount === "" || isNaN(amount) || amount <= 0) {
                alert("Please enter a valid positive amount.");
                return;
            }
            formData.append('amount', amount);
        } else if(action === 'reject') {
            const reason = prompt("Enter rejection reason (optional):", "Work did not meet campaign requirements.");
            if(reason === null) return; // Cancelled
            formData.append('reason', reason);
        }
        
        let endpoint = action === 'approve' ? '/api/submissions/approve.php' : '/api/submissions/reject.php';

        const res = await fetch(endpoint, {
            method: 'POST',
            body: formData
        });
        
        let data;
        try {
            data = await res.json();
        } catch(e) {
            alert('Server returned an invalid response (not JSON). Please check server logs.');
            return;
        }
        
        if (data.success) {
            document.getElementById(`sub-${id}`).style.display = 'none';
            alert(`Submission ${action}d successfully!`);
        } else {
            alert(data.error || 'Failed to moderate');
        }
    }
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
