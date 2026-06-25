<?php
// services/PayoutService.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditLogService.php';

class PayoutService {

    public static function requestPayout($userId, $amount, $method, $details) {
        $db = Database::getConnection();
        
        try {
            $db->beginTransaction();

            // Use FOR UPDATE to lock the rows and prevent concurrent overlapping requests
            // First calculate the available balance securely
            $stmt = $db->prepare("
                SELECT SUM(amount) as available_balance 
                FROM wallet_transactions 
                WHERE user_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$userId]);
            $availableBalance = (float)$stmt->fetchColumn();

            if ($availableBalance < $amount) {
                throw new Exception("Insufficient available balance.");
            }

            // Create payout request
            $reqStmt = $db->prepare("
                INSERT INTO payout_requests (user_id, amount, method, destination_details, status)
                VALUES (?, ?, ?, ?, 'requested')
            ");
            $reqStmt->execute([$userId, $amount, $method, json_encode($details)]);
            $payoutId = $db->lastInsertId();

            // Deduct from wallet to reserve the balance
            $newBalance = $availableBalance - $amount;
            $txStmt = $db->prepare("
                INSERT INTO wallet_transactions 
                (user_id, type, amount, reference_type, reference_id, balance_after)
                VALUES (?, 'payout_debit', ?, 'payout_request', ?, ?)
            ");
            // amount is negative for debits
            $txStmt->execute([$userId, -$amount, $payoutId, $newBalance]);

            // Audit
            AuditLogService::log(
                'user', $userId, 
                'request_payout', 
                'payout_request', $payoutId, 
                null, 
                ['amount' => $amount, 'method' => $method]
            );

            $db->commit();
            return $payoutId;

        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
