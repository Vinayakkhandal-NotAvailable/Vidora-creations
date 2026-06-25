<?php
// admin/campaigns/create.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/require_admin.php';
require_once __DIR__ . '/../../services/AuditLogService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$db = Database::getConnection();

$title = $_POST['title'] ?? '';
$brand_name = $_POST['brand_name'] ?? '';
$platform = $_POST['platform'] ?? '';
$reward_amount = (float)($_POST['reward_amount'] ?? 0);
$deadline = $_POST['deadline'] ?? '';
$description = $_POST['description'] ?? '';
$adminId = $_SESSION['admin']['id'];

if ($title && $brand_name && $platform && $reward_amount > 0 && $deadline && $description) {
    $stmt = $db->prepare("
        INSERT INTO campaigns (title, description, brand_name, platform, reward_amount, deadline, created_by, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')
    ");
    
    if ($stmt->execute([$title, $description, $brand_name, $platform, $reward_amount, $deadline, $adminId])) {
        $campaignId = $db->lastInsertId();
        AuditLogService::log('admin', $adminId, 'create_campaign', 'campaign', $campaignId, null, ['title' => $title]);
    }
}

header('Location: index.php');
exit;
