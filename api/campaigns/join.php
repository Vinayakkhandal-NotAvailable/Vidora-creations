<?php
// api/campaigns/join.php
require_once __DIR__ . '/../../middleware/require_creator.php';
require_once __DIR__ . '/../../config/database.php';
// require_once __DIR__ . '/../../middleware/csrf.php'; // Optional for now

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$campaignId = $_POST['campaign_id'] ?? null;
$userId = $_SESSION['creator']['id'];

if (!$campaignId) {
    echo json_encode(['success' => false, 'error' => 'Missing campaign ID']);
    exit;
}

$db = Database::getConnection();

try {
    $db->beginTransaction();

    // Check capacity atomically
    $stmt = $db->prepare("
        SELECT max_participants, current_participants 
        FROM campaigns 
        WHERE id = ? FOR UPDATE
    ");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();

    if (!$campaign) {
        throw new Exception("Campaign not found");
    }

    if ($campaign['max_participants'] !== null && $campaign['current_participants'] >= $campaign['max_participants']) {
        throw new Exception("Campaign is full");
    }

    // Insert participation
    $insertStmt = $db->prepare("
        INSERT INTO campaign_participations (campaign_id, user_id) 
        VALUES (?, ?)
    ");
    $insertStmt->execute([$campaignId, $userId]);

    // Increment count
    $updateStmt = $db->prepare("
        UPDATE campaigns 
        SET current_participants = current_participants + 1 
        WHERE id = ?
    ");
    $updateStmt->execute([$campaignId]);

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Successfully joined campaign']);

} catch (PDOException $e) {
    $db->rollBack();
    if ($e->getCode() == '23000') {
        echo json_encode(['success' => false, 'error' => 'You have already joined this campaign']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
