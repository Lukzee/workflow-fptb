<?php
/**
 * Authentication Functions
 * Workflow System for Tertiary Institution
 */

require_once __DIR__ . '/../config/config.php';

class Auth {
    
    /**
     * Login user
     */
    public static function login($username, $password) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT u.*, r.role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.username = ? AND u.is_active = 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role_name'];
            $_SESSION['full_name'] = $user['full_name'];
            
            // Log login activity
            self::logActivity($user['id'], 'login', 'User logged in');
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        if (isLoggedIn()) {
            self::logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        
        session_destroy();
        return true;
    }
    
    /**
     * Register new user
     */
    public static function register($data) {
        $db = getDB();
        
        // Check if username already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$data['username']]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username already exists'];
        }
        
        // Check if email already exists
        if (!empty($data['email'])) {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
        }
        
        // Hash password
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        try {
            $stmt = $db->prepare("
                INSERT INTO users (username, password, email, full_name, department, role_id) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['username'],
                $hashedPassword,
                $data['email'] ?? null,
                $data['full_name'],
                $data['department'] ?? null,
                $data['role_id']
            ]);
            
            $userId = $db->lastInsertId();
            
            // Log registration activity
            self::logActivity($userId, 'register', 'User registered');
            
            return ['success' => true, 'message' => 'User registered successfully', 'user_id' => $userId];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Check if current user can create users with specific role
     */
    public static function canCreateRole($roleToCreate) {
        $currentUser = getCurrentUser();
        if (!$currentUser) return false;
        
        $currentRole = $currentUser['role_name'];
        
        // Define role creation permissions
        $permissions = [
            'super_admin' => ['admin', 'rector', 'bursar_admin', 'auditor_admin', 'staff'],
            'admin' => ['bursar_admin', 'auditor_admin', 'staff'],
            'bursar_admin' => ['bursar_staff'],
            'auditor_admin' => ['auditor_staff']
        ];
        
        return isset($permissions[$currentRole]) && in_array($roleToCreate, $permissions[$currentRole]);
    }
    
    /**
     * Get all roles that current user can create
     */
    public static function getCreatableRoles() {
        $currentUser = getCurrentUser();
        if (!$currentUser) return [];
        
        $currentRole = $currentUser['role_name'];
        
        $permissions = [
            'super_admin' => ['admin', 'rector', 'bursar_admin', 'auditor_admin', 'staff'],
            'admin' => ['bursar_admin', 'auditor_admin', 'staff'],
            'bursar_admin' => ['bursar_staff'],
            'auditor_admin' => ['auditor_staff']
        ];
        
        return $permissions[$currentRole] ?? [];
    }
    
    /**
     * Log user activity
     */
    public static function logActivity($userId, $action, $description) {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("
                INSERT INTO audit_trail (user_id, action, comment, timestamp) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$userId, $action, $description]);
        } catch (PDOException $e) {
            // Log error but don't fail the main operation
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }
    
    /**
     * Change user password
     */
    public static function changePassword($userId, $currentPassword, $newPassword) {
        $db = getDB();
        
        // Verify current password
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Update password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        try {
            $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);
            
            self::logActivity($userId, 'password_change', 'Password changed');
            
            return ['success' => true, 'message' => 'Password changed successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to change password'];
        }
    }
    
    /**
     * Get user by ID
     */
    public static function getUserById($userId) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT u.*, r.role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    /**
     * Get all users (with pagination)
     */
    public static function getAllUsers($limit = 50, $offset = 0) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT u.*, r.role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            ORDER BY u.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }
    
    /**
     * Deactivate user
     */
    public static function deactivateUser($userId) {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("UPDATE users SET is_active = 0, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$userId]);
            
            self::logActivity($userId, 'deactivate', 'User account deactivated');
            
            return ['success' => true, 'message' => 'User deactivated successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to deactivate user'];
        }
    }
    
    /**
     * Activate user
     */
    public static function activateUser($userId) {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("UPDATE users SET is_active = 1, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$userId]);
            
            self::logActivity($userId, 'activate', 'User account activated');
            
            return ['success' => true, 'message' => 'User activated successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to activate user'];
        }
    }
}
?>

