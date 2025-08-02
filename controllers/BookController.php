<?php
/**
 * Book Controller
 * Handles book-related operations
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'models/Book.php';
require_once 'core/Security.php';

class BookController {
    private $bookModel;

    public function __construct() {
        $this->bookModel = new Book();
    }

    /**
     * Display all books
     */
    public function index() {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $search = isset($_GET['search']) ? Security::sanitize($_GET['search']) : '';
        $category = isset($_GET['category']) ? (int)$_GET['category'] : null;
        
        if ($search) {
            $books = $this->bookModel->search($search, $category);
            $totalCount = count($books);
        } else {
            $books = $this->bookModel->getAll($page);
            $totalCount = $this->bookModel->getTotalCount();
        }
        
        $totalPages = ceil($totalCount / RECORDS_PER_PAGE);
        
        return [
            'books' => $books,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount,
            'search' => $search,
            'category' => $category
        ];
    }

    /**
     * Show book details
     */
    public function show($id) {
        $book = $this->bookModel->getById($id);
        
        if (!$book) {
            throw new Exception('Book not found');
        }
        
        return $book;
    }

    /**
     * Register new book
     */
    public function store($data) {
        // Validate input
        $this->validateBookData($data);
        
        // Sanitize data
        $cleanData = Security::sanitize($data);
        
        try {
            $bookId = $this->bookModel->register($cleanData);
            return [
                'success' => true,
                'message' => 'Book registered successfully',
                'book_id' => $bookId
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error registering book: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Update book
     */
    public function update($id, $data) {
        // Validate input
        $this->validateBookData($data, false);
        
        // Sanitize data
        $cleanData = Security::sanitize($data);
        
        try {
            $this->bookModel->update($id, $cleanData);
            return [
                'success' => true,
                'message' => 'Book updated successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error updating book: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Delete book
     */
    public function delete($id) {
        try {
            $this->bookModel->delete($id);
            return [
                'success' => true,
                'message' => 'Book deleted successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error deleting book: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get available books for borrowing
     */
    public function getAvailableBooks() {
        return $this->bookModel->getAvailableBooks();
    }

    /**
     * Validate book data
     */
    private function validateBookData($data, $requireQuantity = true) {
        $errors = [];
        
        if (empty($data['title'])) {
            $errors[] = 'Title is required';
        }
        
        if (empty($data['author'])) {
            $errors[] = 'Author is required';
        }
        
        if (empty($data['category_id'])) {
            $errors[] = 'Category is required';
        }
        
        if ($requireQuantity && empty($data['quantity'])) {
            $errors[] = 'Quantity is required';
        }
        
        if ($requireQuantity && $data['quantity'] < 1) {
            $errors[] = 'Quantity must be at least 1';
        }
        
        if (!empty($data['isbn']) && !$this->isValidISBN($data['isbn'])) {
            $errors[] = 'Invalid ISBN format';
        }
        
        if (!empty($data['publication_year']) && !$this->isValidYear($data['publication_year'])) {
            $errors[] = 'Invalid publication year';
        }
        
        if (!empty($errors)) {
            throw new Exception(implode(', ', $errors));
        }
    }

    /**
     * Validate ISBN format
     */
    private function isValidISBN($isbn) {
        $isbn = preg_replace('/[^0-9X]/', '', $isbn);
        return (strlen($isbn) === 10 || strlen($isbn) === 13);
    }

    /**
     * Validate publication year
     */
    private function isValidYear($year) {
        return is_numeric($year) && $year >= 1000 && $year <= date('Y');
    }
}