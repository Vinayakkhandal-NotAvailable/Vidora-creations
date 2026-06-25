<?php
// services/LevelingService.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditLogService.php';

class LevelingService {
    public static function addXp($userId, $amount, $reason, $referenceType = null, $referenceId = null) {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("
            INSERT INTO xp_events (user_id, amount, reason, reference_type, reference_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$userId, $amount, $reason, $referenceType, $referenceId]);
        
        // Optional: Trigger level up check here. For MVP, XP is just accumulated.
    }
}
