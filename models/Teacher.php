<?php
/**
 * Teacher Model
 * Handles teacher operations
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'core/Database.php';

class Teacher {
    private $db;
    private $table = 'teachers';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create new teacher
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (employee_number, firstname, lastname, email, phone, 
                department, subject, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
        
        $params = [
            $data['employee_number'],
            $data['firstname'],
            $data['lastname'],
            $data['email'],
            $data['phone'],
            $data['department'],
            $data['subject']
        ];
        
        $this->db->execute($sql, $params);
        return $this->db->lastInsertId();
    }

    /**
     * Get all teachers
     */
    public function getAll($page = 1, $limit = RECORDS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT * FROM {$this->table} 
                WHERE status = 'active' 
                ORDER BY firstname, lastname
                LIMIT ? OFFSET ?";
        
        return $this->db->fetchAll($sql, [$limit, $offset]);
    }

    /**
     * Get teacher by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Get teacher by employee number
     */
    public function getByEmployeeNumber($employeeNumber) {
        $sql = "SELECT * FROM {$this->table} WHERE employee_number = ?";
        return $this->db->fetchOne($sql, [$employeeNumber]);
    }

    /**
     * Update teacher
     */
    public function update($id, $data) {
        $sql = "UPDATE {$this->table} SET employee_number = ?, firstname = ?, lastname = ?, 
                email = ?, phone = ?, department = ?, subject = ?, updated_at = NOW() 
                WHERE id = ?";
        
        $params = [
            $data['employee_number'],
            $data['firstname'],
            $data['lastname'],
            $data['email'],
            $data['phone'],
            $data['department'],
            $data['subject'],
            $id
        ];
        
        return $this->db->execute($sql, $params);
    }

    /**
     * Search teachers
     */
    public function search($term) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE status = 'active' AND (
                    firstname LIKE ? OR 
                    lastname LIKE ? OR 
                    employee_number LIKE ? OR 
                    email LIKE ? OR
                    department LIKE ? OR
                    subject LIKE ?
                )
                ORDER BY firstname, lastname";
        
        $searchTerm = "%$term%";
        return $this->db->fetchAll($sql, array_fill(0, 6, $searchTerm));
    }

    /**
     * Get active teachers for dropdown
     */
    public function getActiveTeachers() {
        $sql = "SELECT id, employee_number, firstname, lastname, department 
                FROM {$this->table} 
                WHERE status = 'active' 
                ORDER BY firstname, lastname";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Get teacher statistics
     */
    public function getStats() {
        $stats = [];
        
        // Total active teachers
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'active'";
        $stats['total_teachers'] = $this->db->fetchOne($sql)['total'];
        
        // Teachers by department
        $sql = "SELECT department, COUNT(*) as teacher_count 
                FROM {$this->table} 
                WHERE status = 'active' 
                GROUP BY department 
                ORDER BY teacher_count DESC";
        $stats['by_department'] = $this->db->fetchAll($sql);
        
        return $stats;
    }

    /**
     * Deactivate teacher
     */
    public function deactivate($id) {
        $sql = "UPDATE {$this->table} SET status = 'inactive', updated_at = NOW() WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Get total count for pagination
     */
    public function getTotalCount() {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'active'";
        return $this->db->fetchOne($sql)['total'];
    }
}