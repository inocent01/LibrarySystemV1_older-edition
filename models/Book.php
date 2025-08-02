<?php
/**
 * Book Model
 * Handles book operations and inventory management
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'core/Database.php';

class Book {
    private $db;
    private $table = 'books';
    private $registerTable = 'books_register';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Register new book with accession number
     */
    public function register($data) {
        $this->db->beginTransaction();
        
        try {
            // Insert into books table
            $sql = "INSERT INTO {$this->table} (title, author, category_id, publisher, 
                   publication_year, pages, language, location, description, status, created_at) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
            
            $params = [
                $data['title'],
                $data['author'],
                $data['category_id'],
                $data['publisher'] ?? null,
                $data['publication_year'] ?? null,
                $data['pages'] ?? null,
                $data['language'] ?? 'English',
                $data['location'] ?? null,
                $data['description'] ?? null
            ];
            
            $this->db->execute($sql, $params);
            $bookId = $this->db->lastInsertId();
            
            // Register book copies with accession numbers
            if (isset($data['bulk_entry']) && $data['bulk_entry']) {
                $this->bulkRegisterCopies($bookId, $data);
            } else {
                $this->registerSingleCopy($bookId, $data);
            }
            
            $this->db->commit();
            return $bookId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Bulk register book copies
     */
    private function bulkRegisterCopies($bookId, $data) {
        $startAccession = (int)$data['start_accession'];
        $quantity = (int)$data['quantity'];
        $source = $data['source_of_accession'] ?? 'purchased';
        
        for ($i = 0; $i < $quantity; $i++) {
            $accessionNumber = $startAccession + $i;
            
            // Check if accession number already exists
            if ($this->accessionExists($accessionNumber)) {
                throw new Exception("Accession number {$accessionNumber} already exists");
            }
            
            $registerSql = "INSERT INTO {$this->registerTable} (book_id, accession_number, source_of_accession, status, created_at) 
                           VALUES (?, ?, ?, 'available', NOW())";
            $this->db->execute($registerSql, [$bookId, $accessionNumber, $source]);
        }
    }

    /**
     * Register single book copy
     */
    private function registerSingleCopy($bookId, $data) {
        $accessionNumber = $data['accession_number'];
        $source = $data['source_of_accession'] ?? 'purchased';
        
        if ($this->accessionExists($accessionNumber)) {
            throw new Exception("Accession number {$accessionNumber} already exists");
        }
        
        $registerSql = "INSERT INTO {$this->registerTable} (book_id, accession_number, source_of_accession, status, created_at) 
                       VALUES (?, ?, ?, 'available', NOW())";
        $this->db->execute($registerSql, [$bookId, $accessionNumber, $source]);
    }

    /**
     * Check if accession number exists
     */
    public function accessionExists($accessionNumber) {
        $sql = "SELECT COUNT(*) as count FROM {$this->registerTable} WHERE accession_number = ?";
        $result = $this->db->fetchOne($sql, [$accessionNumber]);
        return $result['count'] > 0;
    }

    /**
     * Get next available accession number
     */
    public function getNextAccessionNumber() {
        $sql = "SELECT MAX(CAST(accession_number AS UNSIGNED)) as max_accession FROM {$this->registerTable}";
        $result = $this->db->fetchOne($sql);
        return ($result['max_accession'] ?? 1000) + 1;
    }

    /**
     * Search books for real-time autocomplete
     */
    public function searchForBorrow($term) {
        $sql = "SELECT b.id, b.title, b.author, br.id as register_id, br.accession_number
                FROM {$this->table} b
                JOIN {$this->registerTable} br ON b.id = br.book_id
                WHERE br.status = 'available' 
                AND (b.title LIKE ? OR br.accession_number LIKE ?)
                ORDER BY br.accession_number
                LIMIT 10";
        
        $searchTerm = "%$term%";
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm]);
    }

    /**
     * Search borrowed books for return
     */
    public function searchBorrowedBooks($term) {
        $sql = "SELECT bo.id as borrow_id, b.title, b.author, br.accession_number,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                bo.due_date,
                CASE 
                    WHEN bo.due_date < CURDATE() THEN 'overdue'
                    WHEN bo.due_date = CURDATE() THEN 'due_today'
                    ELSE 'active'
                END as status
                FROM borrow bo
                JOIN {$this->registerTable} br ON bo.register_id = br.id
                JOIN {$this->table} b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                WHERE bo.returned_at IS NULL 
                AND (b.title LIKE ? OR br.accession_number LIKE ? OR 
                     CONCAT(COALESCE(s.firstname, t.firstname), ' ', COALESCE(s.lastname, t.lastname)) LIKE ?)
                ORDER BY br.accession_number
                LIMIT 10";
        
        $searchTerm = "%$term%";
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm, $searchTerm]);
    }

    /**
     * Get all books with availability count
     */
    public function getAll($page = 1, $limit = RECORDS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT b.*, c.name as category_name,
                COUNT(br.id) as total_copies,
                SUM(CASE WHEN br.status = 'available' THEN 1 ELSE 0 END) as available_copies
                FROM {$this->table} b
                LEFT JOIN category c ON b.category_id = c.id
                LEFT JOIN {$this->registerTable} br ON b.id = br.book_id
                WHERE b.status = 'active'
                GROUP BY b.id
                ORDER BY b.created_at DESC
                LIMIT ? OFFSET ?";
        
        return $this->db->fetchAll($sql, [$limit, $offset]);
    }

    /**
     * Get book by ID with copies
     */
    public function getById($id) {
        $sql = "SELECT b.*, c.name as category_name
                FROM {$this->table} b
                LEFT JOIN category c ON b.category_id = c.id
                WHERE b.id = ?";
        
        $book = $this->db->fetchOne($sql, [$id]);
        
        if ($book) {
            // Get all copies
            $copiesSql = "SELECT * FROM {$this->registerTable} WHERE book_id = ? ORDER BY accession_number";
            $book['copies'] = $this->db->fetchAll($copiesSql, [$id]);
        }
        
        return $book;
    }

    /**
     * Get available books for borrowing
     */
    public function getAvailableBooks() {
        $sql = "SELECT b.id, b.title, b.author, br.accession_number, br.id as register_id
                FROM {$this->table} b
                JOIN {$this->registerTable} br ON b.id = br.book_id
                WHERE br.status = 'available' AND b.status = 'active'
                ORDER BY b.title, br.accession_number";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Get book by accession number
     */
    public function getByAccessionNumber($accessionNumber) {
        $sql = "SELECT b.*, br.id as register_id, br.accession_number, br.status as book_status,
                br.source_of_accession, c.name as category_name
                FROM {$this->table} b
                JOIN {$this->registerTable} br ON b.id = br.book_id
                LEFT JOIN category c ON b.category_id = c.id
                WHERE br.accession_number = ?";
        
        return $this->db->fetchOne($sql, [$accessionNumber]);
    }

    /**
     * Update book status
     */
    public function updateStatus($registerId, $status) {
        $sql = "UPDATE {$this->registerTable} SET status = ?, updated_at = NOW() WHERE id = ?";
        return $this->db->execute($sql, [$status, $registerId]);
    }

    /**
     * Search books
     */
    public function search($term, $category = null) {
        $sql = "SELECT b.*, c.name as category_name,
                COUNT(br.id) as total_copies,
                SUM(CASE WHEN br.status = 'available' THEN 1 ELSE 0 END) as available_copies
                FROM {$this->table} b
                LEFT JOIN category c ON b.category_id = c.id
                LEFT JOIN {$this->registerTable} br ON b.id = br.book_id
                WHERE b.status = 'active' AND (b.title LIKE ? OR b.author LIKE ? OR br.accession_number LIKE ?)";
        
        $params = ["%$term%", "%$term%", "%$term%"];
        
        if ($category) {
            $sql .= " AND b.category_id = ?";
            $params[] = $category;
        }
        
        $sql .= " GROUP BY b.id ORDER BY b.title";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get book statistics
     */
    public function getStats() {
        $stats = [];
        
        // Total books
        $sql = "SELECT COUNT(DISTINCT book_id) as total FROM {$this->registerTable}";
        $stats['total_books'] = $this->db->fetchOne($sql)['total'];
        
        // Total copies
        $sql = "SELECT COUNT(*) as total FROM {$this->registerTable}";
        $stats['total_copies'] = $this->db->fetchOne($sql)['total'];
        
        // Available copies
        $sql = "SELECT COUNT(*) as total FROM {$this->registerTable} WHERE status = 'available'";
        $stats['available_copies'] = $this->db->fetchOne($sql)['total'];
        
        // Borrowed copies
        $sql = "SELECT COUNT(*) as total FROM {$this->registerTable} WHERE status = 'borrowed'";
        $stats['borrowed_copies'] = $this->db->fetchOne($sql)['total'];
        
        return $stats;
    }

    /**
     * Get most borrowed books
     */
    public function getMostBorrowed($limit = 10) {
        $sql = "SELECT b.title, b.author, COUNT(bo.id) as borrow_count
                FROM {$this->table} b
                JOIN {$this->registerTable} br ON b.id = br.book_id
                JOIN borrow bo ON br.id = bo.register_id
                WHERE b.status = 'active'
                GROUP BY b.id
                ORDER BY borrow_count DESC
                LIMIT ?";
        
        return $this->db->fetchAll($sql, [$limit]);
    }

    /**
     * Update book information
     */
    public function update($id, $data) {
        $sql = "UPDATE {$this->table} SET title = ?, author = ?, category_id = ?, 
                publisher = ?, publication_year = ?, pages = ?, language = ?, location = ?, 
                description = ?, updated_at = NOW() WHERE id = ?";
        
        $params = [
            $data['title'],
            $data['author'],
            $data['category_id'],
            $data['publisher'] ?? null,
            $data['publication_year'] ?? null,
            $data['pages'] ?? null,
            $data['language'] ?? 'English',
            $data['location'] ?? null,
            $data['description'] ?? null,
            $id
        ];
        
        return $this->db->execute($sql, $params);
    }

    /**
     * Delete book (soft delete)
     */
    public function delete($id) {
        $sql = "UPDATE {$this->table} SET status = 'deleted', updated_at = NOW() WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Get total count for pagination
     */
    public function getTotalCount() {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'active'";
        return $this->db->fetchOne($sql)['total'];
    }

    /**
     * Get overdue books by student
     */
    public function getOverdueByStudent($studentId) {
        $sql = "SELECT b.title, br.accession_number, bo.created_at as borrow_date, 
                bo.due_date, DATEDIFF(CURDATE(), bo.due_date) as days_late
                FROM borrow bo
                JOIN {$this->registerTable} br ON bo.register_id = br.id
                JOIN {$this->table} b ON br.book_id = b.id
                WHERE bo.borrower_type = 'student' AND bo.borrower_id = ? 
                AND bo.returned_at IS NULL AND bo.due_date < CURDATE()
                ORDER BY bo.due_date";
        
        return $this->db->fetchAll($sql, [$studentId]);
    }

    /**
     * Get all overdue books grouped by student
     */
    public function getAllOverdueGrouped() {
        $sql = "SELECT s.id as student_id, s.firstname, s.lastname, s.admission_number,
                cl.name as class_name,
                b.title, br.accession_number, bo.created_at as borrow_date, 
                bo.due_date, DATEDIFF(CURDATE(), bo.due_date) as days_late
                FROM borrow bo
                JOIN {$this->registerTable} br ON bo.register_id = br.id
                JOIN {$this->table} b ON br.book_id = b.id
                JOIN students s ON bo.borrower_id = s.id
                LEFT JOIN classes cl ON s.class_id = cl.id
                WHERE bo.borrower_type = 'student' AND bo.returned_at IS NULL 
                AND bo.due_date < CURDATE()
                ORDER BY s.lastname, s.firstname, bo.due_date";
        
        return $this->db->fetchAll($sql);
    }
}