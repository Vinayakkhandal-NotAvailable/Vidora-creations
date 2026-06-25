<?php
// admin/campaigns/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_admin.php';

$pageTitle = 'Manage Campaigns - Vidora Admin';
$db = Database::getConnection();

// Fetch all campaigns (exclude archived)
$stmt = $db->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM campaign_participations WHERE campaign_id = c.id) as participants
    FROM campaigns c
    WHERE c.status != 'Archived' AND c.deleted_at IS NULL
    ORDER BY c.created_at DESC
");
$campaigns = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar-admin.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">Manage Campaigns</h4>
            <button class="btn btn-brand btn-sm" onclick="openCreateModal()"><i class="fa-solid fa-plus me-1"></i> New Campaign</button>
        </header>

        <main class="main-content">
            <div class="solid-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 align-middle">
                        <thead class="bg-dark text-muted-custom">
                            <tr>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Title & Brand</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Platform</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Reward</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Participants</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Status</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($campaigns as $c): ?>
                            <tr id="camp-<?= $c['id'] ?>">
                                <td class="py-3 px-4">
                                    <h6 class="mb-0 fw-bold text-white"><?= htmlspecialchars($c['title']) ?></h6>
                                    <small class="text-info"><?= htmlspecialchars($c['brand_name']) ?></small>
                                </td>
                                <td class="py-3 px-4"><?= htmlspecialchars($c['platform']) ?></td>
                                <td class="py-3 px-4 fw-bold text-success">₹<?= number_format($c['reward_amount'], 2) ?> / 100k views</td>
                                <td class="py-3 px-4"><?= $c['participants'] ?> / <?= $c['max_participants'] ?: '∞' ?></td>
                                <td class="py-3 px-4">
                                    <?php if($c['status'] == 'Active'): ?>
                                        <span class="badge bg-success rounded-pill">Active</span>
                                    <?php elseif($c['status'] == 'Draft'): ?>
                                        <span class="badge bg-secondary text-dark rounded-pill">Draft</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark rounded-pill"><?= htmlspecialchars($c['status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-end">
                                    <button class="btn btn-sm btn-link text-info" onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)"><i class="fa-solid fa-pen"></i></button>
                                    <button class="btn btn-sm btn-link text-danger" onclick="deleteCampaign(<?= $c['id'] ?>)"><i class="fa-solid fa-trash"></i></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($campaigns)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted-custom">No campaigns found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Edit/Create Modal -->
<div class="modal fade" id="campaignModal" tabindex="-1" data-bs-theme="dark">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content solid-card border-0">
      <div class="modal-header border-secondary">
        <h5 class="modal-title fw-bold" id="modalTitle">Campaign</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="campaignForm">
            <input type="hidden" name="campaign_id" id="camp_id">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-muted-custom small fw-bold">Title</label>
                    <input type="text" name="title" id="camp_title" class="form-control form-control-custom text-white" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-muted-custom small fw-bold">Brand Name</label>
                    <input type="text" name="brand_name" id="camp_brand" class="form-control form-control-custom text-white" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted-custom small fw-bold">Platform</label>
                    <select name="platform" id="camp_platform" class="form-select form-control-custom" required>
                        <option value="YouTube">YouTube</option>
                        <option value="Instagram">Instagram</option>
                        <option value="TikTok">TikTok</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted-custom small fw-bold">Reward Amount (₹)</label>
                    <input type="number" name="reward_amount" id="camp_reward" class="form-control form-control-custom text-white" step="0.01" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted-custom small fw-bold">Deadline</label>
                    <input type="date" name="deadline" id="camp_deadline" class="form-control form-control-custom text-white text-uppercase" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-muted-custom small fw-bold">Max Participants (Optional)</label>
                    <input type="number" name="max_participants" id="camp_max" class="form-control form-control-custom text-white">
                </div>
                <div class="col-md-6">
                    <label class="form-label text-muted-custom small fw-bold">Status</label>
                    <select name="status" id="camp_status" class="form-select form-control-custom" required>
                        <option value="Active">Active</option>
                        <option value="Draft">Draft</option>
                        <option value="Paused">Paused</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-muted-custom small fw-bold">Tutorial Video Link (Optional)</label>
                    <input type="url" name="tutorial_link" id="camp_tutorial" class="form-control form-control-custom text-white" placeholder="e.g. https://youtube.com/...">
                </div>
                <div class="col-md-6">
                    <label class="form-label text-muted-custom small fw-bold">Example Video Link (Optional)</label>
                    <input type="url" name="example_link" id="camp_example" class="form-control form-control-custom text-white" placeholder="e.g. https://drive.google.com/...">
                </div>
                <div class="col-12">
                    <label class="form-label text-muted-custom small fw-bold">Description & Rules</label>
                    <textarea name="description" id="camp_desc" class="form-control form-control-custom text-white" rows="4" required></textarea>
                </div>
                <div class="col-12 mt-4 text-end">
                    <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand" id="saveBtn">Save Campaign</button>
                </div>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
let modalInstance;
document.addEventListener('DOMContentLoaded', () => {
    modalInstance = new mdb.Modal(document.getElementById('campaignModal'));

    document.getElementById('campaignForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('camp_id').value;
        const endpoint = id ? '/api/campaigns/update.php' : '/api/campaigns/create.php';
        
        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                body: new FormData(e.target)
            });
            const data = await res.json();
            if(data.success) {
                window.location.reload();
            } else {
                alert(data.error || 'Failed to save campaign');
            }
        } catch(err) {
            alert('Server error saving campaign. Check logs.');
        }
    });
});

function openCreateModal() {
    document.getElementById('campaignForm').reset();
    document.getElementById('camp_id').value = '';
    document.getElementById('camp_tutorial').value = '';
    document.getElementById('camp_example').value = '';
    document.getElementById('modalTitle').innerText = 'New Campaign';
    modalInstance.show();
}

function openEditModal(c) {
    document.getElementById('camp_id').value = c.id;
    document.getElementById('camp_title').value = c.title;
    document.getElementById('camp_brand').value = c.brand_name;
    document.getElementById('camp_platform').value = c.platform;
    document.getElementById('camp_reward').value = c.reward_amount;
    document.getElementById('camp_deadline').value = c.deadline ? c.deadline.split(' ')[0] : '';
    document.getElementById('camp_max').value = c.max_participants || '';
    document.getElementById('camp_status').value = c.status;
    document.getElementById('camp_desc').value = c.description;
    document.getElementById('camp_tutorial').value = c.tutorial_link || '';
    document.getElementById('camp_example').value = c.example_link || '';
    
    document.getElementById('modalTitle').innerText = 'Edit Campaign';
    modalInstance.show();
}

async function deleteCampaign(id) {
    if(!confirm('Are you sure you want to archive this campaign?')) return;
    
    const fd = new FormData();
    fd.append('campaign_id', id);
    
    try {
        const res = await fetch('/api/campaigns/delete.php', { method: 'POST', body: fd });
        const data = await res.json();
        if(data.success) {
            document.getElementById('camp-' + id).style.display = 'none';
        } else {
            alert(data.error || 'Failed to delete');
        }
    } catch(e) {
        alert('Error communicating with server');
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
