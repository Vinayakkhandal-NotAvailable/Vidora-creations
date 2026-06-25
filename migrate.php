<?php
require 'config/database.php';
$db = Database::getConnection();
$db->exec('ALTER TABLE campaigns ADD COLUMN tutorial_link VARCHAR(500) DEFAULT NULL');
$db->exec('ALTER TABLE campaigns ADD COLUMN example_link VARCHAR(500) DEFAULT NULL');
echo 'Success';

