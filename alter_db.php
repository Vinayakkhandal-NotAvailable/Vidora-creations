<?php
require_once __DIR__ . '/config/database.php';
try {
    $db = Database::getConnection();
    // Check if column exists first to avoid errors on multiple runs
    $stmt = $db->query("SHOW COLUMNS FROM `users` LIKE 'verification_code'");
    if (!$stmt->fetch()) {
        $db->exec("ALTER TABLE `users` ADD COLUMN `verification_code` VARCHAR(6) NULL AFTER `status`");
        echo "Column added successfully.";
    } else {
        echo "Column already exists.";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
