<?php
// api/submissions/reject.php
require_once __DIR__ . '/../../middleware/require_admin.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/AuditLogService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$submissionId = $_POST['submission_id'] ?? null;
$reason = $_POST['reason'] ?? 'Work did not meet campaign requirements.';
$adminId = $_SESSION['admin']['id'];

if (!$submissionId) {
    echo json_encode(['success' => false, 'error' => 'Missing submission ID']);
    exit;
}

$db = Database::getConnection();

try {
    $db->beginTransaction();

    $stmt = $db->prepare("SELECT status FROM submissions WHERE id = ? FOR UPDATE");
    $stmt->execute([$submissionId]);
    $submission = $stmt->fetch();

    if (!$submission) {
        throw new Exception("Submission not found");
    }

    if ($submission['status'] !== 'pending') {
        throw new Exception("Submission is not in a pending state");
    }

    // Update submission status to rejected
    $updateStmt = $db->prepare("
        UPDATE submissions 
        SET status = 'rejected', rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW() 
        WHERE id = ?
    ");
    $updateStmt->execute([$reason, $adminId, $submissionId]);

    AuditLogService::log('admin', $adminId, 'reject_submission', 'submission', $submissionId, null, ['reason' => $reason]);

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Submission rejected']);

} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
