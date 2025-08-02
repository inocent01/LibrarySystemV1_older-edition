<?php
/**
 * Student Model
 * Handles student operations and API sync
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'core/Database.php';

class Student {
    private $db;
    private $table = 'students';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create new student
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (admission_number, firstname, lastname, email, phone, 
                class_id, course_id, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
        
        $params = [
            $data['admission_number'],
            $data['firstname'],
            $data['lastname'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['class_id'] ?? null,
            $data['course_id'] ?? null
        ];
        
        $this->db->execute($sql, $params);
        return $this->db->lastInsertId();
    }

    /**
     * Get all students with class information
     */
    public function getAll($page = 1, $limit = RECORDS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT s.*, cl.name as class_name, co.name as course_name
                FROM {$this->table} s
                LEFT JOIN classes cl ON s.class_id = cl.id
                LEFT JOIN course co ON s.course_id = co.id
                WHERE s.status = 'active'
                ORDER BY cl.name, s.firstname, s.lastname
                LIMIT ? OFFSET ?";
        
        return $this->db->fetchAll($sql, [$limit, $offset]);
    }

    /**
     * Get students by class
     */
    public function getByClass($classId, $page = 1, $limit = RECORDS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT s.*, cl.name as class_name, co.name as course_name
                FROM {$this->table} s
                LEFT JOIN classes cl ON s.class_id = cl.id
                LEFT JOIN course co ON s.course_id = co.id
                WHERE s.status = 'active' AND s.class_id = ?
                ORDER BY s.firstname, s.lastname
                LIMIT ? OFFSET ?";
        
        return $this->db->fetchAll($sql, [$classId, $limit, $offset]);
    }

    /**
     * Get student by ID
     */
    public function getById($id) {
        $sql = "SELECT s.*, cl.name as class_name, co.name as course_name
                FROM {$this->table} s
                LEFT JOIN classes cl ON s.class_id = cl.id
                LEFT JOIN course co ON s.course_id = co.id
                WHERE s.id = ?";
        
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Get student by admission number
     */
    public function getByAdmissionNumber($admissionNumber) {
        $sql = "SELECT s.*, cl.name as class_name, co.name as course_name
                FROM {$this->table} s
                LEFT JOIN classes cl ON s.class_id = cl.id
                LEFT JOIN course co ON s.course_id = co.id
                WHERE s.admission_number = ?";
        
        return $this->db->fetchOne($sql, [$admissionNumber]);
    }

    /**
     * Update student
     */
    public function update($id, $data) {
        $sql = "UPDATE {$this->table} SET admission_number = ?, firstname = ?, lastname = ?, 
                email = ?, phone = ?, class_id = ?, course_id = ?, updated_at = NOW() 
                WHERE id = ?";
        
        $params = [
            $data['admission_number'],
            $data['firstname'],
            $data['lastname'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['class_id'] ?? null,
            $data['course_id'] ?? null,
            $id
        ];
        
        return $this->db->execute($sql, $params);
    }

    /**
     * Search students
     */
    public function search($term) {
        $sql = "SELECT s.*, cl.name as class_name, co.name as course_name
                FROM {$this->table} s
                LEFT JOIN classes cl ON s.class_id = cl.id
                LEFT JOIN course co ON s.course_id = co.id
                WHERE s.status = 'active' AND (
                    s.firstname LIKE ? OR 
                    s.lastname LIKE ? OR 
                    s.admission_number LIKE ? OR 
                    s.email LIKE ? OR
                    cl.name LIKE ?
                )
                ORDER BY cl.name, s.firstname, s.lastname";
        
        $searchTerm = "%$term%";
        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }

    /**
     * Get active students for dropdown
     */
    public function getActiveStudents() {
        $sql = "SELECT s.id, s.admission_number, s.firstname, s.lastname, cl.name as class_name
                FROM {$this->table} s
                LEFT JOIN classes cl ON s.class_id = cl.id
                WHERE s.status = 'active' 
                ORDER BY cl.name, s.firstname, s.lastname";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Get student's borrowing history
     */
    public function getBorrowingHistory($studentId) {
        $sql = "SELECT b.title, br.accession_number, bo.created_at as borrow_date,
                bo.due_date, r.created_at as return_date,
                CASE 
                    WHEN r.created_at IS NULL AND bo.due_date < CURDATE() THEN 'overdue'
                    WHEN r.created_at IS NULL THEN 'borrowed'
                    ELSE 'returned'
                END as status
                FROM borrow bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN returns r ON bo.id = r.borrow_id
                WHERE bo.borrower_type = 'student' AND bo.borrower_id = ?
                ORDER BY bo.created_at DESC";
        
        return $this->db->fetchAll($sql, [$studentId]);
    }

    /**
     * Get individual overdue report for student
     */
    public function getOverdueReport($studentId) {
        $sql = "SELECT s.firstname, s.lastname, s.admission_number, cl.name as class_name,
                b.title, br.accession_number, bo.created_at as borrow_date, 
                bo.due_date, DATEDIFF(CURDATE(), bo.due_date) as days_late
                FROM borrow bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                JOIN {$this->table} s ON bo.borrower_id = s.id
                LEFT JOIN classes cl ON s.class_id = cl.id
                WHERE bo.borrower_type = 'student' AND bo.borrower_id = ? 
                AND bo.returned_at IS NULL AND bo.due_date < CURDATE()
                ORDER BY bo.due_date";
        
        return $this->db->fetchAll($sql, [$studentId]);
    }

    /**
     * Sync students from API
     */
    public function syncFromAPI() {
        $results = [
            'success' => false,
            'added' => 0,
            'updated' => 0,
            'deactivated' => 0,
            'errors' => []
        ];

        try {
            // Fetch data from API
            $apiData = $this->fetchFromAPI();
            
            if (!$apiData) {
                $results['errors'][] = 'Failed to fetch data from API';
                return $results;
            }

            // Get existing students
            $existingStudents = $this->getAllStudentsByAdmissionNumber();
            
            $this->db->beginTransaction();
            
            foreach ($apiData as $studentData) {
                $admissionNumber = $studentData['admission_number'];
                
                if (isset($existingStudents[$admissionNumber])) {
                    // Update existing student
                    $this->updateFromAPI($existingStudents[$admissionNumber]['id'], $studentData);
                    $results['updated']++;
                    unset($existingStudents[$admissionNumber]);
                } else {
                    // Add new student
                    $this->createFromAPI($studentData);
                    $results['added']++;
                }
            }
            
            // Deactivate students not in API (alumni)
            foreach ($existingStudents as $student) {
                $this->deactivateStudent($student['id']);
                $results['deactivated']++;
            }
            
            $this->db->commit();
            $results['success'] = true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            $results['errors'][] = $e->getMessage();
        }
        
        return $results;
    }

    /**
     * Fetch students from API
     */
    private function fetchFromAPI() {
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, SDS_API_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, API_TIMEOUT);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . SDS_API_KEY,
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_error($ch)) {
            curl_close($ch);
            throw new Exception('API request failed: ' . curl_error($ch));
        }
        
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("API returned HTTP code: $httpCode");
        }
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response from API');
        }
        
        return $data['students'] ?? [];
    }

    /**
     * Get all students indexed by admission number
     */
    private function getAllStudentsByAdmissionNumber() {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active'";
        $students = $this->db->fetchAll($sql);
        
        $indexed = [];
        foreach ($students as $student) {
            $indexed[$student['admission_number']] = $student;
        }
        
        return $indexed;
    }

    /**
     * Create student from API data
     */
    private function createFromAPI($data) {
        $classId = $this->getOrCreateClass($data['class_name']);
        $courseId = $this->getOrCreateCourse($data['course_name']);
        
        return $this->create([
            'admission_number' => $data['admission_number'],
            'firstname' => $data['firstname'],
            'lastname' => $data['lastname'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'class_id' => $classId,
            'course_id' => $courseId
        ]);
    }

    /**
     * Update student from API data
     */
    private function updateFromAPI($id, $data) {
        $classId = $this->getOrCreateClass($data['class_name']);
        $courseId = $this->getOrCreateCourse($data['course_name']);
        
        return $this->update($id, [
            'admission_number' => $data['admission_number'],
            'firstname' => $data['firstname'],
            'lastname' => $data['lastname'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'class_id' => $classId,
            'course_id' => $courseId
        ]);
    }

    /**
     * Get or create class
     */
    private function getOrCreateClass($className) {
        if (empty($className)) return null;
        
        $sql = "SELECT id FROM classes WHERE name = ?";
        $class = $this->db->fetchOne($sql, [$className]);
        
        if ($class) {
            return $class['id'];
        }
        
        $sql = "INSERT INTO classes (name, created_at) VALUES (?, NOW())";
        $this->db->execute($sql, [$className]);
        return $this->db->lastInsertId();
    }

    /**
     * Get or create course
     */
    private function getOrCreateCourse($courseName) {
        if (empty($courseName)) return null;
        
        $sql = "SELECT id FROM course WHERE name = ?";
        $course = $this->db->fetchOne($sql, [$courseName]);
        
        if ($course) {
            return $course['id'];
        }
        
        $sql = "INSERT INTO course (name, created_at) VALUES (?, NOW())";
        $this->db->execute($sql, [$courseName]);
        return $this->db->lastInsertId();
    }

    /**
     * Deactivate student
     */
    private function deactivateStudent($id) {
        $sql = "UPDATE {$this->table} SET status = 'inactive', updated_at = NOW() WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }

    /**
     * Get student statistics
     */
    public function getStats() {
        $stats = [];
        
        // Total active students
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'active'";
        $stats['total_students'] = $this->db->fetchOne($sql)['total'];
        
        // Students by class
        $sql = "SELECT cl.name as class_name, COUNT(s.id) as student_count
                FROM classes cl
                LEFT JOIN {$this->table} s ON cl.id = s.class_id AND s.status = 'active'
                GROUP BY cl.id
                HAVING student_count > 0
                ORDER BY cl.name";
        $stats['by_class'] = $this->db->fetchAll($sql);
        
        return $stats;
    }

    /**
     * Get total count for pagination
     */
    public function getTotalCount() {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'active'";
        return $this->db->fetchOne($sql)['total'];
    }

    /**
     * Get total count by class for pagination
     */
    public function getTotalCountByClass($classId) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'active' AND class_id = ?";
        return $this->db->fetchOne($sql, [$classId])['total'];
    }
}