<?php
/**
 * Admin Model
 * Handles admin user operations
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'core/Database.php';
require_once 'core/Security.php';

class Admin {
    private $db;
    private $table = 'admin';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Authenticate admin user
     */
    public function authenticate($username, $password) {
        $sql = "SELECT * FROM {$this->table} WHERE username = ? AND status = 'active'";
        $admin = $this->db->fetchOne($sql, [$username]);

        if ($admin && Security::verifyPassword($password, $admin['password'])) {
            // Update last login
            $this->updateLastLogin($admin['id']);
            
            // Start session
            session_start();
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['fullname'];
            $_SESSION['last_activity'] = time();
            
            Security::logSecurityEvent('Admin Login', "Username: $username");
            return true;
        }
        
        Security::logSecurityEvent('Failed Login Attempt', "Username: $username");
        return false;
    }

    /**
     * Update last login timestamp
     */
    private function updateLastLogin($adminId) {
        $sql = "UPDATE {$this->table} SET last_login = NOW() WHERE id = ?";
        $this->db->execute($sql, [$adminId]);
    }

    /**
     * Create new admin
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (username, password, fullname, email, phone, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $hashedPassword = Security::hashPassword($data['password']);
        $params = [
            $data['username'],
            $hashedPassword,
            $data['fullname'],
            $data['email'],
            $data['phone']
        ];
        
        $this->db->execute($sql, $params);
        return $this->db->lastInsertId();
    }

    /**
     * Get admin by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Get all admins
     */
    public function getAll() {
        $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Update admin profile
     */
    public function update($id, $data) {
        $sql = "UPDATE {$this->table} SET fullname = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?";
        $params = [$data['fullname'], $data['email'], $data['phone'], $id];
        
        return $this->db->execute($sql, $params);
    }

    /**
     * Change password
     */
    public function changePassword($id, $newPassword) {
        $hashedPassword = Security::hashPassword($newPassword);
        $sql = "UPDATE {$this->table} SET password = ?, updated_at = NOW() WHERE id = ?";
        
        return $this->db->execute($sql, [$hashedPassword, $id]);
    }

    /**
     * Delete admin
     */
    public function delete($id) {
        $sql = "UPDATE {$this->table} SET status = 'inactive' WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Logout admin
     */
    public static function logout() {
        session_start();
        Security::logSecurityEvent('Admin Logout', 'Username: ' . $_SESSION['admin_username']);
        session_destroy();
    }
}