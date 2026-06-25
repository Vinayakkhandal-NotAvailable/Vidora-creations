<?php
// api/submissions/approve.php
require_once __DIR__ . '/../../middleware/require_admin.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/EarningsService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$submissionId = $_POST['submission_id'] ?? null;
$amount = (float)($_POST['amount'] ?? 0);
$adminId = $_SESSION['admin']['id'];

if (!$submissionId) {
    echo json_encode(['success' => false, 'error' => 'Missing submission ID']);
    exit;
}
if ($amount <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid credit amount. Please enter a positive amount based on views.']);
    exit;
}

$db = Database::getConnection();

try {
    $db->beginTransaction();

    // Lock the submission row to prevent race conditions
    $stmt = $db->prepare("
        SELECT s.status, cp.user_id 
        FROM submissions s
        JOIN campaign_participations cp ON s.campaign_participation_id = cp.id
        WHERE s.id = ? FOR UPDATE
    ");
    $stmt->execute([$submissionId]);
    $submission = $stmt->fetch();

    if (!$submission) {
        throw new Exception("Submission not found");
    }

    if ($submission['status'] === 'approved') {
        // Idempotent check
        $db->commit();
        echo json_encode(['success' => true, 'message' => 'Already approved']);
        exit;
    }

    // Update submission status
    $updateStmt = $db->prepare("
        UPDATE submissions 
        SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() 
        WHERE id = ?
    ");
    $updateStmt->execute([$adminId, $submissionId]);

    // Credit earnings using the dynamically provided amount
    $credited = EarningsService::creditEarning($submissionId, $submission['user_id'], $amount, $adminId);

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Submission approved and custom earnings credited']);

} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'error' => 'Database Error: ' . $e->getMessage()]);
}
