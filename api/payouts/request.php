<?php
// api/payouts/request.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../middleware/require_creator.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/PayoutService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$amount = (float)($_POST['amount'] ?? 0);
$method = $_POST['method'] ?? '';
$destination = $_POST['destination'] ?? '';
$accountName = $_POST['account_name'] ?? '';
$userId = $_SESSION['creator']['id'];

if ($amount < MIN_PAYOUT_AMOUNT) {
    echo json_encode(['success' => false, 'error' => 'Amount is below minimum payout threshold']);
    exit;
}

if (!$method || !$destination || !$accountName) {
    echo json_encode(['success' => false, 'error' => 'Missing payout details']);
    exit;
}

try {
    $details = [
        'destination' => $destination,
        'account_name' => $accountName
    ];
    $payoutId = PayoutService::requestPayout($userId, $amount, $method, $details);
    
    echo json_encode(['success' => true, 'message' => 'Payout requested', 'payout_id' => $payoutId]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
