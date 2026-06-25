<?php
// api/submissions/create.php
require_once __DIR__ . '/../../middleware/require_creator.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/AuditLogService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$participationId = $_POST['participation_id'] ?? null;
$proofType = $_POST['proof_type'] ?? '';
$userId = $_SESSION['creator']['id'];

if (!$participationId || $proofType !== 'video') {
    echo json_encode(['success' => false, 'error' => 'Invalid submission details. Only video is allowed.']);
    exit;
}

$db = Database::getConnection();

// Validate participation belongs to user
$stmt = $db->prepare("SELECT id FROM campaign_participations WHERE id = ? AND user_id = ?");
$stmt->execute([$participationId, $userId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Enforce 30 minute cooldown
$stmt = $db->prepare("
    SELECT created_at 
    FROM submissions 
    WHERE campaign_participation_id = ? 
    ORDER BY created_at DESC LIMIT 1
");
$stmt->execute([$participationId]);
$lastSubmission = $stmt->fetch();
if ($lastSubmission) {
    $minutesSince = (time() - strtotime($lastSubmission['created_at'])) / 60;
    if ($minutesSince < 30) {
        echo json_encode(['success' => false, 'error' => 'You must wait 30 minutes between submissions for the same campaign.']);
        exit;
    }
}

// Handle MP4 File Upload
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'Video file is required']);
    exit;
}

$fileInfo = mime_content_type($_FILES['file']['tmp_name']);
$extension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

if ($fileInfo !== 'video/mp4' || $extension !== 'mp4') {
    echo json_encode(['success' => false, 'error' => 'Only MP4 video format is supported.']);
    exit;
}

$uploadDir = __DIR__ . '/../../uploads/videos/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$fileName = uniqid('vid_') . '.mp4';
$destination = $uploadDir . $fileName;

if (move_uploaded_file($_FILES['file']['tmp_name'], $destination)) {
    $pathOrUrl = '/uploads/videos/' . $fileName;
    
    $stmt = $db->prepare("
        INSERT INTO submissions (campaign_participation_id, proof_type, proof_path_or_url, status) 
        VALUES (?, 'video', ?, 'pending')
    ");
    
    if ($stmt->execute([$participationId, $pathOrUrl])) {
        $subId = $db->lastInsertId();
        AuditLogService::log('user', $userId, 'submit_work', 'submission', $subId);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to save uploaded video']);
}
