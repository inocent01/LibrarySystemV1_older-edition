<?php
/**
 * Borrow Controller
 * Handles book borrowing operations
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'models/Borrow.php';
require_once 'models/Return.php';
require_once 'models/Book.php';
require_once 'models/Student.php';
require_once 'models/Teacher.php';
require_once 'core/Security.php';

class BorrowController {
    private $borrowModel;
    private $returnModel;
    private $bookModel;
    private $studentModel;
    private $teacherModel;

    public function __construct() {
        $this->borrowModel = new Borrow();
        $this->returnModel = new Return();
        $this->bookModel = new Book();
        $this->studentModel = new Student();
        $this->teacherModel = new Teacher();
    }

    /**
     * Display all borrowed books
     */
    public function index() {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $borrowed = $this->borrowModel->getAllBorrowed($page);
        $totalCount = $this->borrowModel->getTotalBorrowedCount();
        $totalPages = ceil($totalCount / RECORDS_PER_PAGE);
        
        return [
            'borrowed' => $borrowed,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount
        ];
    }

    /**
     * Show borrow form
     */
    public function create() {
        $availableBooks = $this->bookModel->getAvailableBooks();
        $students = $this->studentModel->getActiveStudents();
        $teachers = $this->teacherModel->getActiveTeachers();
        
        return [
            'books' => $availableBooks,
            'students' => $students,
            'teachers' => $teachers
        ];
    }

    /**
     * Process book borrowing
     */
    public function store($data) {
        // Validate input
        $this->validateBorrowData($data);
        
        // Sanitize data
        $cleanData = Security::sanitize($data);
        $cleanData['issued_by'] = $_SESSION['admin_id'];
        
        // Set default due date if not provided (14 days from now)
        if (empty($cleanData['due_date'])) {
            $cleanData['due_date'] = date('Y-m-d', strtotime('+14 days'));
        }
        
        try {
            $borrowId = $this->borrowModel->borrowBook($cleanData);
            return [
                'success' => true,
                'message' => 'Book borrowed successfully',
                'borrow_id' => $borrowId
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error borrowing book: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process book return
     */
    public function returnBook($data) {
        // Validate input
        $this->validateReturnData($data);
        
        // Sanitize data
        $cleanData = Security::sanitize($data);
        $cleanData['returned_by'] = $_SESSION['admin_id'];
        
        try {
            $returnId = $this->returnModel->returnBook($cleanData);
            return [
                'success' => true,
                'message' => 'Book returned successfully',
                'return_id' => $returnId
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error returning book: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get borrowed books by user
     */
    public function getBorrowedByUser($borrowerType, $borrowerId) {
        return $this->borrowModel->getBorrowedByUser($borrowerType, $borrowerId);
    }

    /**
     * Get overdue books
     */
    public function getOverdueBooks() {
        return $this->borrowModel->getOverdueBooks();
    }

    /**
     * Extend due date
     */
    public function extendDueDate($borrowId, $newDueDate) {
        try {
            $this->borrowModel->extendDueDate($borrowId, $newDueDate, $_SESSION['admin_id']);
            return [
                'success' => true,
                'message' => 'Due date extended successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error extending due date: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get borrowing history
     */
    public function history() {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $history = $this->borrowModel->getBorrowingHistory($page);
        $totalCount = $this->borrowModel->getTotalCount();
        $totalPages = ceil($totalCount / RECORDS_PER_PAGE);
        
        return [
            'history' => $history,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount
        ];
    }

    /**
     * Validate borrow data
     */
    private function validateBorrowData($data) {
        $errors = [];
        
        if (empty($data['register_id'])) {
            $errors[] = 'Please select a book';
        }
        
        if (empty($data['borrower_type'])) {
            $errors[] = 'Please select borrower type';
        }
        
        if (empty($data['borrower_id'])) {
            $errors[] = 'Please select a borrower';
        }
        
        if (!in_array($data['borrower_type'], ['student', 'teacher'])) {
            $errors[] = 'Invalid borrower type';
        }
        
        if (!empty($data['due_date']) && !$this->isValidDate($data['due_date'])) {
            $errors[] = 'Invalid due date format';
        }
        
        if (!empty($data['due_date']) && strtotime($data['due_date']) <= time()) {
            $errors[] = 'Due date must be in the future';
        }
        
        if (!empty($errors)) {
            throw new Exception(implode(', ', $errors));
        }
    }

    /**
     * Validate return data
     */
    private function validateReturnData($data) {
        $errors = [];
        
        if (empty($data['borrow_id'])) {
            $errors[] = 'Invalid borrow record';
        }
        
        if (!empty($data['fine_amount']) && !is_numeric($data['fine_amount'])) {
            $errors[] = 'Fine amount must be numeric';
        }
        
        if (!empty($data['fine_amount']) && $data['fine_amount'] < 0) {
            $errors[] = 'Fine amount cannot be negative';
        }
        
        if (!empty($errors)) {
            throw new Exception(implode(', ', $errors));
        }
    }

    /**
     * Validate date format
     */
    private function isValidDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}