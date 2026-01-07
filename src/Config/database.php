<?php
require_once __DIR__ . '/bootstrap.php';

class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        $this->conn = new mysqli(
            $_ENV['DB_HOST'],
            $_ENV['DB_USER'],
            $_ENV['DB_PASS'],
            $_ENV['DB_NAME']
        );
        
        if ($this->conn->connect_errno) {
            error_log("Database connection failed: " . $this->conn->connect_error);
            die("Unable to connect to database. Please try again later.");
        }
        
        $this->conn->set_charset($_ENV['DB_CHARSET']);
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
}

// For backward compatibility
$conn = Database::getInstance()->getConnection();