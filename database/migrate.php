<?php
// database/migrate.php

require_once __DIR__ . '/../config/database.php';

try {
    $db = Database::getConnection();
    
    // Read database.sql
    $sqlFile = __DIR__ . '/../database.sql';
    if (!file_exists($sqlFile)) {
        die("SQL file not found!\n");
    }
    $sql = file_get_contents($sqlFile);
    
    // Execute SQL queries
    echo "Running database migrations...\n";
    $db->exec($sql);
    echo "Database migrated and seeded successfully.\n";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
