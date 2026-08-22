<?php
// =============================================
// DATABASE CONNECTION CLASS - WITH AUTO-CREATION
// =============================================

class Database {
    private static $instance = null;
    private $connection;
    private $stmt;
    private $connected = false;
    private $lastError = null;

    private function __construct() {
        try {
            // First, try to connect without specifying the database
            // This allows us to create the database if it doesn't exist
            $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET . ";port=3306";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ];
            
            // Connect without database
            $tempConnection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Check if database exists
            $stmt = $tempConnection->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
            $dbExists = $stmt->fetch();
            
            if (!$dbExists) {
                // Database doesn't exist - create it
                error_log("Database '" . DB_NAME . "' doesn't exist. Creating it...");
                
                // Create the database
                $createSql = "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` 
                              CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
                $tempConnection->exec($createSql);
                
                error_log("Database '" . DB_NAME . "' created successfully");
                
                // Select the database
                $tempConnection->exec("USE `" . DB_NAME . "`");
                
                // Create the tables
                $this->createTables($tempConnection);
            } else {
                // Database exists, just select it
                $tempConnection->exec("USE `" . DB_NAME . "`");
                error_log("Using existing database: " . DB_NAME);
            }
            
            // Now store the connection
            $this->connection = $tempConnection;
            $this->connected = true;
            
            error_log("Database connected successfully: " . DB_NAME);
            
        } catch (PDOException $e) {
            $this->connected = false;
            $this->lastError = $e->getMessage();
            error_log("Database connection failed: " . $e->getMessage());
            error_log("DSN: " . $dsn);
            error_log("User: " . DB_USER);
            error_log("Database: " . DB_NAME);
            throw new Exception('Database connection failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Create all necessary tables
     */
    private function createTables($connection) {
        error_log("Creating database tables...");
        
        $tables = [
            // Areas table
            "CREATE TABLE IF NOT EXISTS areas (
                area_id INT AUTO_INCREMENT PRIMARY KEY,
                area_name VARCHAR(100) NOT NULL UNIQUE,
                ward_number VARCHAR(20),
                collection_days JSON,
                collection_frequency ENUM('daily', 'weekly', 'bi-weekly', 'monthly') DEFAULT 'weekly',
                latitude DECIMAL(10, 8),
                longitude DECIMAL(11, 8),
                route_notes TEXT,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_area_name (area_name),
                INDEX idx_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            
            // Users table
            "CREATE TABLE IF NOT EXISTS users (
                user_id INT AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(100) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                phone_number VARCHAR(20) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                area_id INT,
                notification_preferences JSON DEFAULT '{\"sms\": true, \"email\": true, \"in_app\": true}',
                role ENUM('user', 'admin', 'super_admin') DEFAULT 'user',
                is_verified BOOLEAN DEFAULT FALSE,
                is_active BOOLEAN DEFAULT TRUE,
                last_login TIMESTAMP NULL,
                verification_token VARCHAR(255) NULL,
                reset_token VARCHAR(255) NULL,
                reset_token_expiry TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (area_id) REFERENCES areas(area_id) ON DELETE SET NULL,
                INDEX idx_email (email),
                INDEX idx_phone (phone_number),
                INDEX idx_area (area_id),
                INDEX idx_role (role),
                INDEX idx_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            
            // Notifications table
            "CREATE TABLE IF NOT EXISTS notifications (
                notification_id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                type ENUM('schedule_update', 'emergency', 'general', 'recycling_tip', 'event', 'alert') DEFAULT 'general',
                priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
                target_area_id INT NULL,
                target_roles JSON NULL,
                scheduled_for TIMESTAMP NULL,
                sent_at TIMESTAMP NULL,
                expires_at TIMESTAMP NULL,
                created_by INT NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                status ENUM('draft', 'scheduled', 'sent', 'failed', 'cancelled') DEFAULT 'draft',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (target_area_id) REFERENCES areas(area_id) ON DELETE SET NULL,
                FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE CASCADE,
                INDEX idx_target_area (target_area_id),
                INDEX idx_status (status),
                INDEX idx_scheduled (scheduled_for),
                INDEX idx_type (type),
                INDEX idx_priority (priority)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            
            // Notification delivery table
            "CREATE TABLE IF NOT EXISTS notification_delivery (
                delivery_id INT AUTO_INCREMENT PRIMARY KEY,
                notification_id INT NOT NULL,
                user_id INT NOT NULL,
                delivery_method ENUM('sms', 'email', 'in_app', 'push') NOT NULL,
                status ENUM('pending', 'sent', 'failed', 'bounced', 'read') DEFAULT 'pending',
                sent_at TIMESTAMP NULL,
                read_at TIMESTAMP NULL,
                error_message TEXT NULL,
                retry_count INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (notification_id) REFERENCES notifications(notification_id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                UNIQUE KEY unique_delivery (notification_id, user_id, delivery_method),
                INDEX idx_status (status),
                INDEX idx_user (user_id),
                INDEX idx_notification (notification_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            
            // User reports table
            "CREATE TABLE IF NOT EXISTS user_reports (
                report_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                area_id INT,
                report_type ENUM('missed_collection', 'illegal_dumping', 'overflowing_bins', 
                                 'service_complaint', 'suggestion', 'other') NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT NOT NULL,
                latitude DECIMAL(10, 8) NULL,
                longitude DECIMAL(11, 8) NULL,
                photo_path VARCHAR(500) NULL,
                status ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
                admin_notes TEXT NULL,
                resolved_by INT NULL,
                resolved_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                FOREIGN KEY (area_id) REFERENCES areas(area_id) ON DELETE SET NULL,
                FOREIGN KEY (resolved_by) REFERENCES users(user_id) ON DELETE SET NULL,
                INDEX idx_status (status),
                INDEX idx_user (user_id),
                INDEX idx_area (area_id),
                INDEX idx_type (report_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            
            // Collection schedule table
            "CREATE TABLE IF NOT EXISTS collection_schedule (
                schedule_id INT AUTO_INCREMENT PRIMARY KEY,
                area_id INT NOT NULL,
                day_of_week TINYINT NOT NULL,
                collection_time TIME NOT NULL,
                waste_type ENUM('general', 'recyclable', 'organic', 'bulky', 'electronic') DEFAULT 'general',
                route_notes TEXT,
                is_active BOOLEAN DEFAULT TRUE,
                created_by INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (area_id) REFERENCES areas(area_id) ON DELETE CASCADE,
                FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE CASCADE,
                UNIQUE KEY unique_schedule (area_id, day_of_week, waste_type),
                INDEX idx_area (area_id),
                INDEX idx_day (day_of_week)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            
            // System logs table
            "CREATE TABLE IF NOT EXISTS system_logs (
                log_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NULL,
                action VARCHAR(100) NOT NULL,
                entity_type VARCHAR(50) NOT NULL,
                entity_id INT NULL,
                details JSON NULL,
                ip_address VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user (user_id),
                INDEX idx_action (action),
                INDEX idx_entity (entity_type, entity_id),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            
            // Feedback table
            "CREATE TABLE IF NOT EXISTS feedback (
                feedback_id INT AUTO_INCREMENT PRIMARY KEY,
                notification_id INT NOT NULL,
                user_id INT NOT NULL,
                rating TINYINT CHECK (rating >= 1 AND rating <= 5),
                comment TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (notification_id) REFERENCES notifications(notification_id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                UNIQUE KEY unique_feedback (notification_id, user_id),
                INDEX idx_notification (notification_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            
            // User sessions table
            "CREATE TABLE IF NOT EXISTS user_sessions (
                session_id VARCHAR(255) PRIMARY KEY,
                user_id INT NOT NULL,
                ip_address VARCHAR(45),
                user_agent VARCHAR(255),
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                INDEX idx_expires (expires_at),
                INDEX idx_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ];
        
        foreach ($tables as $sql) {
            try {
                $connection->exec($sql);
                error_log("Table created successfully");
            } catch (PDOException $e) {
                error_log("Error creating table: " . $e->getMessage());
                // Continue with other tables
            }
        }
        
        // Insert default areas if they don't exist
        $stmt = $connection->query("SELECT COUNT(*) as count FROM areas");
        $areaCount = $stmt->fetch();
        
        if ($areaCount['count'] == 0) {
            error_log("Inserting default areas...");
            $defaultAreas = [
                ['Chelston', 'Ward 1', 'weekly'],
                ['Kabwata', 'Ward 2', 'weekly'],
                ['Roma', 'Ward 3', 'weekly'],
                ['Olympia', 'Ward 4', 'bi-weekly'],
                ['Woodlands', 'Ward 5', 'weekly'],
                ['Northmead', 'Ward 6', 'weekly'],
                ['Avondale', 'Ward 7', 'weekly'],
                ['Lilayi', 'Ward 8', 'bi-weekly']
            ];
            
            foreach ($defaultAreas as $area) {
                $stmt = $connection->prepare(
                    "INSERT INTO areas (area_name, ward_number, collection_frequency, is_active) 
                     VALUES (?, ?, ?, 1)"
                );
                $stmt->execute($area);
            }
            error_log("Default areas inserted");
        }
        
        // Create default admin user if it doesn't exist
        $stmt = $connection->query("SELECT COUNT(*) as count FROM users WHERE role = 'super_admin'");
        $adminCount = $stmt->fetch();
        
        if ($adminCount['count'] == 0) {
            error_log("Creating default admin user...");
            $hashedPassword = password_hash('Admin@123', PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $connection->prepare(
                "INSERT INTO users (full_name, email, phone_number, password_hash, role, is_verified, is_active) 
                 VALUES (?, ?, ?, ?, 'super_admin', 1, 1)"
            );
            $stmt->execute([
                'System Admin',
                'admin@wastemanagement.lusaka',
                '+260970000001',
                $hashedPassword
            ]);
            error_log("Default admin user created");
        }
        
        error_log("Database initialization complete");
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    public function isConnected() {
        return $this->connected;
    }

    public function getLastError() {
        return $this->lastError;
    }

    public function prepare($sql) {
        if (!$this->connected) {
            error_log("Attempting to prepare statement on disconnected database");
            return false;
        }
        return $this->connection->prepare($sql);
    }

    public function query($sql, $params = []) {
        try {
            if (!$this->connected) {
                error_log("Attempting to query on disconnected database");
                return false;
            }
            
            $this->stmt = $this->connection->prepare($sql);
            $this->stmt->execute($params);
            return $this->stmt;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            error_log("Query error: " . $e->getMessage());
            error_log("SQL: " . $sql);
            error_log("Params: " . print_r($params, true));
            return false;
        }
    }

    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetch() : false;
    }

    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetchAll() : [];
    }

    public function insert($table, $data) {
        try {
            if (!$this->connected) {
                error_log("Attempting to insert on disconnected database");
                return false;
            }
            
            // Escape table name with backticks if it contains special characters
            $table = $this->escapeIdentifier($table);
            
            $fields = array_keys($data);
            $placeholders = ':' . implode(', :', $fields);
            
            $sql = "INSERT INTO {$table} (" . implode(', ', $fields) . 
                   ") VALUES (" . $placeholders . ")";
            
            error_log("Insert SQL: " . $sql);
            error_log("Insert Data: " . print_r($data, true));
            
            $this->stmt = $this->connection->prepare($sql);
            foreach ($data as $key => $value) {
                $this->stmt->bindValue(":{$key}", $value);
            }
            
            $this->stmt->execute();
            $lastId = $this->connection->lastInsertId();
            error_log("Insert successful. Last ID: " . $lastId);
            return $lastId;
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            error_log("Insert error: " . $e->getMessage());
            error_log("SQL: " . $sql);
            error_log("Data: " . print_r($data, true));
            return false;
        }
    }

    public function update($table, $data, $where, $whereParams = []) {
        try {
            $table = $this->escapeIdentifier($table);
            
            $set = [];
            foreach ($data as $key => $value) {
                $set[] = "{$key} = :{$key}";
            }
            
            $sql = "UPDATE {$table} SET " . implode(', ', $set) . " WHERE {$where}";
            
            $this->stmt = $this->connection->prepare($sql);
            foreach ($data as $key => $value) {
                $this->stmt->bindValue(":{$key}", $value);
            }
            foreach ($whereParams as $key => $value) {
                $this->stmt->bindValue(":where_{$key}", $value);
            }
            
            return $this->stmt->execute();
            
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            error_log("Update error: " . $e->getMessage());
            return false;
        }
    }

    public function delete($table, $where, $params = []) {
        try {
            $table = $this->escapeIdentifier($table);
            
            $sql = "DELETE FROM {$table} WHERE {$where}";
            $this->stmt = $this->connection->prepare($sql);
            return $this->stmt->execute($params);
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            error_log("Delete error: " . $e->getMessage());
            return false;
        }
    }

    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }

    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }

    public function commit() {
        return $this->connection->commit();
    }

    public function rollback() {
        return $this->connection->rollback();
    }

    public function testConnection() {
        try {
            $result = $this->fetch("SELECT 1 as test");
            return $result !== false && isset($result['test']) && $result['test'] == 1;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Escape an identifier (table or column name) with backticks
     * if it contains special characters
     */
    private function escapeIdentifier($identifier) {
        // If it already has backticks, return as is
        if (strpos($identifier, '`') !== false) {
            return $identifier;
        }
        
        // If it contains special characters, wrap with backticks
        if (preg_match('/[^a-zA-Z0-9_]/', $identifier)) {
            return '`' . str_replace('`', '``', $identifier) . '`';
        }
        
        return $identifier;
    }

    private function __clone() {}
    public function __wakeup() {}
}

// Helper function for quick database access
function db() {
    return Database::getInstance();
}