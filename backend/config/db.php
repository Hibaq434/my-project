<?php
/**
 * Database Configuration
 * MySQL connection settings for Eco Tracker application
 */

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'eco_tracker');
define('DB_USER', 'root');          // Change this for production
define('DB_PASS', '');              // Change this for production
define('DB_CHARSET', 'utf8mb4');

// Application configuration
define('BASE_URL', 'http://localhost/echo');
define('API_BASE_URL', BASE_URL . '/backend/api');

// Set timezone to match database or a specific region
date_default_timezone_set('Africa/Nairobi'); // Example: Match your local time if DB is in SYSTEM time

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed. Please check your configuration.");
        }
    }
    
    /**
     * Get singleton database instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Prevent cloning of the instance
     */
    private function __clone() {}
    
    /**
     * Prevent unserializing of the instance
     */
    public function __wakeup() {}
}

/**
 * Get database connection (convenience function)
 */
function getDB() {
    return Database::getInstance()->getConnection();
}
?>