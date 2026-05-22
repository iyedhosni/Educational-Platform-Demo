<?php
/**
 * Database Configuration
 * Educational Platform
 */

// Include ErrorLogger if available (needed for error logging)
if (file_exists(__DIR__ . '/../includes/lib/ErrorLogger.php')) {
    require_once __DIR__ . '/../includes/lib/ErrorLogger.php';
}

class Database {
    private $host;
    private $database;
    private $username;
    private $password;
    private $charset;
    private $pdo;
    
    public function __construct() {
        $this->host = defined('DB_HOST') ? DB_HOST : 'localhost';
        $this->database = defined('DB_NAME') ? DB_NAME : 'your_database_name';
        $this->username = defined('DB_USER') ? DB_USER : 'your_database_user';
        $this->password = defined('DB_PASS') ? DB_PASS : '';
        $this->charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';
        $this->connect();
    }
    
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->database};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
            
            // Set timezone to UTC for consistent datetime handling
            $this->pdo->exec("SET time_zone = '+00:00'");
        } catch (PDOException $e) {
            throw new PDOException($e->getMessage(), (int)$e->getCode());
        }
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            // Log to ErrorLogger instead of error_log
            if (class_exists('ErrorLogger')) {
                ErrorLogger::log([
                    'id' => uniqid('db_err_', true),
                    'type' => 'PDOException',
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                    'context' => [
                        'sql' => $sql,
                        'params' => $params,
                        'error_info' => $e->errorInfo ?? null,
                    ],
                    'user_id' => $_SESSION['user_id'] ?? null,
                    'url' => $_SERVER['REQUEST_URI'] ?? null,
                    'method' => $_SERVER['REQUEST_METHOD'] ?? null,
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
            } else {
                // Fallback to error_log if ErrorLogger not available
                error_log("Database Query Error: " . $e->getMessage());
                error_log("SQL: " . $sql);
                error_log("Params: " . print_r($params, true));
                error_log("Error Info: " . print_r($e->errorInfo, true));
            }
            throw $e;
        }
    }
    
    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }
    
    public function fetchOne($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }
    
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
    
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    public function commit() {
        return $this->pdo->commit();
    }
    
    public function rollback() {
        return $this->pdo->rollback();
    }
}
?>
