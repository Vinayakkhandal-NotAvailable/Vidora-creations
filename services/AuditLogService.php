<?php
// services/AuditLogService.php
require_once __DIR__ . '/../config/database.php';

class AuditLogService {
    public static function log($actorType, $actorId, $action, $entityType, $entityId, $oldValue = null, $newValue = null) {
        $db = Database::getConnection();
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $stmt = $db->prepare("
            INSERT INTO audit_logs 
            (actor_type, actor_id, action, entity_type, entity_id, old_value, new_value, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $actorType,
            $actorId,
            $action,
            $entityType,
            $entityId,
            $oldValue ? json_encode($oldValue) : null,
            $newValue ? json_encode($newValue) : null,
            $ip,
            $userAgent
        ]);
    }
}
