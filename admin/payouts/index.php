<?php
// admin/payouts/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_admin.php';

$pageTitle = 'Process Payouts - Vidora Admin';
$db = Database::getConnection();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payout_id'], $_POST['action'])) {
    $payoutId = $_POST['payout_id'];
    $action = $_POST['action'];
    $status = $action === 'complete' ? 'completed' : 'failed';
    try {
        $db->beginTransaction();

        $stmt = $db->prepare("UPDATE payout_requests SET status = ?, processed_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $payoutId]);

        // If the payout fails, we must refund the user's wallet
        if ($status === 'failed') {
            // Get original payout amount and user
            $payoutStmt = $db->prepare("SELECT user_id, amount FROM payout_requests WHERE id = ?");
            $payoutStmt->execute([$payoutId]);
            $pData = $payoutStmt->fetch();
            
            if ($pData) {
                // Get current balance
                $balStmt = $db->prepare("SELECT SUM(amount) FROM wallet_transactions WHERE user_id = ? FOR UPDATE");
                $balStmt->execute([$pData['user_id']]);
                $currBalance = (float)$balStmt->fetchColumn();
                $newBalance = $currBalance + $pData['amount'];

                // Insert refund
                $refundStmt = $db->prepare("
                    INSERT INTO wallet_transactions (user_id, type, amount, reference_type, reference_id, balance_after)
                    VALUES (?, 'payout_refund', ?, 'payout_request', ?, ?)
                ");
                $refundStmt->execute([$pData['user_id'], $pData['amount'], $payoutId, $newBalance]);
            }
        }

        $db->commit();
    } catch(Exception $e) {
        $db->rollBack();
    }

    header("Location: index.php");
    exit;
}

// Fetch payouts
$stmt = $db->query("
    SELECT p.*, u.name as user_name, u.email as user_email
    FROM payout_requests p
    JOIN users u ON p.user_id = u.id
    ORDER BY FIELD(p.status, 'requested', 'completed', 'failed'), p.created_at DESC
");
$payouts = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="main-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar-admin.php'; ?>
    
    <div class="content-wrapper">
        <header class="topbar">
            <h4 class="mb-0 fw-bold">Process Payouts</h4>
        </header>

        <main class="main-content">
            <div class="solid-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 align-middle">
                        <thead class="bg-dark text-muted-custom">
                            <tr>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Creator</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Amount</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Method & Details</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Requested On</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0">Status</th>
                                <th class="py-3 px-4 fw-bold border-bottom-0 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($payouts as $p): ?>
                                <?php $details = json_decode($p['destination_details'], true); ?>
                            <tr>
                                <td class="py-3 px-4">
                                    <h6 class="mb-0 fw-bold text-white"><?= htmlspecialchars($p['user_name']) ?></h6>
                                    <small class="text-info"><?= htmlspecialchars($p['user_email']) ?></small>
                                </td>
                                <td class="py-3 px-4 fw-bold text-success">₹<?= number_format($p['amount'], 2) ?></td>
                                <td class="py-3 px-4">
                                    <span class="badge bg-secondary text-white rounded-pill px-2 py-1 mb-1" style="background: var(--gradient-brand) !important;">
                                        <?= htmlspecialchars($p['method']) ?>
                                    </span><br>
                                    <small class="text-white fw-bold d-block mt-1"><?= htmlspecialchars($details['account_name'] ?? 'Unknown Name') ?></small>
                                    <small class="text-muted-custom font-monospace"><?= htmlspecialchars($details['destination'] ?? 'N/A') ?></small>
                                </td>
                                <td class="py-3 px-4 text-muted-custom small"><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
                                <td class="py-3 px-4">
                                    <?php if($p['status'] == 'requested'): ?>
                                        <span class="badge bg-warning text-dark rounded-pill">Pending</span>
                                    <?php elseif($p['status'] == 'completed'): ?>
                                        <span class="badge bg-success rounded-pill">Completed</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger rounded-pill">Failed</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-end">
                                    <?php if($p['status'] == 'requested'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="payout_id" value="<?= $p['id'] ?>">
                                            <button type="submit" name="action" value="complete" class="btn btn-sm btn-success px-2 py-1" title="Mark as Paid"><i class="fa-solid fa-check"></i></button>
                                            <button type="submit" name="action" value="fail" class="btn btn-sm btn-danger px-2 py-1" title="Mark as Failed"><i class="fa-solid fa-xmark"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted-custom small"><i class="fa-solid fa-lock"></i> Processed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($payouts)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted-custom">No payout requests found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
