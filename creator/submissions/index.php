<?php
// creator/submissions/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_creator.php';

$pageTitle = 'My Submissions - Vidora';
$db = Database::getConnection();
$userId = $_SESSION['creator']['id'];

// Fetch participations and their LATEST submission
$stmt = $db->prepare("
    SELECT cp.id as participation_id, c.title, c.platform, c.reward_amount,
           s.id as submission_id, s.status, s.rejection_reason, s.created_at
    FROM campaign_participations cp
    JOIN campaigns c ON cp.campaign_id = c.id
    LEFT JOIN (
        SELECT id, campaign_participation_id, status, rejection_reason, created_at,
               ROW_NUMBER() OVER(PARTITION BY campaign_participation_id ORDER BY created_at DESC) as rn
        FROM submissions
    ) s ON cp.id = s.campaign_participation_id AND s.rn = 1
    WHERE cp.user_id = ?
    ORDER BY cp.joined_at DESC
");
$stmt->execute([$userId]);
$records = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar-creator.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">My Submissions</h4>
        </header>

        <main class="main-content">
            <div class="solid-card p-0 overflow-hidden animate-fade-up delay-1">
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 align-middle">
                        <thead class="bg-dark text-muted-custom">
                            <tr>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Campaign</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Reward</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Latest Status</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $delay = 2; foreach($records as $row): ?>
                                <?php
                                $canSubmit = false;
                                $timerText = "";
                                if (!$row['submission_id']) {
                                    $canSubmit = true;
                                } else {
                                    $minutesSince = (time() - strtotime($row['created_at'])) / 60;
                                    if ($minutesSince >= 30) {
                                        $canSubmit = true;
                                    } else {
                                        $remaining = ceil(30 - $minutesSince);
                                        $timerText = "Wait $remaining min(s)";
                                    }
                                }
                                ?>
                            <tr class="animate-fade-up delay-<?= $delay > 5 ? 5 : $delay++ ?>">
                                <td class="py-3 px-4">
                                    <h6 class="mb-0 fw-bold text-white"><?= htmlspecialchars($row['title']) ?></h6>
                                    <small class="text-muted-custom"><?= htmlspecialchars($row['platform']) ?></small>
                                </td>
                                <td class="py-3 px-4 fw-bold text-success">₹<?= number_format($row['reward_amount'], 2) ?> / 100k views</td>
                                <td class="py-3 px-4">
                                    <?php if(!$row['submission_id']): ?>
                                        <span class="badge bg-secondary text-dark rounded-pill">Pending Work</span>
                                    <?php elseif($row['status'] == 'approved'): ?>
                                        <span class="badge bg-success rounded-pill">Approved</span>
                                    <?php elseif($row['status'] == 'rejected'): ?>
                                        <span class="badge bg-danger rounded-pill" title="<?= htmlspecialchars($row['rejection_reason']) ?>">Rejected</span>
                                        <br><small class="text-muted-custom">Resubmit allowed after cooldown</small>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark rounded-pill">Under Review</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-end">
                                    <?php if($canSubmit): ?>
                                        <button class="btn btn-sm btn-brand submit-btn" data-pid="<?= $row['participation_id'] ?>">Submit Work</button>
                                    <?php elseif($timerText): ?>
                                        <span class="text-warning small fw-bold"><i class="fa-solid fa-clock"></i> <?= $timerText ?></span>
                                    <?php elseif($row['status'] == 'approved'): ?>
                                        <span class="text-muted-custom small"><i class="fa-solid fa-lock"></i> Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($records)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted-custom">You haven't joined any campaigns yet.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Submit Modal -->
<div class="modal fade" id="submitModal" tabindex="-1" data-bs-theme="dark">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content solid-card border-0">
      <div class="modal-header border-secondary">
        <h5 class="modal-title fw-bold">Submit Your Work</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="submitForm" enctype="multipart/form-data">
            <input type="hidden" name="participation_id" id="modalPid">
            <input type="hidden" name="proof_type" value="video">
            
            <div class="mb-4" id="fileGroup">
                <label class="form-label text-muted-custom small fw-bold">Upload Video (MP4 only)</label>
                <input type="file" name="file" class="form-control form-control-custom bg-dark text-white" accept="video/mp4" required>
            </div>

            <button type="submit" class="btn btn-brand w-100" id="submitBtn">Send for Review</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const submitModal = new mdb.Modal(document.getElementById('submitModal'));
    
    document.querySelectorAll('.submit-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.getElementById('modalPid').value = e.target.dataset.pid;
            submitModal.show();
        });
    });

    const fileInput = document.querySelector('input[type="file"]');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            
            const video = document.createElement('video');
            video.preload = 'metadata';

            video.onloadedmetadata = function() {
                window.URL.revokeObjectURL(video.src);
                if (video.duration > 3600) {
                    alert('Video is longer than 1 hour. Please upload a shorter video.');
                    fileInput.value = ''; // clear
                }
            }
            video.src = URL.createObjectURL(file);
        });
    }

    document.getElementById('submitForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.innerHTML = 'Uploading...';

        try {
            const formData = new FormData(e.target);
            const res = await fetch('/api/submissions/create.php', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if (data.success) {
                alert('Submission successful!');
                window.location.reload();
            } else {
                alert(data.error || 'Failed to submit work');
            }
        } catch (err) {
            alert('Network error');
        }
        btn.disabled = false;
        btn.innerHTML = 'Send for Review';
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
