<?php
// services/NotificationService.php
require_once __DIR__ . '/../config/database.php';

class NotificationService {
    public static function createNotification($userId, $type, $payload) {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, type, payload)
            VALUES (?, ?, ?)
        ");
        
        $stmt->execute([$userId, $type, json_encode($payload)]);
    }
}
