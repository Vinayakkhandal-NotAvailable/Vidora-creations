<?php
// api/campaigns/create.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_admin.php';
require_once __DIR__ . '/../../services/AuditLogService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$db = Database::getConnection();

$title = $_POST['title'] ?? '';
$brand_name = $_POST['brand_name'] ?? '';
$platform = $_POST['platform'] ?? '';
$reward_amount = (float)($_POST['reward_amount'] ?? 0);
$deadline = $_POST['deadline'] ?? '';
$description = $_POST['description'] ?? '';
$status = $_POST['status'] ?? 'Active';
$max_participants = $_POST['max_participants'] ?? null;
if ($max_participants === '') $max_participants = null;

$tutorial_link = $_POST['tutorial_link'] ?? null;
if ($tutorial_link === '') $tutorial_link = null;

$example_link = $_POST['example_link'] ?? null;
if ($example_link === '') $example_link = null;

$adminId = $_SESSION['admin']['id'];

if ($title && $brand_name && $platform && $reward_amount > 0 && $deadline && $description) {
    try {
        $stmt = $db->prepare("
            INSERT INTO campaigns (title, description, brand_name, platform, reward_amount, max_participants, deadline, created_by, status, tutorial_link, example_link) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$title, $description, $brand_name, $platform, $reward_amount, $max_participants, $deadline, $adminId, $status, $tutorial_link, $example_link]);
        $campaignId = $db->lastInsertId();
        AuditLogService::log('admin', $adminId, 'create_campaign', 'campaign', $campaignId, null, ['title' => $title]);
        
        echo json_encode(['success' => true]);
    } catch(Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
}
