<?php
// config/database.php

class Database {
    private static $connection = null;

    public static function getConnection() {
        if (self::$connection === null) {
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $db_name = getenv('DB_NAME') ?: 'vidora';
            $username = getenv('DB_USER') ?: 'root';
            $password = getenv('DB_PASS') ?: '';

            try {
                self::$connection = new PDO(
                    "mysql:host=" . $host . ";dbname=" . $db_name . ";charset=utf8mb4",
                    $username,
                    $password
                );
                self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::$connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); // Real prepared statements
            } catch(PDOException $exception) {
                // Return a generic error message, don't expose credentials
                echo "Database Connection Error: " . htmlspecialchars($exception->getMessage());
                exit;
            }
        }

        return self::$connection;
    }
}
