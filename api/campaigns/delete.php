<?php
// api/campaigns/delete.php
require_once __DIR__ . '/../../middleware/require_admin.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/AuditLogService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$id = $_POST['campaign_id'] ?? null;
if (!$id) {
    echo json_encode(['success' => false, 'error' => 'Missing campaign ID']);
    exit;
}

$adminId = $_SESSION['admin']['id'];
$db = Database::getConnection();

try {
    // Soft delete
    $stmt = $db->prepare("UPDATE campaigns SET deleted_at = NOW(), status = 'Archived' WHERE id = ?");
    $stmt->execute([$id]);

    AuditLogService::log('admin', $adminId, 'delete_campaign', 'campaign', $id);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
