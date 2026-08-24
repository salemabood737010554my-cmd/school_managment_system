<?php
/**
 * School Management System - Database Configuration
 * Secure database connection with error handling
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'school_management_db');
define('DB_CHARSET', 'utf8mb4');

// Create connection with error handling
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Try to select the database, if it doesn't exist, create it
    try {
        $pdo->exec("USE " . DB_NAME);
    } catch (PDOException $e) {
        // Database doesn't exist, create it
        $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE " . DB_NAME);
        
        // Load and execute schema
        $schema_file = __DIR__ . '/../db/schema.sql';
        if (file_exists($schema_file)) {
            $sql = file_get_contents($schema_file);
            $pdo->exec($sql);
        }
        
        // Initialize default roles and admin user
        initializeDefaultData();
    }
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

// Ensure default data is initialized on every connection
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM roles");
    $result = $stmt->fetch();
    if ($result['count'] == 0) {
        initializeDefaultData();
    }
} catch (Exception $e) {
    // Silently fail if tables don't exist yet
}

/**
 * Execute a prepared statement
 */
function executeQuery($query, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Database Error: " . $e->getMessage());
        return null;
    }
}

/**
 * Fetch all results
 */
function fetchAll($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt ? $stmt->fetchAll() : [];
}

/**
 * Fetch single result
 */
function fetchOne($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt ? $stmt->fetch() : null;
}

/**
 * Get last insert ID
 */
function getLastInsertId() {
    global $pdo;
    return $pdo->lastInsertId();
}

/**
 * Get affected rows count
 */
function getAffectedRows($stmt) {
    return $stmt ? $stmt->rowCount() : 0;
}

/**
 * Initialize default roles and admin user
 */
function initializeDefaultData() {
    global $pdo;
    try {
        // Check if roles already exist
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM roles");
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            // Insert default roles
            $roles = [
                ['name' => 'مدير', 'description' => 'مدير النظام'],
                ['name' => 'معلم', 'description' => 'معلم في المدرسة'],
                ['name' => 'موظف', 'description' => 'موظف إداري'],
                ['name' => 'ولي أمر', 'description' => 'ولي أمر الطالب']
            ];
            
            $roleQuery = "INSERT INTO roles (name, description) VALUES (?, ?)";
            foreach ($roles as $role) {
                $stmt = $pdo->prepare($roleQuery);
                $stmt->execute([$role['name'], $role['description']]);
            }
            
            // Get admin role ID
            $stmt = $pdo->query("SELECT id FROM roles WHERE name = 'مدير' LIMIT 1");
            $adminRole = $stmt->fetch();
            $adminRoleId = $adminRole['id'] ?? 1;
            
            // Check if admin user already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE username = ?");
            $stmt->execute(['admin']);
            $userCheck = $stmt->fetch();
            
            if ($userCheck['count'] == 0) {
                // Insert default admin user
                $adminPassword = password_hash('admin123', PASSWORD_BCRYPT);
                $userQuery = "INSERT INTO users (username, email, password_hash, full_name, role_id, is_active) 
                              VALUES (?, ?, ?, ?, ?, 1)";
                $stmt = $pdo->prepare($userQuery);
                $stmt->execute([
                    'admin',
                    'admin@school.local',
                    $adminPassword,
                    'مدير النظام',
                    $adminRoleId
                ]);
            }
        }
    } catch (Exception $e) {
        error_log("Error initializing default data: " . $e->getMessage());
    }
}

