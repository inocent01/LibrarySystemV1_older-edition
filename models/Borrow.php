<?php
/**
 * Borrow Model
 * Handles book borrowing operations with teacher/student logic
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'core/Database.php';

class Borrow {
    private $db;
    private $table = 'borrow';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Borrow a book with different logic for teachers and students
     */
    public function borrowBook($data) {
        $this->db->beginTransaction();
        
        try {
            // Check if book is available
            $bookSql = "SELECT * FROM books_register WHERE id = ? AND status = 'available'";
            $book = $this->db->fetchOne($bookSql, [$data['register_id']]);
            
            if (!$book) {
                throw new Exception('Book is not available for borrowing');
            }
            
            // Set due date based on borrower type
            $dueDate = $this->calculateDueDate($data['borrower_type'], $data['due_date'] ?? null);
            
            // Insert borrow record
            $sql = "INSERT INTO {$this->table} (register_id, borrower_type, borrower_id, 
                   due_date, issued_by, notes, created_at) 
                   VALUES (?, ?, ?, ?, ?, ?, NOW())";
            
            $params = [
                $data['register_id'],
                $data['borrower_type'],
                $data['borrower_id'],
                $dueDate,
                $data['issued_by'],
                $data['notes'] ?? ''
            ];
            
            $this->db->execute($sql, $params);
            $borrowId = $this->db->lastInsertId();
            
            // Update book status
            $updateSql = "UPDATE books_register SET status = 'borrowed', updated_at = NOW() WHERE id = ?";
            $this->db->execute($updateSql, [$data['register_id']]);
            
            $this->db->commit();
            return $borrowId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Calculate due date based on borrower type
     */
    private function calculateDueDate($borrowerType, $customDueDate = null) {
        if ($borrowerType === 'teacher') {
            // Teachers can borrow without due date (set to far future)
            return $customDueDate ?? date('Y-m-d', strtotime('+1 year'));
        } else {
            // Students get 14 days by default
            return $customDueDate ?? date('Y-m-d', strtotime('+14 days'));
        }
    }

    /**
     * Get all borrowed books with class information for students
     */
    public function getAllBorrowed($page = 1, $limit = RECORDS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT bo.*, br.accession_number, b.title, b.author,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN s.admission_number
                    WHEN bo.borrower_type = 'teacher' THEN t.employee_number
                END as borrower_number,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN cl.name
                    WHEN bo.borrower_type = 'teacher' THEN t.department
                END as borrower_class_dept,
                a.fullname as issued_by_name,
                CASE 
                    WHEN bo.borrower_type = 'teacher' THEN 'teacher_borrowed'
                    WHEN bo.due_date < CURDATE() THEN 'overdue'
                    WHEN bo.due_date = CURDATE() THEN 'due_today'
                    ELSE 'active'
                END as status
                FROM {$this->table} bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                LEFT JOIN classes cl ON s.class_id = cl.id
                JOIN admin a ON bo.issued_by = a.id
                WHERE bo.returned_at IS NULL
                ORDER BY bo.created_at DESC
                LIMIT ? OFFSET ?";
        
        return $this->db->fetchAll($sql, [$limit, $offset]);
    }

    /**
     * Get borrowed books by user
     */
    public function getBorrowedByUser($borrowerType, $borrowerId) {
        $sql = "SELECT bo.*, br.accession_number, b.title, b.author,
                CASE 
                    WHEN bo.borrower_type = 'teacher' THEN 'teacher_borrowed'
                    WHEN bo.due_date < CURDATE() THEN 'overdue'
                    WHEN bo.due_date = CURDATE() THEN 'due_today'
                    ELSE 'active'
                END as status
                FROM {$this->table} bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                WHERE bo.borrower_type = ? AND bo.borrower_id = ? AND bo.returned_at IS NULL
                ORDER BY bo.created_at DESC";
        
        return $this->db->fetchAll($sql, [$borrowerType, $borrowerId]);
    }

    /**
     * Get borrowed books by class
     */
    public function getBorrowedByClass($classId) {
        $sql = "SELECT bo.*, br.accession_number, b.title, b.author,
                CONCAT(s.firstname, ' ', s.lastname) as borrower_name,
                s.admission_number as borrower_number,
                cl.name as class_name,
                CASE 
                    WHEN bo.due_date < CURDATE() THEN 'overdue'
                    WHEN bo.due_date = CURDATE() THEN 'due_today'
                    ELSE 'active'
                END as status
                FROM {$this->table} bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                JOIN classes cl ON s.class_id = cl.id
                WHERE bo.returned_at IS NULL AND s.class_id = ?
                ORDER BY s.lastname, s.firstname, bo.created_at DESC";
        
        return $this->db->fetchAll($sql, [$classId]);
    }

    /**
     * Get borrow by ID
     */
    public function getById($id) {
        $sql = "SELECT bo.*, br.accession_number, b.title, b.author,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN s.admission_number
                    WHEN bo.borrower_type = 'teacher' THEN t.employee_number
                END as borrower_number,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN cl.name
                    WHEN bo.borrower_type = 'teacher' THEN t.department
                END as borrower_class_dept,
                a.fullname as issued_by_name
                FROM {$this->table} bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                LEFT JOIN classes cl ON s.class_id = cl.id
                JOIN admin a ON bo.issued_by = a.id
                WHERE bo.id = ?";
        
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Get overdue books (students only)
     */
    public function getOverdueBooks() {
        $sql = "SELECT bo.*, br.accession_number, b.title, b.author,
                CONCAT(s.firstname, ' ', s.lastname) as borrower_name,
                s.admission_number as borrower_number,
                cl.name as class_name,
                DATEDIFF(CURDATE(), bo.due_date) as days_overdue
                FROM {$this->table} bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN classes cl ON s.class_id = cl.id
                WHERE bo.returned_at IS NULL AND bo.due_date < CURDATE()
                ORDER BY bo.due_date ASC";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Get individual overdue report for a student
     */
    public function getStudentOverdueReport($studentId) {
        $sql = "SELECT s.firstname, s.lastname, s.admission_number, cl.name as class_name,
                b.title, br.accession_number, bo.created_at as borrow_date, 
                bo.due_date, DATEDIFF(CURDATE(), bo.due_date) as days_late
                FROM {$this->table} bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                JOIN students s ON bo.borrower_id = s.id
                LEFT JOIN classes cl ON s.class_id = cl.id
                WHERE bo.borrower_type = 'student' AND bo.borrower_id = ? 
                AND bo.returned_at IS NULL AND bo.due_date < CURDATE()
                ORDER BY bo.due_date";
        
        return $this->db->fetchAll($sql, [$studentId]);
    }

    /**
     * Get borrowing statistics
     */
    public function getStats() {
        $stats = [];
        
        // Total active borrows
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE returned_at IS NULL";
        $stats['total_borrowed'] = $this->db->fetchOne($sql)['total'];
        
        // Student borrows
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE returned_at IS NULL AND borrower_type = 'student'";
        $stats['student_borrowed'] = $this->db->fetchOne($sql)['total'];
        
        // Teacher borrows
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE returned_at IS NULL AND borrower_type = 'teacher'";
        $stats['teacher_borrowed'] = $this->db->fetchOne($sql)['total'];
        
        // Overdue books (students only)
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE returned_at IS NULL AND borrower_type = 'student' AND due_date < CURDATE()";
        $stats['overdue_books'] = $this->db->fetchOne($sql)['total'];
        
        // Due today (students only)
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE returned_at IS NULL AND borrower_type = 'student' AND due_date = CURDATE()";
        $stats['due_today'] = $this->db->fetchOne($sql)['total'];
        
        // Borrowed today
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE DATE(created_at) = CURDATE()";
        $stats['borrowed_today'] = $this->db->fetchOne($sql)['total'];
        
        return $stats;
    }

    /**
     * Extend due date
     */
    public function extendDueDate($borrowId, $newDueDate, $adminId) {
        $sql = "UPDATE {$this->table} SET due_date = ?, extended_by = ?, extended_at = NOW() WHERE id = ?";
        return $this->db->execute($sql, [$newDueDate, $adminId, $borrowId]);
    }

    /**
     * Get borrowing history
     */
    public function getBorrowingHistory($page = 1, $limit = RECORDS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT bo.*, br.accession_number, b.title, b.author,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN s.admission_number
                    WHEN bo.borrower_type = 'teacher' THEN t.employee_number
                END as borrower_number,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN cl.name
                    WHEN bo.borrower_type = 'teacher' THEN t.department
                END as borrower_class_dept,
                a.fullname as issued_by_name,
                r.created_at as returned_at, ra.fullname as returned_by_name
                FROM {$this->table} bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                LEFT JOIN classes cl ON s.class_id = cl.id
                JOIN admin a ON bo.issued_by = a.id
                LEFT JOIN returns r ON bo.id = r.borrow_id
                LEFT JOIN admin ra ON r.returned_by = ra.id
                ORDER BY bo.created_at DESC
                LIMIT ? OFFSET ?";
        
        return $this->db->fetchAll($sql, [$limit, $offset]);
    }

    /**
     * Get total count for pagination
     */
    public function getTotalCount() {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        return $this->db->fetchOne($sql)['total'];
    }

    /**
     * Get total borrowed count for pagination
     */
    public function getTotalBorrowedCount() {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE returned_at IS NULL";
        return $this->db->fetchOne($sql)['total'];
    }

    /**
     * Get borrowing report by class
     */
    public function getClassBorrowingReport($classId, $startDate = null, $endDate = null) {
        $sql = "SELECT bo.*, br.accession_number, b.title, b.author,
                CONCAT(s.firstname, ' ', s.lastname) as borrower_name,
                s.admission_number as borrower_number,
                cl.name as class_name,
                r.created_at as returned_at
                FROM {$this->table} bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                JOIN classes cl ON s.class_id = cl.id
                LEFT JOIN returns r ON bo.id = r.borrow_id
                WHERE s.class_id = ?";
        
        $params = [$classId];
        
        if ($startDate && $endDate) {
            $sql .= " AND DATE(bo.created_at) BETWEEN ? AND ?";
            $params[] = $startDate;
            $params[] = $endDate;
        }
        
        $sql .= " ORDER BY bo.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
}