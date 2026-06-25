<?php
require 'config/database.php';
$db = Database::getConnection();

// Create a verified test user
$userPassword = password_hash('password123', PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO users (name, email, password_hash, email_verified_at) VALUES ('Test Creator', 'test@vidora.com', ?, NOW()) ON DUPLICATE KEY UPDATE password_hash = ?");
$stmt->execute([$userPassword, $userPassword]);

// Create an admin
$adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO admins (name, email, password_hash, role) VALUES ('Admin', 'admin@vidora.com', ?, 'super_admin') ON DUPLICATE KEY UPDATE password_hash = ?");
$stmt->execute([$adminPassword, $adminPassword]);

echo "Test users created successfully.\n";
