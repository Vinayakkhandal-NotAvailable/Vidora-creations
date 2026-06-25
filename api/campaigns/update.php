<?php
// api/campaigns/update.php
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
$title = $_POST['title'] ?? '';
$brand_name = $_POST['brand_name'] ?? '';
$platform = $_POST['platform'] ?? '';
$reward_amount = $_POST['reward_amount'] ?? 0;
$max_participants = $_POST['max_participants'] ?? null;
$deadline = $_POST['deadline'] ?? '';
$difficulty = $_POST['difficulty'] ?? 'Medium';
$description = $_POST['description'] ?? '';
$status = $_POST['status'] ?? 'Draft';

$tutorial_link = $_POST['tutorial_link'] ?? null;
if ($tutorial_link === '') $tutorial_link = null;

$example_link = $_POST['example_link'] ?? null;
if ($example_link === '') $example_link = null;

if (!$id || !$title || !$brand_name || !$platform || !$reward_amount || !$deadline || !$description) {
    echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
    exit;
}

if ($max_participants === '') {
    $max_participants = null; // Infinite
}

$adminId = $_SESSION['admin']['id'];
$db = Database::getConnection();

try {
    $stmt = $db->prepare("
        UPDATE campaigns 
        SET title = ?, brand_name = ?, platform = ?, reward_amount = ?, max_participants = ?, deadline = ?, difficulty = ?, description = ?, status = ?, tutorial_link = ?, example_link = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $title, $brand_name, $platform, $reward_amount, $max_participants,
        $deadline, $difficulty, $description, $status, $tutorial_link, $example_link, $id
    ]);

    AuditLogService::log('admin', $adminId, 'update_campaign', 'campaign', $id);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
