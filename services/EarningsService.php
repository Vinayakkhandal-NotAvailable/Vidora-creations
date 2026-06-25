<?php
// services/EarningsService.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditLogService.php';

class EarningsService {
    
    /**
     * Idempotent method to credit an earning based on an approved submission.
     */
    public static function creditEarning($submissionId, $userId, $amount, $adminId) {
        $db = Database::getConnection();
        
        try {
            // Calculate new balance
            $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as current_balance FROM wallet_transactions WHERE user_id = ? FOR UPDATE");
            $stmt->execute([$userId]);
            $currentBalance = (float)$stmt->fetchColumn();
            
            $newBalance = $currentBalance + $amount;

            $insertStmt = $db->prepare("
                INSERT INTO wallet_transactions 
                (user_id, type, amount, reference_type, reference_id, balance_after)
                VALUES (?, 'earning', ?, 'submission', ?, ?)
            ");
            
            $insertStmt->execute([$userId, $amount, $submissionId, $newBalance]);

            // Audit logging
            AuditLogService::log(
                'admin', $adminId, 
                'credit_earning', 
                'submission', $submissionId, 
                null, 
                ['amount' => $amount, 'new_balance' => $newBalance]
            );

            return true;
            
        } catch (PDOException $e) {
            // Code 23000 is integrity constraint violation (e.g., duplicate key)
            if ($e->getCode() == '23000') {
                return false; // Already credited
            }
            throw $e;
        }
    }
}
