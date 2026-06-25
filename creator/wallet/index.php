<?php
// creator/wallet/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_creator.php';

$pageTitle = 'My Wallet - Vidora';
$db = Database::getConnection();
$userId = $_SESSION['creator']['id'];

// Fetch Wallet Stats
$stmt = $db->prepare("
    SELECT 
        SUM(CASE WHEN type = 'earning' THEN amount ELSE 0 END) as total_earned,
        SUM(amount) as current_balance,
        SUM(CASE WHEN type = 'payout_debit' THEN ABS(amount) ELSE 0 END) as total_withdrawn
    FROM wallet_transactions 
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$wallet = $stmt->fetch();
$availableBalance = (float)($wallet['current_balance'] ?? 0);

// Fetch Ledger
$stmt = $db->prepare("
    SELECT t.*, 
           CASE WHEN t.type = 'earning' THEN c.title ELSE NULL END as context_info
    FROM wallet_transactions t
    LEFT JOIN submissions s ON t.reference_type = 'submission' AND t.reference_id = s.id
    LEFT JOIN campaign_participations cp ON s.campaign_participation_id = cp.id
    LEFT JOIN campaigns c ON cp.campaign_id = c.id
    WHERE t.user_id = ?
    ORDER BY t.created_at DESC
");
$stmt->execute([$userId]);
$ledger = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar-creator.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">Wallet & Earnings</h4>
        </header>

        <main class="main-content">
            <!-- Balance Overview -->
            <div class="solid-card p-4 mb-5 border-0 position-relative overflow-hidden animate-fade-up delay-1" style="background: var(--bg-surface-glass); backdrop-filter: blur(10px);">
                <div class="position-absolute top-0 end-0 opacity-25 p-4" style="pointer-events: none;">
                    <svg width="200" height="200" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                        <path fill="var(--vidora-primary)" d="M44.7,-76.4C58.8,-69.2,71.8,-59.1,81.4,-46.3C91,-33.5,97.2,-18,96.6,-2.8C96,12.4,88.5,27.3,78.2,39.6C67.9,51.9,54.8,61.6,40.6,69.5C26.4,77.4,11.2,83.5,-3.6,89.5C-18.4,95.5,-32.8,101.4,-45.5,96.2C-58.2,91,-69.2,74.7,-78.6,58C-88,41.3,-95.8,24.2,-96.2,6.9C-96.6,-10.4,-89.6,-27.9,-79.8,-42.6C-70,-57.3,-57.4,-69.2,-43.3,-76.4C-29.2,-83.6,-13.6,-86.1,1.5,-88.6C16.6,-91.1,30.6,-83.6,44.7,-76.4Z" transform="translate(100 100)" />
                    </svg>
                </div>
                
                <div class="row position-relative z-1">
                    <div class="col-md-4 border-end border-secondary">
                        <p class="text-muted-custom fw-bold small text-uppercase mb-1">Available to Withdraw</p>
                        <h1 class="fw-bold text-white mb-0 display-4">₹<?= number_format($availableBalance, 2) ?></h1>
                        <button class="btn btn-brand mt-4" data-mdb-toggle="modal" data-mdb-target="#payoutModal" <?= $availableBalance < MIN_PAYOUT_AMOUNT ? 'disabled' : '' ?>>
                            Request Payout
                        </button>
                        <?php if($availableBalance < MIN_PAYOUT_AMOUNT): ?>
                            <p class="small text-danger mt-2 mb-0">Minimum payout is ₹<?= number_format(MIN_PAYOUT_AMOUNT, 2) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 px-md-4 border-end border-secondary">
                        <p class="text-muted-custom fw-bold small text-uppercase mb-1">Lifetime Earned</p>
                        <h2 class="fw-bold text-white mb-0">₹<?= number_format((float)($wallet['total_earned'] ?? 0), 2) ?></h2>
                    </div>
                    <div class="col-md-4 px-md-4">
                        <p class="text-muted-custom fw-bold small text-uppercase mb-1">Total Withdrawn</p>
                        <h2 class="fw-bold text-white mb-0">₹<?= number_format((float)($wallet['total_withdrawn'] ?? 0), 2) ?></h2>
                    </div>
                </div>
            </div>

            <!-- Transaction Ledger -->
            <h5 class="fw-bold mb-3 animate-fade-up delay-2">Transaction History</h5>
            <div class="solid-card p-0 overflow-hidden animate-fade-up delay-3">
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 align-middle">
                        <thead class="bg-dark text-muted-custom">
                            <tr>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Date</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Description</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0 text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($ledger as $tx): ?>
                            <tr>
                                <td class="py-3 px-4 text-muted-custom small"><?= date('M d, Y h:i A', strtotime($tx['created_at'])) ?></td>
                                <td class="py-3 px-4">
                                    <?php if($tx['type'] == 'earning'): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="bg-success bg-opacity-25 text-success rounded-circle p-2" style="width:32px; height:32px; display:flex; align-items:center; justify-content:center;"><i class="fa-solid fa-arrow-down"></i></div>
                                            <div>
                                                <div class="fw-bold text-white">Campaign Reward</div>
                                                <small class="text-muted-custom"><?= htmlspecialchars($tx['context_info']) ?></small>
                                            </div>
                                        </div>
                                    <?php elseif($tx['type'] == 'payout_debit'): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="bg-info bg-opacity-25 text-info rounded-circle p-2" style="width:32px; height:32px; display:flex; align-items:center; justify-content:center;"><i class="fa-solid fa-arrow-up"></i></div>
                                            <div class="fw-bold text-white">Payout Request</div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-end fw-bold <?= $tx['amount'] > 0 ? 'text-success' : 'text-white' ?>">
                                    <?= $tx['amount'] > 0 ? '+' : '' ?>₹<?= number_format($tx['amount'], 2) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($ledger)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-5 text-muted-custom">No transactions yet. Complete campaigns to earn!</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Payout Modal -->
<div class="modal fade" id="payoutModal" tabindex="-1" data-bs-theme="dark">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content solid-card border-0">
      <div class="modal-header border-secondary">
        <h5 class="modal-title fw-bold">Request Payout</h5>
        <button type="button" class="btn-close btn-close-white" data-mdb-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="payoutForm">
            <div class="alert alert-info bg-info bg-opacity-10 border-info text-info mb-4">
                Available to withdraw: <strong>₹<?= number_format($availableBalance, 2) ?></strong>
            </div>

            <div class="mb-3">
                <label class="form-label text-muted-custom small fw-bold">Amount to Withdraw (₹)</label>
                <input type="number" name="amount" id="payoutAmount" class="form-control form-control-custom text-white" step="0.01" value="<?= $availableBalance ?>">
            </div>

            <input type="hidden" name="method" value="UPI">

            <div class="mb-3">
                <label class="form-label text-muted-custom small fw-bold">Account Holder Name</label>
                <input type="text" name="account_name" class="form-control form-control-custom text-white" required placeholder="e.g. John Doe">
            </div>

            <div class="mb-4">
                <label class="form-label text-muted-custom small fw-bold">UPI ID</label>
                <input type="text" name="destination" class="form-control form-control-custom text-white" required placeholder="e.g. john@upi">
            </div>

            <button type="button" class="btn btn-brand w-100" id="payoutBtn">Submit Request</button>
        </form>
      </div>
    </div>
  </div>
</div>

<style>
.success-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem 1rem;
    animation: fadeIn 0.3s ease;
}
.checkmark-circle {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: rgba(var(--bs-success-rgb), 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
    animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.checkmark-circle i {
    font-size: 40px;
    color: var(--bs-success);
    animation: checkmark 0.4s 0.2s ease both;
}
@keyframes scaleIn {
    0% { transform: scale(0); }
    100% { transform: scale(1); }
}
@keyframes checkmark {
    0% { transform: scale(0); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {

    document.getElementById('payoutBtn').addEventListener('click', async (e) => {
        e.preventDefault();
        
        const form = document.getElementById('payoutForm');
        const btn = document.getElementById('payoutBtn');
        
        // Basic frontend validation
        const amount = document.getElementById('payoutAmount').value;
        const accountName = form.querySelector('input[name="account_name"]').value;
        const destination = form.querySelector('input[name="destination"]').value;
        
        if (!amount || !accountName || !destination) {
            alert("Please fill in all fields (Amount, Account Name, and UPI ID).");
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';

        try {
            const formData = new FormData(form);
            // Since we need an endpoint for payouts, I'll assume we will create /api/payouts/request.php
            const res = await fetch('/api/payouts/request.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            const data = await res.json();
            
            if (data.success) {
                const modalBody = document.querySelector('#payoutModal .modal-body');
                modalBody.innerHTML = `
                    <div class="success-state">
                        <div class="checkmark-circle">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <h4 class="text-white fw-bold mb-2">Request Submitted!</h4>
                        <p class="text-muted-custom mb-0 text-center">Your payout has been requested successfully.<br>Refreshing in a moment...</p>
                    </div>
                `;
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else {
                alert(data.error || 'Failed to request payout');
            }
        } catch (err) {
            alert('Network error');
        }
        btn.disabled = false;
        btn.innerHTML = 'Submit Request';
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
