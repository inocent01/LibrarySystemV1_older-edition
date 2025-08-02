<?php
/**
 * Return Model
 * Handles book return operations
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'core/Database.php';

class Return {
    private $db;
    private $table = 'returns';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Return a book
     */
    public function returnBook($data) {
        $this->db->beginTransaction();
        
        try {
            // Check if borrow record exists and is not returned
            $borrowSql = "SELECT * FROM borrow WHERE id = ? AND returned_at IS NULL";
            $borrow = $this->db->fetchOne($borrowSql, [$data['borrow_id']]);
            
            if (!$borrow) {
                throw new Exception('Invalid borrow record or book already returned');
            }
            
            // Insert return record
            $sql = "INSERT INTO {$this->table} (borrow_id, returned_by, condition_notes, 
                   fine_amount, created_at) VALUES (?, ?, ?, ?, NOW())";
            
            $params = [
                $data['borrow_id'],
                $data['returned_by'],
                $data['condition_notes'] ?? '',
                $data['fine_amount'] ?? 0
            ];
            
            $this->db->execute($sql, $params);
            $returnId = $this->db->lastInsertId();
            
            // Update borrow record
            $updateBorrowSql = "UPDATE borrow SET returned_at = NOW() WHERE id = ?";
            $this->db->execute($updateBorrowSql, [$data['borrow_id']]);
            
            // Update book status to available
            $updateBookSql = "UPDATE books_register SET status = 'available', updated_at = NOW() 
                             WHERE id = ?";
            $this->db->execute($updateBookSql, [$borrow['register_id']]);
            
            $this->db->commit();
            return $returnId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Get all returns
     */
    public function getAllReturns($page = 1, $limit = RECORDS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT r.*, bo.due_date, br.accession_number, b.title, b.author,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN s.admission_number
                    WHEN bo.borrower_type = 'teacher' THEN t.employee_number
                END as borrower_number,
                a.fullname as returned_by_name,
                DATEDIFF(r.created_at, bo.due_date) as days_late
                FROM {$this->table} r
                JOIN borrow bo ON r.borrow_id = bo.id
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                JOIN admin a ON r.returned_by = a.id
                ORDER BY r.created_at DESC
                LIMIT ? OFFSET ?";
        
        return $this->db->fetchAll($sql, [$limit, $offset]);
    }

    /**
     * Get return by ID
     */
    public function getById($id) {
        $sql = "SELECT r.*, bo.due_date, bo.created_at as borrow_date, 
                br.accession_number, b.title, b.author,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN s.admission_number
                    WHEN bo.borrower_type = 'teacher' THEN t.employee_number
                END as borrower_number,
                a.fullname as returned_by_name,
                DATEDIFF(r.created_at, bo.due_date) as days_late
                FROM {$this->table} r
                JOIN borrow bo ON r.borrow_id = bo.id
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                JOIN admin a ON r.returned_by = a.id
                WHERE r.id = ?";
        
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Get return statistics
     */
    public function getStats() {
        $stats = [];
        
        // Total returns
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $stats['total_returns'] = $this->db->fetchOne($sql)['total'];
        
        // Returns today
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE DATE(created_at) = CURDATE()";
        $stats['returned_today'] = $this->db->fetchOne($sql)['total'];
        
        // Late returns
        $sql = "SELECT COUNT(*) as total FROM {$this->table} r
                JOIN borrow bo ON r.borrow_id = bo.id
                WHERE r.created_at > bo.due_date";
        $stats['late_returns'] = $this->db->fetchOne($sql)['total'];
        
        // Total fines collected
        $sql = "SELECT SUM(fine_amount) as total FROM {$this->table}";
        $stats['total_fines'] = $this->db->fetchOne($sql)['total'] ?? 0;
        
        return $stats;
    }

    /**
     * Get returns by date range
     */
    public function getByDateRange($startDate, $endDate) {
        $sql = "SELECT r.*, bo.due_date, br.accession_number, b.title, b.author,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN s.admission_number
                    WHEN bo.borrower_type = 'teacher' THEN t.employee_number
                END as borrower_number,
                a.fullname as returned_by_name,
                DATEDIFF(r.created_at, bo.due_date) as days_late
                FROM {$this->table} r
                JOIN borrow bo ON r.borrow_id = bo.id
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                JOIN admin a ON r.returned_by = a.id
                WHERE DATE(r.created_at) BETWEEN ? AND ?
                ORDER BY r.created_at DESC";
        
        return $this->db->fetchAll($sql, [$startDate, $endDate]);
    }

    /**
     * Get total count for pagination
     */
    public function getTotalCount() {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        return $this->db->fetchOne($sql)['total'];
    }
}